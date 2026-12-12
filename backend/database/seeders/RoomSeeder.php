<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Isi tepat 29 ruang Gedung J secara idempoten (updateOrCreate berdasarkan code).
     */
    public function run(): void
    {
        $building = config('roombook.building', 'Gedung J');
        $facilities = config('roombook.default_facilities', [
            'AC',
            'Proyektor',
            'Kursi',
            'Papan Tulis',
        ]);

        $rooms = [];

        // Lantai 3: J.3.1 sampai J.3.12 (12 ruang kelas)
        for ($i = 1; $i <= 12; $i++) {
            $code = "J.3.{$i}";
            $rooms[] = [
                'code' => $code,
                'name' => "Ruang {$code}",
                'floor' => 3,
                'type' => 'ruang_kelas',
            ];
        }

        // Lantai 4: J.4.1 sampai J.4.12 (12 ruang kelas)
        for ($i = 1; $i <= 12; $i++) {
            $code = "J.4.{$i}";
            $rooms[] = [
                'code' => $code,
                'name' => "Ruang {$code}",
                'floor' => 4,
                'type' => 'ruang_kelas',
            ];
        }

        // Lantai 5: J.5.9 sampai J.5.12 (4 ruang kelas)
        for ($i = 9; $i <= 12; $i++) {
            $code = "J.5.{$i}";
            $rooms[] = [
                'code' => $code,
                'name' => "Ruang {$code}",
                'floor' => 5,
                'type' => 'ruang_kelas',
            ];
        }

        // Lantai 5: Ruang Seminar (ASUMSI: jumlah ruang seminar = 1)
        $rooms[] = [
            'code' => 'Ruang Seminar',
            'name' => 'Ruang Seminar',
            'floor' => 5,
            'type' => 'seminar',
        ];

        foreach ($rooms as $room) {
            Room::updateOrCreate(
                ['code' => $room['code']],
                [
                    'name' => $room['name'],
                    'building' => $building,
                    'floor' => $room['floor'],
                    'type' => $room['type'],
                    'facilities' => $facilities,
                    'is_active' => true,
                ]
            );
        }
    }
}
