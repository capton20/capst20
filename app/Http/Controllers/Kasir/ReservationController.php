<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservationController extends Controller
{
    // Perubahan status yang boleh dilakukan kasir (PBI-18)
    private const TRANSITIONS = [
        'dikonfirmasi' => ['menunggu'],
        'ditolak' => ['menunggu'],
        'dibatalkan' => ['menunggu', 'dikonfirmasi'],
    ];

    public function index(Request $request): View
    {
        $date = $request->date('date');

        $query = Reservation::with(['user', 'diningTable'])->orderBy('reserved_at');

        if ($date) {
            $query->whereDate('reserved_at', $date);
        } else {
            // Default: reservasi hari ini dan yang akan datang
            $query->where('reserved_at', '>=', today());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $reservations = $query->paginate(20)->withQueryString();

        $counts = Reservation::where('reserved_at', '>=', today())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('kasir.reservations.index', compact('reservations', 'counts', 'date'));
    }

    public function updateStatus(Request $request, Reservation $reservation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::TRANSITIONS))],
            'status_reason' => ['nullable', 'required_if:status,ditolak,dibatalkan', 'string', 'max:255'],
        ], [
            'status_reason.required_if' => 'Isi alasan saat menolak atau membatalkan reservasi.',
        ]);

        if (! in_array($reservation->status, self::TRANSITIONS[$validated['status']], true)) {
            return back()->with('error', "Reservasi berstatus {$reservation->status_label} tidak bisa diubah ke " . Reservation::STATUSES[$validated['status']] . '.');
        }

        $reservation->update([
            'status' => $validated['status'],
            'status_reason' => $validated['status_reason'] ?? null,
        ]);

        return back()->with('success', "Reservasi {$reservation->contact_name} ({$reservation->reserved_at->format('d/m H:i')}) diubah menjadi {$reservation->status_label}.");
    }
}
