<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dining_table_id')->nullable()->constrained('dining_tables')->nullOnDelete();
            $table->dateTime('reserved_at');
            $table->unsignedSmallInteger('guests');
            $table->string('contact_name');
            $table->string('contact_phone', 20);
            $table->string('note')->nullable();
            $table->string('status')->default('menunggu'); // menunggu | dikonfirmasi | ditolak | dibatalkan
            $table->string('status_reason')->nullable();
            $table->timestamps();

            $table->index(['reserved_at', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
