<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Midtrans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(private Midtrans $midtrans)
    {
    }

    // PBI-13: pelanggan membayar pesanan secara online lewat Midtrans
    public function pay(Request $request, $orderId): RedirectResponse
    {
        $order = $request->user()->orders()->with(['items', 'user', 'paidPayment'])->findOrFail($orderId);

        if ($order->is_paid || $order->status === 'dibatalkan') {
            return redirect()->route('orders.show', $order->id)->with('error', 'Pesanan ini tidak perlu dibayar lagi.');
        }

        if (! $this->midtrans->isConfigured()) {
            return redirect()->route('orders.show', $order->id)->with('error', 'Pembayaran online belum aktif. Silakan bayar tunai di kasir.');
        }

        // Pakai lagi link pembayaran yang masih berlaku agar tidak tercipta tagihan ganda
        $pending = $order->payments()
            ->where('method', 'online')
            ->where('status', 'menunggu')
            ->where('created_at', '>', now()->subMinutes(Midtrans::EXPIRY_MINUTES))
            ->first();

        if ($pending?->redirect_url) {
            return redirect()->away($pending->redirect_url);
        }

        $payment = $order->payments()->create([
            'method' => 'online',
            'reference' => 'JOGO-' . $order->id . '-' . Str::upper(Str::random(6)),
            'amount' => $order->total_price,
            'status' => 'menunggu',
        ]);

        try {
            $url = $this->midtrans->createTransaction($payment, route('payments.finish'));
        } catch (Throwable $e) {
            Log::error('Gagal membuat transaksi Midtrans', ['payment' => $payment->id, 'error' => $e->getMessage()]);
            $payment->update(['status' => 'gagal']);

            return redirect()->route('orders.show', $order->id)->with('error', 'Gagal menghubungi layanan pembayaran. Coba lagi beberapa saat atau bayar tunai di kasir.');
        }

        $payment->update(['redirect_url' => $url]);

        return redirect()->away($url);
    }

    // Halaman tujuan setelah pelanggan selesai di Midtrans. Status dicek ulang ke Midtrans, bukan dari URL.
    public function finish(Request $request): RedirectResponse
    {
        $payment = Payment::where('reference', (string) $request->query('order_id'))
            ->whereHas('order', fn ($q) => $q->where('user_id', $request->user()->id))
            ->firstOrFail();

        try {
            $this->midtrans->applyStatus($payment, $this->midtrans->fetchStatus($payment->reference));
        } catch (Throwable $e) {
            Log::warning('Gagal cek status Midtrans', ['payment' => $payment->id, 'error' => $e->getMessage()]);
        }

        $message = match ($payment->fresh()->status) {
            'berhasil' => ['success', 'Pembayaran berhasil. Pesanan Anda sedang diproses.'],
            'menunggu' => ['success', 'Pembayaran sedang menunggu. Selesaikan pembayaran sesuai instruksi Midtrans.'],
            default => ['error', 'Pembayaran tidak berhasil. Silakan coba lagi atau bayar tunai di kasir.'],
        };

        return redirect()->route('orders.show', $payment->order_id)->with(...$message);
    }

    // PBI-14: notifikasi (webhook) dari Midtrans
    public function notification(Request $request): JsonResponse
    {
        $data = $request->all();

        if (! $this->midtrans->isValidSignature($data)) {
            return response()->json(['message' => 'Signature tidak valid'], 403);
        }

        $payment = Payment::with('order')->where('reference', $data['order_id'])->first();

        if ($payment) {
            $this->midtrans->applyStatus($payment, $data);
        }

        return response()->json(['message' => 'OK']);
    }
}
