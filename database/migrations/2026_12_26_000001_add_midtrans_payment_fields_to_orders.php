<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_gateway', 30)->nullable()->after('payment_method');
            $table->string('payment_status', 30)->nullable()->after('payment_gateway');
            $table->string('payment_reference')->nullable()->after('payment_status');
            $table->text('snap_token')->nullable()->after('payment_reference');
            $table->text('payment_url')->nullable()->after('snap_token');
            $table->timestamp('paid_at')->nullable()->after('payment_url');
            $table->json('payment_payload')->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'payment_gateway',
                'payment_status',
                'payment_reference',
                'snap_token',
                'payment_url',
                'paid_at',
                'payment_payload',
            ]);
        });
    }
};
