<?php

namespace App\Console\Commands;

use App\Services\OrderExpiryService;
use Illuminate\Console\Command;

class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Tandai pesanan PENDING yang melewati batas waktu pembayaran sebagai KEDALUWARSA dan lepas reservasi akun';

    public function handle(OrderExpiryService $expiry): int
    {
        $count = $expiry->expireOverdue();
        $this->info("{$count} pesanan kedaluwarsa diproses.");

        return self::SUCCESS;
    }
}
