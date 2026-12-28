<?php

namespace App\Services;

use App\Enums\ClassEnrollmentStatus;
use App\Exceptions\SchedulingException;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\TrainingSession;
use App\Support\DateFormat;

/**
 * Coach and client double-booking checks shared by private sessions and group classes.
 * Times are 'H:i:s' strings and dates 'Y-m-d'.
 */
class ScheduleConflicts
{
    public function assertCoachHasNoClass(int $coachId, string $date, string $start, string $end, ?int $exceptClassSessionId = null): void
    {
        $existing = ClassSession::query()
            ->scheduled()
            ->overlapping($date, $start, $end)
            ->where('coach_user_id', $coachId)
            ->when($exceptClassSessionId, fn ($query) => $query->whereKeyNot($exceptClassSessionId))
            ->with(['groupClass:id,name', 'coach:id,name,role'])
            ->first();

        if ($existing !== null) {
            $name = $existing->coach?->name ?? 'This coach';

            throw new SchedulingException(
                "{$name} is teaching {$existing->groupClass?->name} on ".DateFormat::date($existing->session_date)." between {$existing->timeRangeLabel()}.",
                'coach_user_id',
            );
        }
    }

    public function assertClientHasNoClass(int $clientId, string $date, string $start, string $end, ?int $exceptGroupClassId = null): void
    {
        $existing = ClassSession::query()
            ->scheduled()
            ->overlapping($date, $start, $end)
            ->whereIn('group_class_id', ClassEnrollment::query()
                ->select('group_class_id')
                ->where('client_id', $clientId)
                ->where('status', ClassEnrollmentStatus::Active))
            ->when($exceptGroupClassId, fn ($query) => $query->where('group_class_id', '!=', $exceptGroupClassId))
            ->with('groupClass:id,name')
            ->first();

        if ($existing !== null) {
            throw new SchedulingException(
                "This client is enrolled in {$existing->groupClass?->name} on ".DateFormat::date($existing->session_date)." between {$existing->timeRangeLabel()}.",
                'client_id',
            );
        }
    }

    /**
     * Coach must have no private session and no other class at this time.
     */
    public function assertCoachFree(int $coachId, string $date, string $start, string $end, ?int $exceptClassSessionId = null): void
    {
        $private = TrainingSession::query()
            ->occupying()
            ->onDate($date)
            ->overlapping($start, $end)
            ->where('coach_user_id', $coachId)
            ->with('coach:id,name,role')
            ->first();

        if ($private !== null) {
            throw new SchedulingException(
                ($private->coach?->name ?? 'This coach').' already has a private session on '.DateFormat::date($private->session_date)." between {$private->timeRangeLabel()}.",
                'coach_user_id',
            );
        }

        $this->assertCoachHasNoClass($coachId, $date, $start, $end, $exceptClassSessionId);
    }

    /**
     * Client must have no private session and no other enrolled class at this time.
     */
    public function assertClientFree(int $clientId, string $date, string $start, string $end, ?int $exceptGroupClassId = null): void
    {
        $private = TrainingSession::query()
            ->occupying()
            ->onDate($date)
            ->overlapping($start, $end)
            ->where('client_id', $clientId)
            ->with('client:id,full_name')
            ->first();

        if ($private !== null) {
            throw new SchedulingException(
                ($private->client?->full_name ?? 'This client').' already has a private session on '.DateFormat::date($private->session_date)." between {$private->timeRangeLabel()}.",
                'client_id',
            );
        }

        $this->assertClientHasNoClass($clientId, $date, $start, $end, $exceptGroupClassId);
    }
}
