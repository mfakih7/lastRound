<?php

namespace App\Models;

use App\Enums\ClassSessionStatus;
use App\Support\DateFormat;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['group_class_id', 'coach_user_id', 'session_date', 'start_time', 'end_time', 'status'])]
class ClassSession extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'status' => ClassSessionStatus::class,
        ];
    }

    public function groupClass(): BelongsTo
    {
        return $this->belongsTo(GroupClass::class);
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_user_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ClassAttendance::class);
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', ClassSessionStatus::Scheduled);
    }

    public function scopeForPeriod(Builder $query, string $period): Builder
    {
        return match ($period) {
            'tomorrow' => $query->whereDate('session_date', today()->addDay()),
            'week' => $query->whereBetween('session_date', [
                now()->startOfWeek(Carbon::MONDAY)->toDateString(),
                now()->endOfWeek(Carbon::SUNDAY)->toDateString(),
            ]),
            default => $query->whereDate('session_date', today()),
        };
    }

    public function scopeOverlapping(Builder $query, string $date, string $start, string $end): Builder
    {
        return $query
            ->whereDate('session_date', $date)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start);
    }

    public function isCancelled(): bool
    {
        return $this->status === ClassSessionStatus::Cancelled;
    }

    public function isSubstitute(): bool
    {
        return $this->groupClass !== null && (int) $this->coach_user_id !== (int) $this->groupClass->coach_user_id;
    }

    public function canTakeAttendance(): bool
    {
        return ! $this->isCancelled() && $this->session_date->lte(today());
    }

    public function timeRangeLabel(): string
    {
        return DateFormat::time($this->start_time).' – '.DateFormat::time($this->end_time);
    }
}
