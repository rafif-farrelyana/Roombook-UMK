<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

class SampleScheduleSeeder extends Seeder
{
    /**
     * Isi data contoh jadwal kuliah reguler (~150 baris) dan booking (~25 baris).
     * Seluruh data bersifat DETERMINISTIK, IDEMPOTEN, bertanda [CONTOH],
     * dan konsisten tanpa tumpang tindih antara jadwal kuliah dan booking pending/approved.
     */
    public function run(): void
    {
        $rooms = Room::orderBy('id')->get()->keyBy('code');

        if ($rooms->isEmpty()) {
            $this->command?->warn('SampleScheduleSeeder dilewati: tabel rooms masih kosong. Jalankan RoomSeeder terlebih dahulu.');
            return;
        }

        $this->seedClassSchedules($rooms);
        $this->seedSampleBookings($rooms);
    }

    /**
     * Seed ~150 baris jadwal kuliah reguler contoh secara deterministik.
     */
    private function seedClassSchedules($rooms): void
    {
        // Ruang yang sengaja dibiarkan tanpa jadwal kuliah sama sekali (3 ruang, 1 per lantai)
        $emptyRoomCodes = ['J.3.12', 'J.4.12', 'J.5.12'];

        $sampleCourses = [
            '[CONTOH] Algoritma & Pemrograman',
            '[CONTOH] Basis Data Lanjut',
            '[CONTOH] Rekayasa Perangkat Lunak',
            '[CONTOH] Jaringan Komputer',
            '[CONTOH] Struktur Data',
            '[CONTOH] Pemrograman Web',
            '[CONTOH] Sistem Operasi',
            '[CONTOH] Interaksi Manusia & Komputer',
            '[CONTOH] Kecerdasan Buatan',
            '[CONTOH] Analisis & Desain Sistem',
        ];

        // Pola slot pagi & siang per hari (menyertakan jam tidak bulat seperti 08:40-10:20)
        // Setiap pasangan slot pagi & siang dalam satu pola tidak saling bertumpuk.
        $slotPatterns = [
            [
                ['08:00:00', '10:00:00'], // Pagi (jam bulat)
                ['13:00:00', '15:00:00'], // Siang (jam bulat)
            ],
            [
                ['08:40:00', '10:20:00'], // Pagi (jam tidak bulat)
                ['13:15:00', '14:55:00'], // Siang (jam tidak bulat)
            ],
            [
                ['10:30:00', '12:10:00'], // Menjelang siang (jam tidak bulat)
                ['15:00:00', '16:40:00'], // Sore (jam tidak bulat)
            ],
        ];

        // Jadwal untuk 25 ruang kelas aktif (6 slot per ruang, kecuali 4 ruang pertama 7 slot => 154? atau pas 150)
        // 21 ruang x 6 slot = 126, 4 ruang x 5 slot + 2 seminar = ...
        // Agar pas 150 baris total: 22 ruang x 6 slot (132) + 3 ruang x 5 slot (15) + Ruang Seminar 2 slot (2)? = 149.
        // Mari buat: 24 ruang x 6 slot (144) + 1 ruang x 4 slot (4) + Ruang Seminar 2 slot (2) = tepat 150 baris!
        $classRoomCodes = $rooms->keys()
            ->filter(fn (string $code) => $code !== 'Ruang Seminar' && ! in_array($code, $emptyRoomCodes, true))
            ->values();

        // Pola kombinasi (day_of_week ISO 1..5, session index 0=pagi / 1=siang)
        // Sengaja menyisakan banyak sesi kosong pada tiap hari untuk ruang gerak booking contoh.
        $weekLayouts = [
            [[1, 0], [1, 1], [2, 0], [3, 0], [4, 1], [5, 0]],
            [[1, 0], [2, 0], [2, 1], [3, 1], [4, 0], [5, 1]],
            [[1, 1], [2, 0], [3, 0], [3, 1], [4, 0], [5, 0]],
            [[1, 0], [2, 1], [3, 0], [4, 0], [4, 1], [5, 1]],
        ];

        foreach ($classRoomCodes as $index => $code) {
            $room = $rooms->get($code);
            $pattern = $slotPatterns[$index % count($slotPatterns)];
            $sessions = $weekLayouts[$index % count($weekLayouts)];

            // Ruang indeks terakhir (ke-25) hanya diberi 4 slot agar total tepat 150 baris (144 + 4 + 2 = 150)
            if ($index === $classRoomCodes->count() - 1) {
                $sessions = array_slice($sessions, 0, 4);
            }

            foreach ($sessions as $sIdx => [$dayOfWeek, $sessionPart]) {
                [$startTime, $endTime] = $pattern[$sessionPart];
                $courseName = $sampleCourses[($index + $sIdx) % count($sampleCourses)];

                ClassSchedule::updateOrCreate(
                    [
                        'room_id' => $room->id,
                        'day_of_week' => $dayOfWeek,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                    ],
                    [
                        'course_name' => $courseName,
                        'semester_label' => 'Contoh (bukan data resmi)',
                        'effective_from' => null,
                        'effective_until' => null,
                        'is_sample' => true,
                    ]
                );
            }
        }

        // Jadwal kuliah contoh untuk Ruang Seminar (2 jadwal: Selasa & Kamis)
        if ($seminarRoom = $rooms->get('Ruang Seminar')) {
            $seminarSchedules = [
                [
                    'day_of_week' => 2, // Selasa
                    'start_time' => '09:00:00',
                    'end_time' => '11:00:00',
                    'course_name' => '[CONTOH] Seminar Proposal Skripsi',
                ],
                [
                    'day_of_week' => 4, // Kamis
                    'start_time' => '13:30:00',
                    'end_time' => '15:30:00',
                    'course_name' => '[CONTOH] Kuliah Umum Fakultas',
                ],
            ];

            foreach ($seminarSchedules as $item) {
                ClassSchedule::updateOrCreate(
                    [
                        'room_id' => $seminarRoom->id,
                        'day_of_week' => $item['day_of_week'],
                        'start_time' => $item['start_time'],
                        'end_time' => $item['end_time'],
                    ],
                    [
                        'course_name' => $item['course_name'],
                        'semester_label' => 'Contoh (bukan data resmi)',
                        'effective_from' => null,
                        'effective_until' => null,
                        'is_sample' => true,
                    ]
                );
            }
        }
    }

    /**
     * Seed 25 baris data booking contoh pada minggu berjalan (Senin s.d. Jumat).
     * Pemohon memakai akun demo resmi yang sudah ada (tidak membuat user baru).
     */
    private function seedSampleBookings($rooms): void
    {
        $ormawaUser = User::where('email', 'bem.ft@std.umk.ac.id')->first();
        $mahasiswaUser = User::where('email', 'ahmad.fauzi@std.umk.ac.id')->first();

        if (! $ormawaUser && ! $mahasiswaUser) {
            $this->command?->warn(
                'Peringatan SampleScheduleSeeder: Akun demo pemohon (bem.ft@std.umk.ac.id / ahmad.fauzi@std.umk.ac.id) tidak ditemukan. Data booking contoh dilewati.'
            );
            return;
        }

        $timezone = config('roombook.timezone', 'Asia/Jakarta');
        // Awal minggu Senin pada zona waktu Asia/Jakarta
        $monday = now($timezone)->startOfWeek(CarbonInterface::MONDAY);

        // Hapus HANYA booking contoh (is_sample = true) sisa run sebelumnya.
        // Baris booking asli (is_sample = false) TIDAK BOLEH terhapus.
        Booking::where('is_sample', true)->delete();

        // Daftar 25 slot booking contoh yang dijamin tidak bertumpuk dengan jadwal kuliah maupun sesama booking
        // Format: [room_code, day_offset (0=Senin..4=Jumat), start, end, status, pemohon_key, purpose]
        $bookingDefinitions = [
            // Ruang tanpa jadwal kuliah sama sekali (J.3.12, J.4.12, J.5.12) -> sangat aman & beragam status
            ['J.3.12', 0, '08:00:00', '10:00:00', 'approved', 'ormawa', '[CONTOH] Rapat Koordinasi BEM'],
            ['J.3.12', 0, '13:00:00', '15:00:00', 'pending', 'mahasiswa', '[CONTOH] Diskusi Kelompok Tugas Akhir'],
            ['J.3.12', 1, '09:00:00', '11:00:00', 'approved', 'mahasiswa', '[CONTOH] Belajar Bersama Basis Data'],
            ['J.3.12', 2, '10:00:00', '12:00:00', 'rejected', 'mahasiswa', '[CONTOH] Latihan Presentasi (Ditolak)'],
            ['J.3.12', 3, '14:00:00', '16:00:00', 'cancelled', 'ormawa', '[CONTOH] Rapat Divisi (Dibatalkan)'],
            ['J.3.12', 4, '08:00:00', '11:00:00', 'approved', 'ormawa', '[CONTOH] Workshop Desain UI/UX'],

            ['J.4.12', 0, '09:00:00', '11:00:00', 'pending', 'ormawa', '[CONTOH] Briefing Panitia Lomba'],
            ['J.4.12', 1, '13:00:00', '15:00:00', 'approved', 'mahasiswa', '[CONTOH] Simulasi Sidang RPL'],
            ['J.4.12', 2, '08:00:00', '10:00:00', 'approved', 'ormawa', '[CONTOH] Pelatihan Git & Kolaborasi'],
            ['J.4.12', 3, '10:00:00', '12:00:00', 'pending', 'mahasiswa', '[CONTOH] Asistensi Praktikum Jaringan'],
            ['J.4.12', 4, '13:00:00', '15:00:00', 'rejected', 'mahasiswa', '[CONTOH] Diskusi Komunitas (Ditolak)'],

            ['J.5.12', 0, '10:00:00', '12:00:00', 'approved', 'ormawa', '[CONTOH] Rapat Kerja HMP'],
            ['J.5.12', 1, '08:00:00', '10:00:00', 'cancelled', 'mahasiswa', '[CONTOH] Konsultasi Tim PKM (Dibatalkan)'],
            ['J.5.12', 2, '13:00:00', '15:00:00', 'pending', 'ormawa', '[CONTOH] Persiapan Pengabdian Masyarakat'],
            ['J.5.12', 3, '08:00:00', '10:00:00', 'approved', 'mahasiswa', '[CONTOH] Review Proyek Perangkat Lunak'],
            ['J.5.12', 4, '14:00:00', '16:00:00', 'pending', 'ormawa', '[CONTOH] Evaluasi Mingguan Kegiatan'],

            // Ruang Seminar (hanya ada kuliah Selasa 09-11 & Kamis 13:30-15:30 -> Senin, Rabu, Jumat bebas)
            ['Ruang Seminar', 0, '09:00:00', '12:00:00', 'approved', 'ormawa', '[CONTOH] Seminar Nasional Teknologi'],
            ['Ruang Seminar', 2, '09:00:00', '11:30:00', 'pending', 'ormawa', '[CONTOH] Talkshow Kewirausahaan Mahasiswa'],
            ['Ruang Seminar', 4, '13:00:00', '16:00:00', 'approved', 'ormawa', '[CONTOH] Kuliah Tamu Industri Digital'],
            ['Ruang Seminar', 1, '13:00:00', '15:00:00', 'rejected', 'mahasiswa', '[CONTOH] Pemutaran Film Komunitas (Ditolak)'],

            // Ruang kelas lain di jam/hari kosongnya (dicek otomatis di bawah agar 100% bebas bentrok)
            ['J.3.1', 1, '13:00:00', '15:00:00', 'approved', 'mahasiswa', '[CONTOH] Pertemuan Kelompok Riset'],
            ['J.3.2', 0, '13:00:00', '15:00:00', 'pending', 'ormawa', '[CONTOH] Seleksi Anggota Baru UKM'],
            ['J.4.1', 2, '13:00:00', '15:00:00', 'approved', 'mahasiswa', '[CONTOH] Mentoring Mahasiswa Baru'],
            ['J.4.2', 4, '13:00:00', '15:00:00', 'cancelled', 'ormawa', '[CONTOH] Gladi Bersih Acara (Dibatalkan)'],
            ['J.5.9', 4, '13:00:00', '15:00:00', 'pending', 'mahasiswa', '[CONTOH] Kelompok Belajar Algoritma'],
        ];

        // Muat jadwal kuliah yang ada agar bisa dipastikan tidak ada booking pending/approved yang bentrok
        $schedulesByRoomDay = ClassSchedule::all()->groupBy(
            fn (ClassSchedule $s) => "{$s->room_id}|{$s->day_of_week}"
        );

        // Muat seluruh booking asli (is_sample = false) yang tersisa agar tidak tertimpa atau bentrok
        $realBookingsByRoomDate = Booking::where('is_sample', false)
            ->get()
            ->groupBy(fn (Booking $b) => "{$b->room_id}|{$b->booking_date->toDateString()}");

        foreach ($bookingDefinitions as [$roomCode, $dayOffset, $rawStartTime, $rawEndTime, $status, $applicantKey, $purpose]) {
            $room = $rooms->get($roomCode);
            if (! $room) {
                continue;
            }

            $user = $applicantKey === 'ormawa' ? $ormawaUser : $mahasiswaUser;
            if (! $user) {
                $this->command?->warn("Peringatan SampleScheduleSeeder: User {$applicantKey} tidak ditemukan, baris '{$purpose}' dilewati.");
                continue;
            }

            $startTime = $this->normalizeTime($rawStartTime);
            $endTime = $this->normalizeTime($rawEndTime);
            $bookingDate = $monday->copy()->addDays($dayOffset);
            $dateString = $bookingDate->toDateString();
            $dayOfWeekIso = $bookingDate->dayOfWeekIso;

            // Pastikan booking pending/approved tidak bertumpuk dengan jadwal kuliah di ruang & hari yang sama
            if (in_array($status, ['pending', 'approved'], true)) {
                $schedules = $schedulesByRoomDay->get("{$room->id}|{$dayOfWeekIso}", collect());
                $overlapsClass = $schedules->contains(
                    fn (ClassSchedule $s) => $startTime < $this->normalizeTime($s->end_time)
                        && $endTime > $this->normalizeTime($s->start_time)
                );

                if ($overlapsClass) {
                    $this->command?->warn("Peringatan SampleScheduleSeeder: Baris '{$purpose}' dilewati karena bertumpuk dengan jadwal kuliah.");
                    continue;
                }
            }

            // Lindungi booking asli (is_sample = false): lewati jika ruang, tanggal, & jam sama PERSIS
            // atau tumpang tindih dengan booking asli berstatus pending/approved.
            $realBookings = $realBookingsByRoomDate->get("{$room->id}|{$dateString}", collect());
            $conflictsWithRealBooking = $realBookings->contains(function (Booking $b) use ($startTime, $endTime) {
                $bStart = $this->normalizeTime($b->start_time);
                $bEnd = $this->normalizeTime($b->end_time);

                $isSameSlot = ($bStart === $startTime && $bEnd === $endTime);
                $isActiveOverlapping = in_array($b->status, ['pending', 'approved'], true)
                    && $startTime < $bEnd
                    && $endTime > $bStart;

                return $isSameSlot || $isActiveOverlapping;
            });

            if ($conflictsWithRealBooking) {
                $this->command?->warn(
                    "Peringatan SampleScheduleSeeder: Baris '{$purpose}' dilewati karena berbenturan dengan booking asli (is_sample = false)."
                );
                continue;
            }

            Booking::create([
                'room_id' => $room->id,
                'user_id' => $user->id,
                'booking_date' => $dateString,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'purpose' => $purpose,
                'status' => $status,
                'is_sample' => true,
            ]);
        }
    }

    /**
     * Normalisasi string waktu ke format seragam "HH:MM:SS".
     */
    private function normalizeTime(?string $time): string
    {
        $trimmed = trim((string) $time);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $trimmed) === 1) {
            return $trimmed;
        }

        return Carbon::parse($trimmed)->format('H:i:s');
    }
}
