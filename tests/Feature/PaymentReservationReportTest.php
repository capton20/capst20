<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentReservationReportTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => self::SERVER_KEY]);
    }

    private function makeOrder(User $customer, int $total = 22000): Order
    {
        $order = Order::create(['user_id' => $customer->id, 'order_type' => 'takeaway', 'total_price' => $total, 'status' => 'pending']);
        $order->items()->create(['menu_name' => 'Kopi Susu', 'price' => $total, 'quantity' => 1]);

        return $order;
    }

    private function signed(array $data): array
    {
        $data['signature_key'] = hash('sha512', $data['order_id'] . $data['status_code'] . $data['gross_amount'] . self::SERVER_KEY);

        return $data;
    }

    // ---------- PBI-13: pembayaran online ----------

    public function test_checkout_with_online_payment_redirects_to_midtrans(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'abc', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/abc'])]);
        $customer = User::factory()->create(['role' => 'customer']);
        $menu = Menu::factory()->create(['price' => 22000]);

        $this->actingAs($customer)->post(route('cart.store'), ['menu_id' => $menu->id]);
        $this->post(route('cart.checkout'), ['order_type' => 'takeaway', 'payment_method' => 'online'])
            ->assertRedirect(route('payments.pay', Order::first()->id));

        $this->get(route('payments.pay', Order::first()->id))->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/abc');

        $payment = Payment::first();
        $this->assertSame('menunggu', $payment->status);
        $this->assertSame('online', $payment->method);
        Http::assertSent(fn ($request) => $request['transaction_details']['gross_amount'] === 22000
            && $request['transaction_details']['order_id'] === $payment->reference);

        // Klik bayar lagi memakai link yang sama, tidak membuat tagihan baru
        $this->get(route('payments.pay', Order::first()->id))->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/abc');
        $this->assertSame(1, Payment::count());
    }

    public function test_online_payment_is_refused_when_midtrans_is_not_configured(): void
    {
        config(['services.midtrans.server_key' => null]);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->makeOrder($customer);

        $this->actingAs($customer)->get(route('payments.pay', $order->id))->assertSessionHas('error');
        $this->assertSame(0, Payment::count());
    }

    public function test_customer_cannot_pay_someone_elses_order(): void
    {
        $order = $this->makeOrder(User::factory()->create());

        $this->actingAs(User::factory()->create())->get(route('payments.pay', $order->id))->assertNotFound();
    }

    public function test_finish_page_checks_status_with_midtrans(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->makeOrder($customer);
        $payment = $order->payments()->create(['method' => 'online', 'reference' => 'JOGO-1-ABC', 'amount' => 22000]);

        Http::fake(['api.sandbox.midtrans.com/v2/JOGO-1-ABC/status' => Http::response([
            'order_id' => 'JOGO-1-ABC', 'transaction_status' => 'settlement', 'payment_type' => 'qris', 'gross_amount' => '22000.00',
        ])]);

        // Status di URL diabaikan, yang dipakai hasil cek ke Midtrans
        $this->actingAs($customer)->get(route('payments.finish', ['order_id' => 'JOGO-1-ABC', 'transaction_status' => 'pending']))
            ->assertRedirect(route('orders.show', $order->id));

        $this->assertSame('berhasil', $payment->fresh()->status);
        $this->assertSame('qris', $payment->fresh()->channel);
        $this->assertSame('diterima', $order->fresh()->status);
    }

    // ---------- PBI-14: webhook ----------

    public function test_webhook_updates_payment_and_order(): void
    {
        $order = $this->makeOrder(User::factory()->create());
        $payment = $order->payments()->create(['method' => 'online', 'reference' => 'JOGO-1-XYZ', 'amount' => 22000]);

        $this->postJson(route('payments.notification'), $this->signed([
            'order_id' => 'JOGO-1-XYZ', 'status_code' => '200', 'gross_amount' => '22000.00',
            'transaction_status' => 'settlement', 'payment_type' => 'gopay',
        ]))->assertOk();

        $this->assertSame('berhasil', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertSame('diterima', $order->fresh()->status);

        // Notifikasi lama (expire) yang datang belakangan tidak menurunkan status lunas
        $this->postJson(route('payments.notification'), $this->signed([
            'order_id' => 'JOGO-1-XYZ', 'status_code' => '407', 'gross_amount' => '22000.00', 'transaction_status' => 'expire',
        ]))->assertOk();
        $this->assertSame('berhasil', $payment->fresh()->status);
    }

    public function test_webhook_marks_expired_payment(): void
    {
        $order = $this->makeOrder(User::factory()->create());
        $payment = $order->payments()->create(['method' => 'online', 'reference' => 'JOGO-1-EXP', 'amount' => 22000]);

        $this->postJson(route('payments.notification'), $this->signed([
            'order_id' => 'JOGO-1-EXP', 'status_code' => '407', 'gross_amount' => '22000.00', 'transaction_status' => 'expire',
        ]))->assertOk();

        $this->assertSame('kedaluwarsa', $payment->fresh()->status);
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_webhook_rejects_bad_signature_and_wrong_amount(): void
    {
        $order = $this->makeOrder(User::factory()->create());
        $payment = $order->payments()->create(['method' => 'online', 'reference' => 'JOGO-1-BAD', 'amount' => 22000]);

        $this->postJson(route('payments.notification'), [
            'order_id' => 'JOGO-1-BAD', 'status_code' => '200', 'gross_amount' => '22000.00',
            'transaction_status' => 'settlement', 'signature_key' => 'palsu',
        ])->assertForbidden();

        $this->postJson(route('payments.notification'), $this->signed([
            'order_id' => 'JOGO-1-BAD', 'status_code' => '200', 'gross_amount' => '1000.00', 'transaction_status' => 'settlement',
        ]))->assertOk();

        $this->assertSame('menunggu', $payment->fresh()->status);
    }

    // ---------- PBI-15 & 16: tunai, struk, riwayat ----------

    public function test_kasir_records_cash_payment_and_prints_receipt(): void
    {
        $kasir = User::factory()->kasir()->create(['name' => 'Kasir Satu']);
        $order = $this->makeOrder(User::factory()->create());

        $this->actingAs($kasir)->get(route('kasir.orders.receipt', $order))->assertSessionHas('error');

        $this->post(route('kasir.orders.cash', $order), ['cash_received' => 20000])->assertSessionHasErrors('cash_received');

        $this->post(route('kasir.orders.cash', $order), ['cash_received' => 50000])
            ->assertRedirect(route('kasir.orders.receipt', $order));

        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'method' => 'tunai', 'status' => 'berhasil', 'cashier_id' => $kasir->id]);
        $this->assertSame('diterima', $order->fresh()->status);

        $this->get(route('kasir.orders.receipt', $order))->assertOk()
            ->assertSee('LUNAS')->assertSee('28.000')->assertSee('Kasir Satu');

        // Tidak bisa dicatat dua kali
        $this->post(route('kasir.orders.cash', $order), ['cash_received' => 50000])->assertSessionHas('error');
        $this->assertSame(1, Payment::count());
    }

    public function test_kasir_sees_payment_history_with_status(): void
    {
        $kasir = User::factory()->kasir()->create();
        $order = $this->makeOrder(User::factory()->create());
        $order->payments()->create(['method' => 'online', 'reference' => 'JOGO-1-HIS', 'amount' => 22000, 'status' => 'kedaluwarsa']);

        $this->actingAs($kasir)->get(route('kasir.payments.index'))->assertOk()->assertSee('JOGO-1-HIS')->assertSee('Kedaluwarsa');
        $this->get(route('kasir.payments.index', ['status' => 'berhasil']))->assertOk()->assertDontSee('JOGO-1-HIS');
        $this->get(route('kasir.orders.index', ['order' => $order->id]))->assertOk()->assertSee('Belum dibayar');
    }

    // ---------- PBI-17, 18, 19: reservasi ----------

    private function reservationInput(array $override = []): array
    {
        return array_merge([
            'date' => today()->addDay()->format('Y-m-d'),
            'time' => '19:00',
            'guests' => 2,
            'contact_name' => 'Dimas',
            'contact_phone' => '081234567890',
            'dining_table_id' => DiningTable::first()?->id,
        ], $override);
    }

    public function test_reservation_uses_chosen_table_and_prevents_clash(): void
    {
        $small = DiningTable::create(['number' => '01', 'capacity' => 2]);
        $big = DiningTable::create(['number' => '02', 'capacity' => 4]);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->post(route('reservations.store'), $this->reservationInput(['dining_table_id' => $small->id]))
            ->assertRedirect(route('reservations.index'));
        $this->assertSame($small->id, Reservation::first()->dining_table_id);

        // Meja 01 masih dipakai satu jam kemudian
        $this->post(route('reservations.store'), $this->reservationInput(['dining_table_id' => $small->id, 'time' => '20:00']))
            ->assertSessionHasErrors('dining_table_id');

        // Meja lain di jam yang sama boleh
        $this->post(route('reservations.store'), $this->reservationInput(['dining_table_id' => $big->id, 'time' => '20:00']))->assertSessionHasNoErrors();

        // Jumlah orang melebihi kapasitas meja yang dipilih
        $this->post(route('reservations.store'), $this->reservationInput(['dining_table_id' => $small->id, 'guests' => 4, 'date' => today()->addDays(3)->format('Y-m-d')]))
            ->assertSessionHasErrors('dining_table_id');

        // Tanpa memilih meja
        $this->post(route('reservations.store'), $this->reservationInput(['dining_table_id' => null]))->assertSessionHasErrors('dining_table_id');

        // Dua jam setelahnya meja 01 kosong lagi
        $this->post(route('reservations.store'), $this->reservationInput(['dining_table_id' => $small->id, 'date' => today()->addDays(2)->format('Y-m-d')]))->assertSessionHasNoErrors();

        $this->assertSame(3, Reservation::count());
    }

    public function test_reservation_validates_schedule_and_capacity(): void
    {
        DiningTable::create(['number' => '01', 'capacity' => 4]);
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer);

        // Jam buka 18.00 - 23.00, reservasi terakhir 21.00
        $this->post(route('reservations.store'), $this->reservationInput(['time' => '21:30']))->assertSessionHasErrors('time');
        $this->post(route('reservations.store'), $this->reservationInput(['time' => '17:00']))->assertSessionHasErrors('time');
        $this->post(route('reservations.store'), $this->reservationInput(['date' => today()->subDay()->format('Y-m-d')]))->assertSessionHasErrors('date');
        $this->post(route('reservations.store'), $this->reservationInput(['guests' => 9]))->assertSessionHasErrors('guests');
        $this->post(route('reservations.store'), $this->reservationInput(['contact_phone' => '12345']))->assertSessionHasErrors('contact_phone');

        $this->assertSame(0, Reservation::count());

        // Batas jam buka dan jam reservasi terakhir masih diterima
        $this->post(route('reservations.store'), $this->reservationInput(['time' => '18:00']))->assertSessionHasNoErrors();
        $this->post(route('reservations.store'), $this->reservationInput(['time' => '21:00', 'date' => today()->addDays(2)->format('Y-m-d')]))->assertSessionHasNoErrors();
        $this->assertSame(2, Reservation::count());
    }

    public function test_kasir_confirms_rejects_and_customer_sees_status(): void
    {
        $table = DiningTable::create(['number' => '01', 'capacity' => 4]);
        $customer = User::factory()->create(['role' => 'customer']);
        $kasir = User::factory()->kasir()->create();
        $make = fn () => Reservation::create([
            'user_id' => $customer->id, 'dining_table_id' => $table->id, 'reserved_at' => now()->addDay()->setTime(19, 0),
            'guests' => 2, 'contact_name' => 'Dimas', 'contact_phone' => '081234567890', 'status' => 'menunggu',
        ]);
        $first = $make();
        $second = $make();

        $this->actingAs($kasir)->get(route('kasir.reservations.index'))->assertOk()->assertSee('Dimas');

        $this->patch(route('kasir.reservations.status', $first), ['status' => 'dikonfirmasi'])->assertSessionHas('success');
        $this->assertSame('dikonfirmasi', $first->fresh()->status);

        // Tolak wajib dengan alasan, dan reservasi yang sudah dikonfirmasi tidak bisa ditolak
        $this->patch(route('kasir.reservations.status', $second), ['status' => 'ditolak'])->assertSessionHasErrors('status_reason');
        $this->patch(route('kasir.reservations.status', $second), ['status' => 'ditolak', 'status_reason' => 'Meja penuh acara'])->assertSessionHas('success');
        $this->patch(route('kasir.reservations.status', $first), ['status' => 'ditolak', 'status_reason' => 'x'])->assertSessionHas('error');

        $this->actingAs($customer)->get(route('reservations.index'))->assertOk()
            ->assertSee('Dikonfirmasi')->assertSee('Ditolak')->assertSee('Meja penuh acara');
        $this->actingAs($customer)->patch(route('kasir.reservations.status', $first), ['status' => 'dibatalkan', 'status_reason' => 'x'])->assertForbidden();
    }

    // ---------- PBI-20: laporan ----------

    public function test_admin_report_shows_revenue_and_top_menu(): void
    {
        $admin = User::factory()->admin()->create();
        $order = $this->makeOrder(User::factory()->create(), 30000);
        $order->payments()->create(['method' => 'tunai', 'amount' => 30000, 'status' => 'berhasil', 'paid_at' => now()]);

        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()
            ->assertSee('Rp 30.000')->assertSee('Kopi Susu');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Omzet Hari Ini');
        $this->get(route('admin.reports.index', ['from' => '2026-11-10', 'to' => '2026-11-01']))->assertSessionHasErrors('to');

        $this->actingAs(User::factory()->kasir()->create())->get(route('admin.reports.index'))->assertForbidden();
    }
}
