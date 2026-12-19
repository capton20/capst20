<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'method', 'reference', 'channel', 'amount', 'status', 'redirect_url', 'cash_received', 'cashier_id', 'paid_at'])]
class Payment extends Model
{
    public const STATUSES = [
        'menunggu' => 'Menunggu',
        'berhasil' => 'Berhasil',
        'gagal' => 'Gagal',
        'kedaluwarsa' => 'Kedaluwarsa',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getChannelLabelAttribute(): string
    {
        if ($this->method === 'tunai') {
            return 'Tunai';
        }

        return match ($this->channel) {
            'qris' => 'QRIS',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'bank_transfer', 'echannel', 'permata' => 'Virtual Account',
            null => 'Online',
            default => ucwords(str_replace('_', ' ', $this->channel)),
        };
    }

    public function getChangeAttribute(): float
    {
        return $this->cash_received ? (float) $this->cash_received - (float) $this->amount : 0;
    }
}
