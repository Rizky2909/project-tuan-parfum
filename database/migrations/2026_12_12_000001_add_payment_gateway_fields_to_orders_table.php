<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_channel')->nullable()->after('metode_pembayaran');
            $table->string('payment_provider')->nullable()->after('payment_channel');
            $table->string('payment_status')->nullable()->after('payment_provider');
            $table->string('payment_reference')->nullable()->after('payment_status');
            $table->string('payment_snap_token')->nullable()->after('payment_reference');
            $table->timestamp('payment_expires_at')->nullable()->after('payment_snap_token');
            $table->json('payment_payload')->nullable()->after('payment_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'payment_channel',
                'payment_provider',
                'payment_status',
                'payment_reference',
                'payment_snap_token',
                'payment_expires_at',
                'payment_payload',
            ]);
        });
    }
};
