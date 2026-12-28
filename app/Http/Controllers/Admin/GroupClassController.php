<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClassEnrollmentStatus;
use App\Exceptions\SchedulingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGroupClassRequest;
use App\Http\Requests\Admin\UpdateGroupClassRequest;
use App\Models\Branch;
use App\Models\Client;
use App\Models\GroupClass;
use App\Models\User;
use App\Queries\GroupClassIndexQuery;
use App\Services\GroupClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupClassController extends Controller
{
    public function __construct(protected GroupClassService $classes) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', GroupClass::class);

        return view('admin.classes.index', [
            'classes' => (new GroupClassIndexQuery($request))->paginate(),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'coaches' => User::query()->withCoachProfile()->orderBy('name')->get(['id', 'name', 'role']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', GroupClass::class);

        return view('admin.classes.create', $this->formData());
    }

    public function store(StoreGroupClassRequest $request): RedirectResponse
    {
        try {
            $class = $this->classes->save(null, $request->validated());
        } catch (SchedulingException $exception) {
            return back()->withInput()->withErrors([$exception->field ?? 'schedules' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.classes.show', $class)
            ->with('success', 'Class created successfully.');
    }

    public function show(GroupClass $class): View
    {
        $this->authorize('view', $class);

        $class->load(['branch:id,name', 'coach:id,name,role', 'schedules'])
            ->loadCount(['activeEnrollments', 'upcomingSessions']);

        $enrollments = $class->enrollments()
            ->with('client:id,full_name,phone,status')
            ->orderByRaw('case when status = ? then 0 else 1 end', [ClassEnrollmentStatus::Active->value])
            ->latest('enrolled_on')
            ->get();

        return view('admin.classes.show', [
            'class' => $class,
            'enrollments' => $enrollments,
            'enrollableClients' => Client::query()
                ->active()
                ->whereNotIn('id', $enrollments->filter->isActive()->pluck('client_id'))
                ->orderBy('full_name')
                ->get(['id', 'full_name']),
            'sessions' => $class->classSessions()
                ->with('coach:id,name,role')
                ->withCount('attendances')
                ->whereDate('session_date', '>=', today()->subWeeks(2))
                ->orderBy('session_date')
                ->paginate(10, ['*'], 'sessions_page')
                ->withQueryString(),
            'coaches' => User::query()
                ->assignableCoaches()
                ->whereHas('branches', fn ($query) => $query->where('branches.id', $class->branch_id))
                ->get(['users.id', 'name', 'role']),
        ]);
    }

    public function edit(GroupClass $class): View
    {
        $this->authorize('update', $class);

        $class->load('schedules');

        return view('admin.classes.edit', ['class' => $class] + $this->formData($class));
    }

    public function update(UpdateGroupClassRequest $request, GroupClass $class): RedirectResponse
    {
        try {
            $this->classes->save($class, $request->validated());
        } catch (SchedulingException $exception) {
            return back()->withInput()->withErrors([$exception->field ?? 'schedules' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.classes.show', $class)
            ->with('success', 'Class updated successfully.');
    }

    public function activate(GroupClass $class): RedirectResponse
    {
        $this->authorize('update', $class);

        $class->update(['is_active' => true]);

        try {
            $created = $this->classes->generate($class);
        } catch (SchedulingException $exception) {
            return back()->with('error', 'Class activated, but upcoming sessions could not be generated: '.$exception->getMessage());
        }

        return back()->with('success', "Class activated. {$created} upcoming session(s) generated.");
    }

    public function deactivate(GroupClass $class): RedirectResponse
    {
        $this->authorize('update', $class);

        $class->update(['is_active' => false]);

        return back()->with('success', 'Class deactivated. Existing enrollments and sessions were kept.');
    }

    public function generate(GroupClass $class): RedirectResponse
    {
        $this->authorize('update', $class);

        try {
            $created = $this->classes->generate($class);
        } catch (SchedulingException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $created > 0
            ? "{$created} upcoming session(s) generated."
            : 'All upcoming sessions are already generated.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(?GroupClass $class = null): array
    {
        $coaches = User::query()->assignableCoaches()->with('branches:branches.id')->get(['users.id', 'name', 'role']);

        if ($class !== null && ! $coaches->contains('id', $class->coach_user_id)) {
            $current = User::query()->with('branches:branches.id')->find($class->coach_user_id, ['id', 'name', 'role']);
            $current && $coaches->prepend($current);
        }

        return [
            'branches' => Branch::options([$class?->branch_id]),
            'coaches' => $coaches,
        ];
    }
}
