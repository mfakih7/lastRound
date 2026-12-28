<?php

namespace App\Models;

use App\Enums\ClassEnrollmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['group_class_id', 'client_id', 'status', 'enrolled_on', 'withdrawn_on'])]
class ClassEnrollment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ClassEnrollmentStatus::class,
            'enrolled_on' => 'date',
            'withdrawn_on' => 'date',
        ];
    }

    public function groupClass(): BelongsTo
    {
        return $this->belongsTo(GroupClass::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function isActive(): bool
    {
        return $this->status === ClassEnrollmentStatus::Active;
    }
}
