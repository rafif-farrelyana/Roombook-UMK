<?php

namespace Database\Factories;

use App\Models\ClassSchedule;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSchedule>
 */
class ClassScheduleFactory extends Factory
{
    /**
     * Definisi default model ClassSchedule.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'day_of_week' => 1, // Senin (ISO-8601)
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'course_name' => '[CONTOH] Mata Kuliah Uji',
            'semester_label' => 'Ganjil 2026/2027 (CONTOH)',
            'effective_from' => null,
            'effective_until' => null,
            'is_sample' => true,
        ];
    }
}
