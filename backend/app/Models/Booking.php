<?php

namespace App\Models;

use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'room_id',
    'user_id',
    'booking_date',
    'start_time',
    'end_time',
    'purpose',
    'status',
    'is_sample',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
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
            'user_id' => 'integer',
            'booking_date' => 'date',
            'is_sample' => 'boolean',
        ];
    }

    /**
     * Ruangan yang dipesan.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Pemohon yang mengajukan booking.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
