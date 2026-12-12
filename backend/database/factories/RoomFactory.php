<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Definisi default model Room (ruang kelas Gedung J).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $floor = fake()->randomElement([3, 4, 5]);
        $code = 'J.' . $floor . '.' . fake()->unique()->numberBetween(101, 999);

        return [
            'code' => $code,
            'name' => 'Ruang ' . $code,
            'building' => 'Gedung J',
            'floor' => $floor,
            'type' => 'ruang_kelas',
            'facilities' => ['AC', 'Proyektor', 'Kursi', 'Papan Tulis'],
            'is_active' => true,
        ];
    }

    /**
     * State untuk Ruang Seminar di Lantai 5.
     */
    public function seminar(): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'Ruang Seminar',
            'name' => 'Ruang Seminar',
            'floor' => 5,
            'type' => 'seminar',
        ]);
    }

    /**
     * State untuk menonaktifkan ruangan.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
