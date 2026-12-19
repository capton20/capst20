<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index(): View
    {
        $stats = [
            'total_users' => User::count(),
            'total_admins' => User::where('role', 'admin')->count(),
            'total_kasir' => User::where('role', 'kasir')->count(),
            'total_categories' => Category::count(),
            'total_menus' => Menu::count(),
            // Ringkasan hari ini (PBI-20)
            'revenue_today' => Payment::where('status', 'berhasil')->whereDate('paid_at', today())->sum('amount'),
            'orders_today' => Order::whereDate('created_at', today())->where('status', '!=', 'dibatalkan')->count(),
            'reservations_pending' => Reservation::where('status', 'menunggu')->where('reserved_at', '>=', now())->count(),
        ];

        $recentMenus = Menu::with('category')->latest()->take(5)->get();
        $recentUsers = User::latest()->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentMenus', 'recentUsers'));
    }
}
