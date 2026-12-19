<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    // PBI-19: pelanggan melihat status reservasinya
    public function index(Request $request): View
    {
        $reservations = $request->user()->reservations()->with('diningTable')->latest('reserved_at')->get();

        return view('customer.reservations.index', compact('reservations'));
    }

    public function create(Request $request): View
    {
        $tables = DiningTable::where('is_active', true)->orderBy('number')->get();

        return view('customer.reservations.create', [
            'tables' => $tables,
            'maxGuests' => (int) $tables->max('capacity'),
            'user' => $request->user(),
        ]);
    }

    // PBI-17: form reservasi dengan validasi jadwal & ketersediaan meja
    public function store(Request $request): RedirectResponse
    {
        $maxGuests = (int) DiningTable::where('is_active', true)->max('capacity');

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . today()->addDays(30)->format('Y-m-d')],
            'time' => ['required', 'date_format:H:i'],
            'guests' => ['required', 'integer', 'min:1', 'max:' . max($maxGuests, 1)],
            'dining_table_id' => ['required', Rule::exists('dining_tables', 'id')->where('is_active', true)],
            'contact_name' => ['required', 'string', 'max:100'],
            'contact_phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'date.after_or_equal' => 'Tanggal reservasi tidak boleh di masa lalu.',
            'date.before_or_equal' => 'Reservasi hanya bisa dibuat maksimal 30 hari ke depan.',
            'guests.max' => 'Jumlah orang melebihi kapasitas meja terbesar (:max kursi). Hubungi kasir untuk rombongan besar.',
            'contact_phone.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'dining_table_id.required' => 'Pilih nomor meja yang ingin direservasi.',
            'dining_table_id.exists' => 'Meja yang dipilih tidak tersedia.',
        ]);

        $table = DiningTable::find($validated['dining_table_id']);

        if ($validated['guests'] > $table->capacity) {
            throw ValidationException::withMessages([
                'dining_table_id' => "Meja {$table->number} hanya untuk {$table->capacity} orang. Pilih meja yang lebih besar.",
            ]);
        }

        $at = Carbon::createFromFormat('Y-m-d H:i', $validated['date'] . ' ' . $validated['time']);

        if ($at->hour < Reservation::OPEN_HOUR || $at->copy()->setTime(Reservation::LAST_BOOKING_HOUR, 0)->lt($at)) {
            throw ValidationException::withMessages([
                'time' => 'Jam reservasi tersedia pukul 18.00 sampai 21.00 (kafe tutup pukul 23.00).',
            ]);
        }

        if ($at->lte(now()->addMinutes(30))) {
            throw ValidationException::withMessages([
                'time' => 'Reservasi minimal 30 menit sebelum jadwal kedatangan.',
            ]);
        }

        // Kunci baris meja agar dua reservasi bersamaan tidak memesan meja yang sama
        $reservation = DB::transaction(function () use ($request, $validated, $at, $table) {
            DiningTable::whereKey($table->id)->lockForUpdate()->first();

            if (Reservation::isTableBooked($table->id, $at)) {
                return null;
            }

            return $request->user()->reservations()->create([
                'dining_table_id' => $table->id,
                'reserved_at' => $at,
                'guests' => $validated['guests'],
                'contact_name' => $validated['contact_name'],
                'contact_phone' => $validated['contact_phone'],
                'note' => $validated['note'] ?? null,
                'status' => 'menunggu',
            ]);
        });

        if (! $reservation) {
            throw ValidationException::withMessages([
                'dining_table_id' => "Meja {$table->number} sudah dipesan sekitar pukul {$at->format('H:i')} tanggal {$at->format('d/m/Y')}. Pilih meja atau jam lain.",
            ]);
        }

        return redirect()->route('reservations.index')
            ->with('success', "Reservasi untuk {$at->format('d/m/Y H:i')} terkirim. Tunggu konfirmasi dari kasir.");
    }
}
