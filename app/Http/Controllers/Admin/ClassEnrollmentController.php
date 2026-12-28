<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SchedulingException;
use App\Http\Controllers\Controller;
use App\Models\ClassEnrollment;
use App\Models\Client;
use App\Models\GroupClass;
use App\Services\GroupClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClassEnrollmentController extends Controller
{
    public function __construct(protected GroupClassService $classes) {}

    public function store(Request $request, GroupClass $class): RedirectResponse
    {
        $this->authorize('update', $class);

        $data = $request->validate(
            ['client_id' => ['required', 'integer', 'exists:clients,id']],
            ['client_id.required' => 'Select a client to enroll.'],
        );

        try {
            $this->classes->enroll($class, Client::query()->findOrFail($data['client_id']));
        } catch (SchedulingException $exception) {
            return back()->withInput()->withErrors(['client_id' => $exception->getMessage()]);
        }

        return back()->with('success', 'Client enrolled successfully.');
    }

    public function withdraw(GroupClass $class, ClassEnrollment $enrollment): RedirectResponse
    {
        $this->authorize('update', $class);
        abort_unless((int) $enrollment->group_class_id === $class->id, 404);

        $this->classes->withdraw($enrollment);

        return back()->with('success', 'Client withdrawn from the class.');
    }
}
