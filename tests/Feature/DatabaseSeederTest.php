<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_fills_demo_data_once(): void
    {
        Storage::fake('public');

        $this->seed();
        $counts = [Order::count(), Payment::count(), Reservation::count()];
        $this->seed();

        $this->assertSame($counts, [Order::count(), Payment::count(), Reservation::count()]);
        $this->assertSame(7, Reservation::count());
        $this->assertEqualsCanonicalizing(array_keys(Order::STATUSES), Order::distinct()->pluck('status')->all());
        $this->assertTrue(Menu::all()->every(fn ($menu) => $menu->image_url !== null));

        $this->post('/login', ['email' => 'pelanggan@jogokopi.com', 'password' => 'password']);
        $this->assertAuthenticated();
        $this->get('/orders')->assertOk();
        $this->get('/reservations')->assertOk();
    }
}
