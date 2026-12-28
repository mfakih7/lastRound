<?php

namespace App\Models;

use App\Support\DateFormat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['group_class_id', 'weekday', 'start_time', 'end_time'])]
class GroupClassSchedule extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
        ];
    }

    public function groupClass(): BelongsTo
    {
        return $this->belongsTo(GroupClass::class);
    }

    public function label(): string
    {
        $day = substr(GroupClass::WEEKDAYS[$this->weekday] ?? '', 0, 3);

        return $day.' '.DateFormat::time($this->start_time).'–'.DateFormat::time($this->end_time);
    }
}
