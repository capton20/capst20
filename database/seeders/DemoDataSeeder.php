<?php

namespace Database\Seeders;

use App\Models\DiningTable;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh untuk demo: akun pelanggan, pesanan, pembayaran, dan reservasi.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $customers = collect([
            ['name' => 'Rina Pelanggan', 'email' => 'pelanggan@jogokopi.com'],
            ['name' => 'Budi Santoso', 'email' => 'budi@jogokopi.com'],
            ['name' => 'Siti Aminah', 'email' => 'siti@jogokopi.com'],
        ])->map(fn ($data) => User::firstOrCreate(['email' => $data['email']], [
            'name' => $data['name'],
            'password' => Hash::make(env('SEED_PASSWORD', 'password')),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]));

        // Jangan menggandakan transaksi kalau seeder dijalankan lagi
        if (Order::whereIn('user_id', $customers->pluck('id'))->exists()
            || Reservation::whereIn('user_id', $customers->pluck('id'))->exists()) {
            return;
        }

        DB::transaction(function () use ($customers) {
            $this->seedOrders($customers);
            $this->seedReservations($customers);
        });
    }

    private function seedOrders($customers): void
    {
        $channels = ['qris', 'gopay', 'bank_transfer', 'shopeepay'];

        // Riwayat 14 hari terakhir, 2-4 pesanan per malam
        for ($day = 14; $day >= 1; $day--) {
            for ($n = 0; $n < 2 + $day % 3; $n++) {
                $i = $day * 3 + $n;
                $at = today()->subDays($day)->setTime(18 + $n, ($i * 7) % 60);

                if ($i % 11 === 0) {
                    $this->order($customers[$i % 3], $i, 'dibatalkan', $at, 'online', 'kedaluwarsa');
                } elseif ($i % 2 === 0) {
                    $this->order($customers[$i % 3], $i, 'selesai', $at, 'tunai', 'berhasil');
                } else {
                    $this->order($customers[$i % 3], $i, 'selesai', $at, 'online', 'berhasil', $channels[intdiv($i, 2) % 4]);
                }
            }
        }

        // Pesanan terbaru, satu untuk tiap status
        $this->order($customers[2], 1, 'selesai', now()->subMinutes(70), 'tunai', 'berhasil');
        $this->order($customers[1], 2, 'dibatalkan', now()->subMinutes(60), 'online', 'gagal', 'gopay');
        $this->order($customers[0], 3, 'siap', now()->subMinutes(35), 'online', 'berhasil', 'gopay');
        $this->order($customers[1], 4, 'diproses', now()->subMinutes(25), 'tunai', 'berhasil');
        $this->order($customers[2], 5, 'diterima', now()->subMinutes(15), 'online', 'berhasil', 'qris');
        $this->order($customers[0], 6, 'pending', now()->subMinutes(5)); // belum dibayar
    }

    /**
     * $i menentukan menu, jumlah, dan meja, sehingga hasil seeder selalu sama.
     */
    private function order(User $user, int $i, string $status, CarbonInterface $at, ?string $method = null, ?string $paymentStatus = null, ?string $channel = null): void
    {
        $menus = Menu::orderBy('id')->take(5)->get();
        $tables = DiningTable::orderBy('id')->take(6)->get();
        $takeaway = $i % 4 === 0;

        $items = collect([
            ['menu' => $menus[$i % $menus->count()], 'quantity' => 1 + $i % 2],
            ['menu' => $menus[($i + 2) % $menus->count()], 'quantity' => 1],
        ]);
        $total = $items->sum(fn ($item) => $item['menu']->price * $item['quantity']);

        $order = Order::forceCreate([
            'user_id' => $user->id,
            'order_type' => $takeaway ? 'takeaway' : 'dine_in',
            'dining_table_id' => $takeaway ? null : $tables[$i % $tables->count()]->id,
            'total_price' => $total,
            'status' => $status,
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        foreach ($items as $item) {
            $order->items()->create([
                'menu_id' => $item['menu']->id,
                'menu_name' => $item['menu']->name,
                'price' => $item['menu']->price,
                'quantity' => $item['quantity'],
            ]);
        }

        if ($method === null) {
            return;
        }

        $paid = $paymentStatus === 'berhasil';
        $cash = $method === 'tunai';

        $order->payments()->forceCreate([
            'method' => $method,
            'reference' => $cash ? null : "DEMO-{$order->id}",
            'channel' => $channel,
            'amount' => $total,
            'status' => $paymentStatus,
            'cash_received' => $cash ? ceil($total / 50000) * 50000 : null,
            'cashier_id' => $cash ? User::where('role', 'kasir')->value('id') : null,
            'paid_at' => $paid ? $at->copy()->addMinutes(3) : null,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    private function seedReservations($customers): void
    {
        // [pelanggan, hari dari sekarang, jam, nomor meja, jumlah orang, status, catatan, alasan]
        $rows = [
            [0, -7, 19, '02', 4, 'dikonfirmasi', 'Makan malam keluarga', null],
            [1, -5, 20, '08', 6, 'dikonfirmasi', null, null],
            [2, -4, 18, '03', 3, 'ditolak', null, 'Meja dipakai untuk acara internal'],
            [1, -2, 19, '01', 2, 'dibatalkan', null, 'Pelanggan berhalangan hadir'],
            [0, 1, 19, '02', 4, 'dikonfirmasi', 'Dekat stop kontak', null],
            [1, 2, 20, '08', 5, 'menunggu', 'Ulang tahun teman', null],
            [2, 3, 18, '07', 2, 'menunggu', null, null],
        ];

        foreach ($rows as [$c, $days, $hour, $number, $guests, $status, $note, $reason]) {
            $table = DiningTable::where('number', $number)->first();
            $at = today()->addDays($days)->setTime($hour, 0);

            // Lewati kalau mejanya sudah dihapus atau sudah direservasi orang lain
            if (! $table || Reservation::isTableBooked($table->id, $at)) {
                continue;
            }

            $createdAt = $days < 0 ? $at->copy()->subDay() : now()->subHours(2);

            Reservation::forceCreate([
                'user_id' => $customers[$c]->id,
                'dining_table_id' => $table->id,
                'reserved_at' => $at,
                'guests' => $guests,
                'contact_name' => $customers[$c]->name,
                'contact_phone' => '08120000000' . ($c + 1),
                'note' => $note,
                'status' => $status,
                'status_reason' => $reason,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }
}
