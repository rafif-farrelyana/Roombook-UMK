<?php

namespace App\Models;

use Database\Factories\ClassScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'room_id',
    'day_of_week',
    'start_time',
    'end_time',
    'course_name',
    'semester_label',
    'effective_from',
    'effective_until',
    'is_sample',
])]
class ClassSchedule extends Model
{
    /** @use HasFactory<ClassScheduleFactory> */
    use HasFactory;

    /**
     * Konversi tipe atribut otomatis.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'room_id' => 'integer',
            'day_of_week' => 'integer',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'is_sample' => 'boolean',
        ];
    }

    /**
     * Ruangan tempat jadwal kuliah ini berlangsung.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
