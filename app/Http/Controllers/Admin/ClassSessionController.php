<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SchedulingException;
use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Services\GroupClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClassSessionController extends Controller
{
    public function __construct(protected GroupClassService $classes) {}

    public function cancel(ClassSession $classSession): RedirectResponse
    {
        $this->authorize('update', $classSession);

        $this->classes->cancelSession($classSession);

        return back()->with('success', 'Class session cancelled.');
    }

    public function restore(ClassSession $classSession): RedirectResponse
    {
        $this->authorize('update', $classSession);

        try {
            $this->classes->restoreSession($classSession);
        } catch (SchedulingException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Class session restored.');
    }

    public function changeCoach(Request $request, ClassSession $classSession): RedirectResponse
    {
        $this->authorize('update', $classSession);

        $data = $request->validate(['coach_user_id' => ['required', 'integer', 'exists:users,id']]);

        try {
            $this->classes->changeCoach($classSession, (int) $data['coach_user_id']);
        } catch (SchedulingException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Coach updated for this class session.');
    }
}
