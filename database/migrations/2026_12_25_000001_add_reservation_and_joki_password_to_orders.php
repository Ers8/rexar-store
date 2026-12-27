<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('game_account_id')
                ->nullable()
                ->after('user_id')
                ->constrained('game_accounts')
                ->nullOnDelete();
            $table->text('account_password')->nullable()->after('notes');
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status', 'expires_at']);
            $table->dropConstrainedForeignId('game_account_id');
            $table->dropColumn('account_password');
        });
    }
};
