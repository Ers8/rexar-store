<?php

namespace App\Services;

use App\Models\GameAccount;
use App\Models\Order;

class OrderExpiryService
{
    /**
     * Tandai pesanan PENDING yang melewati batas waktu pembayaran (dan belum
     * mengirim bukti) sebagai KEDALUWARSA, lalu lepas reservasi stok akun.
     */
    public function expireOverdue(): int
    {
        $now = now();

        $candidates = Order::where('status', 'PENDING')
            ->whereNull('proof_code')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->get();

        $expiredCount = 0;

        foreach ($candidates as $order) {
            // Beri tenggang 2 menit untuk order Midtrans agar webhook
            // pembayaran yang terlambat tidak bertabrakan dengan expiry lokal.
            if (
                $order->payment_gateway === 'midtrans'
                && $order->payment_status === 'PENDING'
                && $order->expires_at !== null
                && $order->expires_at->gt($now->copy()->subMinutes(2))
            ) {
                continue;
            }

            $updates = [
                'status' => 'KEDALUWARSA',
                'updated_at' => $now,
            ];

            if ($order->payment_gateway === 'midtrans' && $order->payment_status !== 'PAID') {
                $updates['payment_status'] = 'EXPIRED';
            }

            $updated = Order::whereKey($order->id)
                ->where('status', 'PENDING')
                ->whereNull('proof_code')
                ->update($updates);

            if ($updated > 0) {
                $this->releaseReservedAccount($order);
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    /**
     * Lepas reservasi akun marketplace milik order (dipakai saat order
     * kedaluwarsa atau ditolak admin). Hanya akun berstatus RESERVED yang
     * dikembalikan ke READY, dan hanya jika tidak ada order aktif lain.
     */
    public function releaseReservedAccount(Order $order): void
    {
        if ($order->service_type !== 'akun') {
            return;
        }

        $account = null;

        if ($order->game_account_id) {
            $account = GameAccount::find($order->game_account_id);
        } elseif (preg_match('/#RX-\d+/', $order->target . ' ' . $order->item, $matches)) {
            $account = GameAccount::where('code', $matches[0])->first();
        }

        if (! $account || $account->status !== 'RESERVED') {
            return;
        }

        $otherActiveExists = Order::where('id', '!=', $order->id)
            ->where('service_type', 'akun')
            ->whereIn('status', ['PENDING', 'DIPROSES', 'SELESAI'])
            ->where(function ($query) use ($account) {
                $query->where('game_account_id', $account->id)
                    ->orWhere('target', 'like', "%{$account->code}%");
            })
            ->exists();

        if (! $otherActiveExists) {
            $account->update(['status' => 'READY']);
        }
    }
}
