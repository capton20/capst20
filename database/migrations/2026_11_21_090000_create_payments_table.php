<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('method');                  // tunai | online
            $table->string('reference')->nullable()->unique(); // order_id yang dikirim ke Midtrans
            $table->string('channel')->nullable();     // qris, gopay, bank_transfer, dll dari Midtrans
            $table->decimal('amount', 12, 2);
            $table->string('status')->default('menunggu'); // menunggu | berhasil | gagal | kedaluwarsa
            $table->string('redirect_url')->nullable();
            $table->decimal('cash_received', 12, 2)->nullable();
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
