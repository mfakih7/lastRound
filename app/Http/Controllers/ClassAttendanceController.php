<?php

namespace App\Http\Controllers;

use App\Exceptions\SchedulingException;
use App\Models\ClassSession;
use App\Services\GroupClassService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Attendance for one class occurrence. Shared by admins and the assigned coach.
 */
class ClassAttendanceController extends Controller
{
    public function __construct(protected GroupClassService $classes) {}

    public function edit(ClassSession $classSession): View
    {
        $this->authorize('manageAttendance', $classSession);

        $classSession->load(['groupClass.branch:id,name', 'coach:id,name,role']);

        return view('classes.attendance', [
            'occurrence' => $classSession,
            'roster' => $this->classes->roster($classSession),
            'marked' => $classSession->attendances()->pluck('status', 'client_id'),
        ]);
    }

    public function update(Request $request, ClassSession $classSession): RedirectResponse
    {
        $this->authorize('manageAttendance', $classSession);

        $data = $request->validate([
            'attendance' => ['array'],
            'attendance.*' => ['nullable', 'in:present,absent,excused'],
        ]);

        try {
            $this->classes->saveAttendance($classSession, $data['attendance'] ?? []);
        } catch (SchedulingException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Attendance saved.');
    }
}
