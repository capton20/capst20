<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Integrasi Midtrans Snap lewat HTTP (PBI-13 & PBI-14).
 * Dokumentasi: https://docs.midtrans.com/reference/snap-api
 */
class Midtrans
{
    // Batas waktu bayar online, sama dengan masa berlaku link Snap
    public const EXPIRY_MINUTES = 60;

    public function isConfigured(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    /**
     * Membuat transaksi Snap dan mengembalikan URL halaman pembayaran Midtrans.
     */
    public function createTransaction(Payment $payment, string $finishUrl): string
    {
        $order = $payment->order;

        $response = $this->http($this->snapUrl())->post('/snap/v1/transactions', [
            'transaction_details' => [
                'order_id' => $payment->reference,
                'gross_amount' => (int) $payment->amount,
            ],
            'item_details' => $order->items->map(fn ($item) => [
                'id' => (string) ($item->menu_id ?? $item->id),
                'name' => mb_substr($item->menu_name, 0, 50),
                'price' => (int) $item->price,
                'quantity' => $item->quantity,
            ])->values()->all(),
            'customer_details' => [
                'first_name' => $order->user->name,
                'email' => $order->user->email,
            ],
            'enabled_payments' => ['other_qris', 'gopay', 'shopeepay', 'bca_va', 'bni_va', 'bri_va', 'permata_va'],
            'expiry' => ['unit' => 'minutes', 'duration' => self::EXPIRY_MINUTES],
            'callbacks' => ['finish' => $finishUrl],
        ]);

        if ($response->failed() || ! $response->json('redirect_url')) {
            throw new RuntimeException('Midtrans menolak transaksi: ' . $response->body());
        }

        return $response->json('redirect_url');
    }

    /**
     * Mengambil status transaksi langsung dari Midtrans.
     */
    public function fetchStatus(string $reference): array
    {
        return $this->http($this->apiUrl())->get("/v2/{$reference}/status")->json() ?? [];
    }

    /**
     * Cek signature notifikasi: SHA512(order_id + status_code + gross_amount + server_key).
     */
    public function isValidSignature(array $data): bool
    {
        $expected = hash('sha512', ($data['order_id'] ?? '') . ($data['status_code'] ?? '') . ($data['gross_amount'] ?? '') . config('services.midtrans.server_key'));

        return hash_equals($expected, (string) ($data['signature_key'] ?? ''));
    }

    /**
     * Memperbarui status pembayaran & pesanan dari data status Midtrans.
     * Dipakai oleh webhook dan saat pelanggan kembali dari halaman Midtrans.
     */
    public function applyStatus(Payment $payment, array $data): Payment
    {
        $status = match ($data['transaction_status'] ?? null) {
            'settlement' => 'berhasil',
            'capture' => ($data['fraud_status'] ?? 'accept') === 'accept' ? 'berhasil' : 'gagal',
            'pending' => 'menunggu',
            'expire' => 'kedaluwarsa',
            'deny', 'cancel', 'failure' => 'gagal',
            default => null,
        };

        // Nominal harus sama dengan tagihan, dan pembayaran yang sudah lunas tidak boleh turun status
        if ($status === null || $payment->status === 'berhasil'
            || (int) ($data['gross_amount'] ?? 0) !== (int) $payment->amount) {
            return $payment;
        }

        DB::transaction(function () use ($payment, $status, $data) {
            $payment->update([
                'status' => $status,
                'channel' => $data['payment_type'] ?? $payment->channel,
                'paid_at' => $status === 'berhasil' ? now() : null,
            ]);

            // Pesanan yang sudah dibayar otomatis diterima kasir
            if ($status === 'berhasil' && $payment->order->status === 'pending') {
                $payment->order->update(['status' => 'diterima']);
            }
        });

        return $payment;
    }

    private function http(string $baseUrl)
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi di file .env');
        }

        return Http::baseUrl($baseUrl)
            ->withBasicAuth(config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(15);
    }

    private function snapUrl(): string
    {
        return config('services.midtrans.is_production') ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    private function apiUrl(): string
    {
        return config('services.midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }
}
