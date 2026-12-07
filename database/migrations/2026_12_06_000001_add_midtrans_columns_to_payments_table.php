<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Order ID unik untuk Midtrans, format: WB-{booking_id}-{timestamp}
            $table->string('midtrans_order_id')->nullable()->unique()->after('paid_at');
            // Token Snap yang digenerate Midtrans, disimpan agar tidak perlu request ulang
            $table->string('snap_token', 1000)->nullable()->after('midtrans_order_id');
            // Perluas enum payment_method dengan semua metode Midtrans
            $table->enum('payment_method', [
                'cash',
                'transfer',
                'qris',
                'bank_transfer',
                'credit_card',
                'gopay',
                'shopeepay',
                'dana',
                'ovo',
                'indomaret',
                'alfamart',
                'midtrans',   // fallback jika metode tidak terdeteksi
            ])->default('cash')->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['midtrans_order_id', 'snap_token']);
            $table->enum('payment_method', ['cash', 'transfer', 'qris'])->default('cash')->change();
        });
    }
};
