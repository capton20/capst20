<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    // PBI-16: riwayat transaksi pembayaran
    public function index(Request $request): View
    {
        $from = $request->date('from') ?? today()->subDays(6);
        $to = $request->date('to') ?? today();

        $query = Payment::with(['order.user', 'cashier'])
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('method')) {
            $query->where('method', $request->input('method'));
        }

        $summary = (clone $query)->selectRaw('status, count(*) as total, sum(amount) as amount')
            ->groupBy('status')->get()->keyBy('status');

        $payments = $query->latest()->paginate(15)->withQueryString();

        return view('kasir.payments.index', compact('payments', 'summary', 'from', 'to'));
    }

    // PBI-15: catat pembayaran tunai
    public function storeCash(Request $request, Order $order): RedirectResponse
    {
        if ($order->is_paid) {
            return back()->with('error', "Pesanan {$order->code} sudah lunas.");
        }

        if ($order->status === 'dibatalkan') {
            return back()->with('error', "Pesanan {$order->code} sudah dibatalkan.");
        }

        $validated = $request->validate([
            'cash_received' => ['required', 'numeric', 'min:' . $order->total_price, 'max:100000000'],
        ], [
            'cash_received.min' => 'Uang diterima kurang dari total tagihan.',
        ]);

        DB::transaction(function () use ($request, $order, $validated) {
            $order->payments()->create([
                'method' => 'tunai',
                'amount' => $order->total_price,
                'cash_received' => $validated['cash_received'],
                'status' => 'berhasil',
                'cashier_id' => $request->user()->id,
                'paid_at' => now(),
            ]);

            if ($order->status === 'pending') {
                $order->update(['status' => 'diterima']);
            }
        });

        return redirect()->route('kasir.orders.receipt', $order)->with('success', 'Pembayaran tunai tercatat.');
    }

    // PBI-15: struk untuk transaksi tunai maupun online
    public function receipt(Order $order): View|RedirectResponse
    {
        $order->load(['items', 'diningTable', 'user', 'paidPayment.cashier']);

        if (! $order->is_paid) {
            return back()->with('error', "Pesanan {$order->code} belum lunas, struk belum bisa dicetak.");
        }

        return view('kasir.payments.receipt', compact('order'));
    }
}
