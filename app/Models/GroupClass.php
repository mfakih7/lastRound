<?php

namespace App\Models;

use App\Enums\ClassEnrollmentStatus;
use App\Enums\ClassSessionStatus;
use Database\Factories\GroupClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'branch_id', 'coach_user_id', 'capacity', 'starts_on', 'ends_on', 'description', 'is_active'])]
class GroupClass extends Model
{
    /** @use HasFactory<GroupClassFactory> */
    use HasFactory;

    public const WEEKDAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_user_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(GroupClassSchedule::class)->orderBy('weekday');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(ClassEnrollment::class);
    }

    public function activeEnrollments(): HasMany
    {
        return $this->enrollments()->where('status', ClassEnrollmentStatus::Active);
    }

    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    public function upcomingSessions(): HasMany
    {
        return $this->classSessions()
            ->where('status', ClassSessionStatus::Scheduled)
            ->whereDate('session_date', '>=', today());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isFull(): bool
    {
        if ($this->capacity === null) {
            return false;
        }

        return $this->activeEnrollments()->count() >= $this->capacity;
    }

    public function scheduleLabel(): string
    {
        return $this->schedules
            ->map(fn (GroupClassSchedule $slot) => $slot->label())
            ->join(', ') ?: 'No weekly days';
    }

    public function deactivationWarning(): string
    {
        $enrollments = $this->active_enrollments_count ?? $this->activeEnrollments()->count();
        $upcoming = $this->upcoming_sessions_count ?? $this->upcomingSessions()->count();

        return "Deactivate this class? It has {$enrollments} active enrollment(s) and {$upcoming} upcoming class session(s). "
            .'Nothing is cancelled automatically, but no new sessions will be generated.';
    }
}
