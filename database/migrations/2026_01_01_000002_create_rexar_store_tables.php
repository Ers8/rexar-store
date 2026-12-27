<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('publisher')->default('-');
            $table->string('category')->default('moba');
            $table->string('icon')->default('fa-gamepad');
            $table->string('badge')->nullable();
            $table->string('image')->nullable();
            $table->boolean('has_zone')->default(false);
            $table->string('uid_label')->default('User ID');
            $table->string('zone_label')->nullable();
            $table->string('uid_placeholder')->default('12345678');
            $table->string('zone_placeholder')->nullable();
            $table->text('description')->nullable();
            $table->text('guide')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('topup_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedBigInteger('price');
            $table->string('type')->default('all');
            $table->string('badge')->nullable();
            $table->timestamps();
        });

        Schema::create('joki_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('price');
            $table->string('type')->default('eceran');
            $table->string('badge')->nullable();
            $table->timestamps();
        });

        Schema::create('game_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('game');
            $table->string('game_code');
            $table->string('title');
            $table->unsignedInteger('hero')->default(0);
            $table->unsignedInteger('skin')->default(0);
            $table->string('wr')->default('60%');
            $table->string('tier');
            $table->string('tier_full');
            $table->string('bind');
            $table->unsignedBigInteger('price');
            $table->string('status')->default('READY');
            $table->timestamps();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('type')->default('ewallet');
            $table->string('sub')->nullable();
            $table->string('icon')->default('fa-wallet');
            $table->unsignedInteger('fee')->default(0);
            $table->string('account')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type')->default('nominal');
            $table->unsignedInteger('value');
            $table->unsignedInteger('min_amount')->default(0);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('used')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('service_type')->default('topup');
            $table->string('customer');
            $table->string('phone');
            $table->string('item');
            $table->text('target');
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedInteger('fee')->default(0);
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedBigInteger('total');
            $table->string('voucher_code')->nullable();
            $table->string('payment_method');
            $table->string('proof_code')->nullable();
            $table->string('status')->default('PENDING');
            $table->text('notes')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('account_consignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('game');
            $table->string('title');
            $table->unsignedBigInteger('price');
            $table->string('phone');
            $table->string('status')->default('PENDING');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('REXAR STORE');
            $table->string('tagline')->default('Digital Gaming Store');
            $table->string('whatsapp')->default('6281234567890');
            $table->string('email')->default('cs@rexarstore.id');
            $table->string('address')->default('Majalengka, Jawa Barat');
            $table->string('hours')->default('08.00 – 23.00 WIB');
            $table->string('instagram')->nullable();
            $table->string('tiktok')->nullable();
            $table->text('announcement')->nullable();
            $table->boolean('maintenance')->default(false);
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('actor');
            $table->string('action');
            $table->text('detail')->nullable();
            $table->string('type')->default('info');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('store_settings');
        Schema::dropIfExists('account_consignments');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('game_accounts');
        Schema::dropIfExists('joki_items');
        Schema::dropIfExists('topup_items');
        Schema::dropIfExists('games');
    }
};
