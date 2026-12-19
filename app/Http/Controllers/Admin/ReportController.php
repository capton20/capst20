<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Reservation;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    // PBI-20: laporan penjualan, pembayaran, dan reservasi per periode
    public function index(Request $request): View
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], ['to.after_or_equal' => 'Tanggal akhir harus sesudah tanggal awal.']);

        $from = ($request->date('from') ?? today()->startOfMonth())->startOfDay();
        $to = ($request->date('to') ?? today())->endOfDay();

        // Penjualan: pesanan yang tidak dibatalkan
        $orders = Order::whereBetween('created_at', [$from, $to])->where('status', '!=', 'dibatalkan');
        $sales = [
            'orders' => (clone $orders)->count(),
            'value' => (float) (clone $orders)->sum('total_price'),
            'dine_in' => (clone $orders)->where('order_type', 'dine_in')->count(),
            'takeaway' => (clone $orders)->where('order_type', 'takeaway')->count(),
            'cancelled' => Order::whereBetween('created_at', [$from, $to])->where('status', 'dibatalkan')->count(),
        ];

        // Pembayaran: omzet dihitung dari pembayaran yang lunas
        $paid = Payment::where('status', 'berhasil')->whereBetween('paid_at', [$from, $to]);
        $revenue = (float) (clone $paid)->sum('amount');
        $byMethod = (clone $paid)->selectRaw('method, count(*) as total, sum(amount) as amount')
            ->groupBy('method')->get()->keyBy('method');
        $paymentStatus = Payment::whereBetween('created_at', [$from, $to])
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        // Omzet harian untuk grafik
        $daily = (clone $paid)->selectRaw('DATE(paid_at) as day, sum(amount) as amount')
            ->groupBy('day')->pluck('amount', 'day');
        $chart = collect(CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()))
            ->map(fn ($day) => ['date' => $day, 'amount' => (float) ($daily[$day->format('Y-m-d')] ?? 0)]);

        // Menu terlaris
        $topMenus = OrderItem::query()
            ->whereHas('order', fn ($q) => $q->whereBetween('created_at', [$from, $to])->where('status', '!=', 'dibatalkan'))
            ->selectRaw('menu_name, sum(quantity) as qty, sum(price * quantity) as amount')
            ->groupBy('menu_name')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        // Reservasi
        $reservations = Reservation::whereBetween('reserved_at', [$from, $to])
            ->selectRaw('status, count(*) as total, sum(guests) as guests')
            ->groupBy('status')->get()->keyBy('status');

        return view('admin.reports.index', compact(
            'from', 'to', 'sales', 'revenue', 'byMethod', 'paymentStatus', 'chart', 'topMenus', 'reservations'
        ));
    }
}
