<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoomSeeder;
use Database\Seeders\SampleScheduleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoomSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_room_seeder_menghasilkan_tepat_29_ruang_gedung_j_sesuai_ketentuan(): void
    {
        $this->seed(RoomSeeder::class);

        $this->assertEquals(29, Room::count());
        $this->assertEquals(12, Room::where('floor', 3)->where('type', 'ruang_kelas')->count());
        $this->assertEquals(12, Room::where('floor', 4)->where('type', 'ruang_kelas')->count());
        $this->assertEquals(4, Room::where('floor', 5)->where('type', 'ruang_kelas')->count());
        $this->assertEquals(1, Room::where('floor', 5)->where('type', 'seminar')->count());

        $seminar = Room::where('code', 'Ruang Seminar')->first();
        $this->assertNotNull($seminar);
        $this->assertEquals('Ruang Seminar', $seminar->name);
        $this->assertEquals('seminar', $seminar->type);
        $this->assertEquals(5, $seminar->floor);

        // Semua ruang berada di Gedung J dan memiliki fasilitas seragam
        $expectedFacilities = ['AC', 'Proyektor', 'Kursi', 'Papan Tulis'];
        foreach (Room::all() as $room) {
            $this->assertEquals('Gedung J', $room->building);
            $this->assertEquals($expectedFacilities, $room->facilities);
        }

        // Pastikan tidak ada kolom kapasitas maupun atribut akses pada tabel rooms
        $this->assertFalse(Schema::hasColumn('rooms', 'capacity'));
        $this->assertFalse(Schema::hasColumn('rooms', 'kapasitas'));
        $this->assertFalse(Schema::hasColumn('rooms', 'access'));
        $this->assertFalse(Schema::hasColumn('rooms', 'akses'));
    }

    public function test_seeder_bersifat_idempoten_saat_dijalankan_dua_kali(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Jakarta'));

        $this->seed(DatabaseSeeder::class);

        $roomCountFirst = Room::count();
        $scheduleCountFirst = ClassSchedule::count();
        $bookingCountFirst = Booking::count();

        $this->assertEquals(29, $roomCountFirst);
        $this->assertGreaterThanOrEqual(140, $scheduleCountFirst);
        $this->assertEquals(25, $bookingCountFirst);

        // Jalankan ulang seeder
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals($roomCountFirst, Room::count());
        $this->assertEquals($scheduleCountFirst, ClassSchedule::count());
        $this->assertEquals($bookingCountFirst, Booking::count());
    }

    public function test_semua_data_jadwal_dan_booking_contoh_memiliki_penanda_resmi(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Jakarta'));

        $this->seed(DatabaseSeeder::class);

        $schedules = ClassSchedule::all();
        $this->assertNotEmpty($schedules);

        $hasNonRoundHour = false;
        foreach ($schedules as $schedule) {
            $this->assertTrue($schedule->is_sample);
            $this->assertStringStartsWith('[CONTOH]', $schedule->course_name);
            $this->assertEquals('Contoh (bukan data resmi)', $schedule->semester_label);
            $this->assertNull($schedule->effective_from);
            $this->assertNull($schedule->effective_until);
            $this->assertGreaterThanOrEqual(1, $schedule->day_of_week);
            $this->assertLessThanOrEqual(5, $schedule->day_of_week);

            if (! str_ends_with($schedule->start_time, ':00:00') || ! str_ends_with($schedule->end_time, ':00:00')) {
                $hasNonRoundHour = true;
            }
        }
        $this->assertTrue($hasNonRoundHour, 'Harus terdapat jadwal kuliah contoh dengan jam tidak bulat.');

        // Pastikan masih ada ruang yang tidak memiliki jadwal kuliah sama sekali
        $roomsWithoutSchedules = Room::doesntHave('classSchedules')->count();
        $this->assertGreaterThan(0, $roomsWithoutSchedules);

        $bookings = Booking::all();
        $this->assertCount(25, $bookings);
        foreach ($bookings as $booking) {
            $this->assertTrue($booking->is_sample);
            $this->assertStringStartsWith('[CONTOH]', $booking->purpose);
            $this->assertContains($booking->status, ['pending', 'approved', 'rejected', 'cancelled']);
            $dayIso = $booking->booking_date->dayOfWeekIso;
            $this->assertGreaterThanOrEqual(1, $dayIso);
            $this->assertLessThanOrEqual(5, $dayIso);
        }
    }

    public function test_data_contoh_tidak_memiliki_tumpang_tindih_antara_kuliah_dan_booking_aktif(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Jakarta'));

        $this->seed(DatabaseSeeder::class);

        $activeBookings = Booking::whereIn('status', ['pending', 'approved'])->get();
        $this->assertNotEmpty($activeBookings);

        // 1. Tidak ada dua booking pending/approved yang tumpang tindih pada ruang & tanggal sama
        $groupedBookings = $activeBookings->groupBy(
            fn (Booking $b) => $b->room_id . '|' . $b->booking_date->toDateString()
        );

        foreach ($groupedBookings as $group) {
            $items = $group->values();
            for ($i = 0; $i < $items->count(); $i++) {
                for ($j = $i + 1; $j < $items->count(); $j++) {
                    $a = $items[$i];
                    $b = $items[$j];
                    $overlaps = $a->start_time < $b->end_time && $a->end_time > $b->start_time;
                    $this->assertFalse(
                        $overlaps,
                        "Booking {$a->purpose} dan {$b->purpose} tidak boleh tumpang tindih."
                    );
                }
            }
        }

        // 2. Tidak ada booking pending/approved yang tumpang tindih dengan jadwal kuliah pada ruang & hari sama
        $schedulesByRoomDay = ClassSchedule::all()->groupBy(
            fn (ClassSchedule $s) => $s->room_id . '|' . $s->day_of_week
        );

        foreach ($activeBookings as $booking) {
            $dayIso = $booking->booking_date->dayOfWeekIso;
            $schedules = $schedulesByRoomDay->get($booking->room_id . '|' . $dayIso, collect());

            foreach ($schedules as $schedule) {
                $overlaps = $booking->start_time < $schedule->end_time && $booking->end_time > $schedule->start_time;
                $this->assertFalse(
                    $overlaps,
                    "Booking {$booking->purpose} tidak boleh tumpang tindih dengan {$schedule->course_name}."
                );
            }
        }
    }

    public function test_sample_schedule_seeder_tidak_membuat_user_baru_jika_akun_demo_belum_ada(): void
    {
        $this->seed(RoomSeeder::class);
        $this->assertEquals(0, User::count());

        $this->seed(SampleScheduleSeeder::class);

        $this->assertEquals(0, User::count());
        $this->assertEquals(0, Booking::count());
        $this->assertGreaterThanOrEqual(140, ClassSchedule::count());
    }

    public function test_sample_schedule_seeder_dijalankan_dua_kali_di_minggu_yang_sama_bookings_tetap_25(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Jakarta'));

        $this->seed(DatabaseSeeder::class);
        $this->assertEquals(25, Booking::where('is_sample', true)->count());

        $this->seed(SampleScheduleSeeder::class);
        $this->assertEquals(25, Booking::where('is_sample', true)->count());
    }

    public function test_sample_schedule_seeder_di_minggu_berikutnya_tetap_25_dan_tidak_menghapus_booking_asli(): void
    {
        $weekOne = Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($weekOne);

        $this->seed(DatabaseSeeder::class);
        $this->assertEquals(25, Booking::where('is_sample', true)->count());

        // Buat satu booking asli (is_sample = false) secara manual
        $room = Room::where('code', 'J.3.1')->firstOrFail();
        $user = User::where('email', 'ahmad.fauzi@std.umk.ac.id')->firstOrFail();
        $manualBooking = Booking::create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'booking_date' => $weekOne->copy()->addWeek()->startOfWeek()->toDateString(),
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'purpose' => 'Booking Asli Mahasiswa',
            'status' => 'approved',
            'is_sample' => false,
        ]);

        // Pindah ke minggu berikutnya lalu jalankan seeder lagi
        Carbon::setTestNow($weekOne->copy()->addWeek());
        $this->seed(SampleScheduleSeeder::class);

        $this->assertEquals(25, Booking::where('is_sample', true)->count());
        $this->assertEquals(1, Booking::where('is_sample', false)->count());
        $this->assertDatabaseHas('bookings', [
            'id' => $manualBooking->id,
            'purpose' => 'Booking Asli Mahasiswa',
            'is_sample' => false,
        ]);
    }

    public function test_kolom_class_schedules_is_sample_bernilai_false_bila_tidak_diisi_saat_insert_langsung(): void
    {
        $room = Room::factory()->create();

        $id = DB::table('class_schedules')->insertGetId([
            'room_id' => $room->id,
            'day_of_week' => 1,
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'course_name' => 'Jadwal Kuliah Resmi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = DB::table('class_schedules')->where('id', $id)->first();
        $this->assertNotNull($row);
        $this->assertEquals(0, $row->is_sample);
        $this->assertFalse((bool) $row->is_sample);
    }

    public function test_menghapus_room_atau_user_yang_masih_punya_booking_ditolak_oleh_database(): void
    {
        $room = Room::factory()->create();
        $user = User::factory()->mahasiswa()->create();

        Booking::factory()->create([
            'room_id' => $room->id,
            'user_id' => $user->id,
        ]);

        $roomExceptionThrown = false;
        try {
            $room->delete();
        } catch (QueryException $e) {
            $roomExceptionThrown = true;
        }
        $this->assertTrue($roomExceptionThrown, 'Menghapus room yang masih memiliki booking harus ditolak (restrictOnDelete).');
        $this->assertDatabaseHas('rooms', ['id' => $room->id]);

        $userExceptionThrown = false;
        try {
            $user->delete();
        } catch (QueryException $e) {
            $userExceptionThrown = true;
        }
        $this->assertTrue($userExceptionThrown, 'Menghapus user yang masih memiliki booking harus ditolak (restrictOnDelete).');
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_sample_schedule_seeder_tidak_menimpa_booking_asli_di_slot_yang_sama(): void
    {
        $testDate = Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($testDate);

        $this->seed(RoomSeeder::class);
        $ormawaUser = User::factory()->ormawa()->create(['email' => 'bem.ft@std.umk.ac.id']);
        $mahasiswaUser = User::factory()->mahasiswa()->create(['email' => 'ahmad.fauzi@std.umk.ac.id']);

        $room = Room::where('code', 'J.3.12')->firstOrFail();
        $mondayDate = $testDate->copy()->startOfWeek()->toDateString();

        // Buat booking asli (is_sample = false) tepat pada slot contoh:
        // ['J.3.12', 0, '08:00:00', '10:00:00', 'approved', 'ormawa', '[CONTOH] Rapat Koordinasi BEM']
        $realBooking = Booking::create([
            'room_id' => $room->id,
            'user_id' => $mahasiswaUser->id,
            'booking_date' => $mondayDate,
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'purpose' => 'Booking Asli Tepat di Slot Contoh',
            'status' => 'pending',
            'is_sample' => false,
        ]);

        // Juga uji kasus overlap pada slot contoh kedua:
        // ['J.3.12', 0, '13:00:00', '15:00:00', 'pending', 'mahasiswa', '[CONTOH] Diskusi Kelompok Tugas Akhir']
        $overlappingRealBooking = Booking::create([
            'room_id' => $room->id,
            'user_id' => $ormawaUser->id,
            'booking_date' => $mondayDate,
            'start_time' => '13:30:00',
            'end_time' => '14:30:00',
            'purpose' => 'Booking Asli Tumpang Tindih',
            'status' => 'approved',
            'is_sample' => false,
        ]);

        $this->seed(SampleScheduleSeeder::class);

        // Booking asli tetap utuh dan tidak berubah
        $realBooking->refresh();
        $this->assertFalse($realBooking->is_sample);
        $this->assertEquals($mahasiswaUser->id, $realBooking->user_id);
        $this->assertEquals('Booking Asli Tepat di Slot Contoh', $realBooking->purpose);
        $this->assertEquals('pending', $realBooking->status);

        $overlappingRealBooking->refresh();
        $this->assertFalse($overlappingRealBooking->is_sample);
        $this->assertEquals('Booking Asli Tumpang Tindih', $overlappingRealBooking->purpose);

        // Kedua baris contoh pada slot tersebut harus dilewati (25 - 2 = 23)
        $this->assertEquals(23, Booking::where('is_sample', true)->count());
        $this->assertEquals(2, Booking::where('is_sample', false)->count());
        $this->assertDatabaseMissing('bookings', ['purpose' => '[CONTOH] Rapat Koordinasi BEM']);
        $this->assertDatabaseMissing('bookings', ['purpose' => '[CONTOH] Diskusi Kelompok Tugas Akhir']);
    }
}
