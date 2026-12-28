<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\ClassEnrollmentStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\ClientStatus;
use App\Exceptions\SchedulingException;
use App\Models\ClassAttendance;
use App\Models\ClassEnrollment;
use App\Models\ClassSession;
use App\Models\Client;
use App\Models\GroupClass;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GroupClassService
{
    /** Occurrences are generated this many weeks ahead. */
    public const WEEKS_AHEAD = 8;

    public function __construct(protected ScheduleConflicts $conflicts) {}

    /**
     * @param  array<string, mixed>  $data  validated class fields plus schedules: [weekday => [start_time, end_time]]
     */
    public function save(?GroupClass $class, array $data): GroupClass
    {
        return DB::transaction(function () use ($class, $data) {
            $class ??= new GroupClass;
            $oldCoachId = $class->exists ? (int) $class->coach_user_id : null;
            $unchanged = $class->exists
                && (int) $data['coach_user_id'] === $oldCoachId
                && (int) $data['branch_id'] === (int) $class->branch_id;

            if (! $unchanged) {
                $this->assertCoachForBranch((int) $data['coach_user_id'], (int) $data['branch_id']);
            }

            $class->fill([
                'name' => $data['name'],
                'branch_id' => $data['branch_id'],
                'coach_user_id' => $data['coach_user_id'],
                'capacity' => $data['capacity'] ?? null,
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'] ?? null,
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ])->save();

            $class->schedules()->delete();

            foreach ($data['schedules'] as $weekday => $slot) {
                $class->schedules()->create([
                    'weekday' => (int) $weekday,
                    'start_time' => $this->time($slot['start_time']),
                    'end_time' => $this->time($slot['end_time']),
                ]);
            }

            $class->load('schedules');
            $this->syncFutureSessions($class, $oldCoachId);
            $this->generate($class);

            return $class;
        });
    }

    /**
     * Create missing occurrences from today (or the start date) up to WEEKS_AHEAD. Returns how many were created.
     */
    public function generate(GroupClass $class): int
    {
        if (! $class->is_active) {
            return 0;
        }

        return DB::transaction(function () use ($class) {
            $class->loadMissing('schedules');
            $slots = $class->schedules->keyBy('weekday');
            $from = $class->starts_on->copy()->max(today());
            $to = today()->addWeeks(self::WEEKS_AHEAD);

            if ($class->ends_on !== null && $class->ends_on->lt($to)) {
                $to = $class->ends_on->copy();
            }

            $existing = $class->classSessions()
                ->whereBetween('session_date', [$from->toDateString(), $to->toDateString()])
                ->pluck('session_date')
                ->map(fn ($date) => Carbon::parse($date)->toDateString())
                ->all();
            $clientIds = $class->activeEnrollments()->pluck('client_id');
            $created = 0;

            for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
                $slot = $slots->get($day->dayOfWeekIso);
                $date = $day->toDateString();

                if ($slot === null || in_array($date, $existing, true)) {
                    continue;
                }

                $this->conflicts->assertCoachFree((int) $class->coach_user_id, $date, $slot->start_time, $slot->end_time);

                foreach ($clientIds as $clientId) {
                    $this->conflicts->assertClientFree((int) $clientId, $date, $slot->start_time, $slot->end_time, $class->id);
                }

                $class->classSessions()->create([
                    'coach_user_id' => $class->coach_user_id,
                    'session_date' => $date,
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'status' => ClassSessionStatus::Scheduled,
                ]);
                $created++;
            }

            return $created;
        });
    }

    public function enroll(GroupClass $class, Client $client): ClassEnrollment
    {
        return DB::transaction(function () use ($class, $client) {
            $class = GroupClass::query()->lockForUpdate()->findOrFail($class->id);

            if (! $class->is_active) {
                throw new SchedulingException('Clients can only be enrolled in active classes.', 'client_id');
            }

            if ($client->status !== ClientStatus::Active) {
                throw new SchedulingException('Only active clients can be enrolled.', 'client_id');
            }

            $enrollment = $class->enrollments()->where('client_id', $client->id)->first();

            if ($enrollment?->isActive()) {
                throw new SchedulingException('This client is already enrolled in this class.', 'client_id');
            }

            if ($class->isFull()) {
                throw new SchedulingException("This class is full ({$class->capacity} clients).", 'client_id');
            }

            foreach ($class->upcomingSessions()->get() as $occurrence) {
                $this->conflicts->assertClientFree(
                    $client->id,
                    $occurrence->session_date->toDateString(),
                    $occurrence->start_time,
                    $occurrence->end_time,
                    $class->id,
                );
            }

            return $class->enrollments()->updateOrCreate(
                ['client_id' => $client->id],
                ['status' => ClassEnrollmentStatus::Active, 'enrolled_on' => today(), 'withdrawn_on' => null],
            );
        });
    }

    public function withdraw(ClassEnrollment $enrollment): void
    {
        $enrollment->update(['status' => ClassEnrollmentStatus::Withdrawn, 'withdrawn_on' => today()]);
    }

    public function cancelSession(ClassSession $occurrence): void
    {
        $occurrence->update(['status' => ClassSessionStatus::Cancelled]);
    }

    public function restoreSession(ClassSession $occurrence): void
    {
        DB::transaction(function () use ($occurrence) {
            $this->assertOccurrenceIsFree($occurrence, (int) $occurrence->coach_user_id);
            $occurrence->update(['status' => ClassSessionStatus::Scheduled]);
        });
    }

    public function changeCoach(ClassSession $occurrence, int $coachId): void
    {
        DB::transaction(function () use ($occurrence, $coachId) {
            if ($coachId !== (int) $occurrence->coach_user_id) {
                $this->assertCoachForBranch($coachId, (int) $occurrence->groupClass->branch_id);
            }

            if (! $occurrence->isCancelled()) {
                $this->conflicts->assertCoachFree($coachId, $occurrence->session_date->toDateString(), $occurrence->start_time, $occurrence->end_time, $occurrence->id);
            }

            $occurrence->update(['coach_user_id' => $coachId]);
        });
    }

    /**
     * Clients on the attendance sheet: active enrollments plus anyone already marked.
     *
     * @return Collection<int, Client>
     */
    public function roster(ClassSession $occurrence): Collection
    {
        $ids = $occurrence->groupClass->activeEnrollments()->pluck('client_id')
            ->merge($occurrence->attendances()->pluck('client_id'))
            ->unique();

        return Client::query()->whereIn('id', $ids)->orderBy('full_name')->get(['id', 'full_name']);
    }

    /**
     * @param  array<int|string, string|null>  $statuses  client_id => present|absent|excused|null
     */
    public function saveAttendance(ClassSession $occurrence, array $statuses): void
    {
        if (! $occurrence->canTakeAttendance()) {
            throw new SchedulingException('Attendance can only be taken for scheduled sessions on or before today.');
        }

        $allowed = $this->roster($occurrence)->modelKeys();

        DB::transaction(function () use ($occurrence, $statuses, $allowed) {
            foreach ($allowed as $clientId) {
                $status = AttendanceStatus::tryFrom((string) ($statuses[$clientId] ?? ''));

                if ($status === null) {
                    $occurrence->attendances()->where('client_id', $clientId)->delete();

                    continue;
                }

                ClassAttendance::query()->updateOrCreate(
                    ['class_session_id' => $occurrence->id, 'client_id' => $clientId],
                    ['status' => $status],
                );
            }
        });
    }

    public function canManageAttendance(User $user, ClassSession $occurrence): bool
    {
        return $user->isAdmin()
            || (int) $occurrence->coach_user_id === $user->id
            || (int) $occurrence->groupClass?->coach_user_id === $user->id;
    }

    /**
     * After a class edit: future untouched occurrences follow the new weekly times, date range and main coach.
     * Occurrences with attendance are never changed.
     */
    protected function syncFutureSessions(GroupClass $class, ?int $oldCoachId): void
    {
        $slots = $class->schedules->keyBy('weekday');
        $future = $class->classSessions()
            ->whereDate('session_date', '>=', today())
            ->whereDoesntHave('attendances')
            ->get();

        foreach ($future as $occurrence) {
            $slot = $slots->get($occurrence->session_date->dayOfWeekIso);
            $outOfRange = $occurrence->session_date->lt($class->starts_on)
                || ($class->ends_on !== null && $occurrence->session_date->gt($class->ends_on));

            if ($slot === null || $outOfRange) {
                $occurrence->delete();

                continue;
            }

            $occurrence->start_time = $slot->start_time;
            $occurrence->end_time = $slot->end_time;

            if ($oldCoachId !== null && (int) $occurrence->coach_user_id === $oldCoachId) {
                $occurrence->coach_user_id = $class->coach_user_id;
            }

            if ($occurrence->isDirty() && ! $occurrence->isCancelled()) {
                $this->assertOccurrenceIsFree($occurrence, (int) $occurrence->coach_user_id);
            }

            $occurrence->save();
        }
    }

    protected function assertOccurrenceIsFree(ClassSession $occurrence, int $coachId): void
    {
        $date = $occurrence->session_date->toDateString();
        $this->conflicts->assertCoachFree($coachId, $date, $occurrence->start_time, $occurrence->end_time, $occurrence->id);

        foreach ($occurrence->groupClass->activeEnrollments()->pluck('client_id') as $clientId) {
            $this->conflicts->assertClientFree((int) $clientId, $date, $occurrence->start_time, $occurrence->end_time, $occurrence->group_class_id);
        }
    }

    /**
     * The coach must be an active, available coach assigned to the branch.
     */
    protected function assertCoachForBranch(int $coachId, int $branchId): void
    {
        $valid = User::query()
            ->assignableCoaches()
            ->whereKey($coachId)
            ->whereHas('branches', fn ($query) => $query->where('branches.id', $branchId))
            ->exists();

        if (! $valid) {
            throw new SchedulingException('Select an available coach assigned to this branch.', 'coach_user_id');
        }
    }

    protected function time(string $value): string
    {
        return Carbon::parse($value)->format('H:i:s');
    }
}
