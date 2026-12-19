<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'dining_table_id', 'reserved_at', 'guests', 'contact_name', 'contact_phone', 'note', 'status', 'status_reason'])]
class Reservation extends Model
{
    public const STATUSES = [
        'menunggu' => 'Menunggu Konfirmasi',
        'dikonfirmasi' => 'Dikonfirmasi',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    // Status yang masih memakai meja
    public const ACTIVE = ['menunggu', 'dikonfirmasi'];

    public const DURATION_HOURS = 2;
    // Jam buka JOGO 18.00 - 23.00 (Tabel 4.1 laporan)
    public const OPEN_HOUR = 18;
    public const LAST_BOOKING_HOUR = 21; // tutup 23.00, durasi 2 jam

    protected function casts(): array
    {
        return [
            'reserved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Apakah meja sudah dipesan reservasi lain dalam rentang 2 jam sebelum/sesudah jadwal (PBI-17).
     */
    public static function isTableBooked(int $tableId, CarbonInterface $at): bool
    {
        return self::where('dining_table_id', $tableId)
            ->whereIn('status', self::ACTIVE)
            ->where('reserved_at', '>', $at->copy()->subHours(self::DURATION_HOURS))
            ->where('reserved_at', '<', $at->copy()->addHours(self::DURATION_HOURS))
            ->exists();
    }
}
