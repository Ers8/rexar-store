<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\GameAccount;
use App\Models\Order;
use App\Models\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MidtransService
{
    public function __construct(private readonly OrderExpiryService $expiry)
    {
    }

    public function isEnabled(): bool
    {
        return filled($this->serverKey()) && filled($this->clientKey());
    }

    public function serverKey(): string
    {
        return trim((string) config('services.midtrans.server_key'));
    }

    public function clientKey(): string
    {
        return trim((string) config('services.midtrans.client_key'));
    }

    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public function snapScriptUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    public function snapBaseUrl(): string
    {
        $default = $this->isProduction()
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        $configured = config('services.midtrans.snap_base_url');

        return rtrim(filled($configured) ? (string) $configured : $default, '/');
    }

    public function apiBaseUrl(): string
    {
        $default = $this->isProduction()
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        $configured = config('services.midtrans.api_base_url');

        return rtrim(filled($configured) ? (string) $configured : $default, '/');
    }

    /**
     * Petakan metode pembayaran toko ke channel Snap Midtrans yang relevan.
     * Jika tidak dikenali, Snap akan menampilkan semua channel aktif.
     */
    public function enabledPaymentsFor(PaymentMethod $payment): array
    {
        $key = strtolower($payment->slug . ' ' . $payment->name);

        if (str_contains($key, 'qris')) {
            return ['other_qris'];
        }
        if (str_contains($key, 'dana')) {
            return ['dana'];
        }
        if (str_contains($key, 'gopay') && str_contains($key, 'shopeepay')) {
            return ['gopay', 'shopeepay'];
        }
        if (str_contains($key, 'gopay')) {
            return ['gopay'];
        }
        if (str_contains($key, 'shopeepay')) {
            return ['shopeepay'];
        }
        if (str_contains($key, 'bca')) {
            return ['bca_va'];
        }
        if (str_contains($key, 'mandiri')) {
            return ['echannel'];
        }
        if (str_contains($key, 'ovo')) {
            return ['ovo'];
        }

        return [];
    }

    /**
     * Buat transaksi Snap Midtrans dan kembalikan token + URL pembayaran.
     *
     * @throws RuntimeException
     */
    public function createSnapTransaction(
        string $orderCode,
        int $total,
        string $itemName,
        array $customer = [],
        array $enabledPayments = [],
        ?CarbonInterface $startsAt = null
    ): array {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Midtrans belum dikonfigurasi.');
        }

        $customerDetails = array_filter([
            'first_name' => mb_substr(trim((string) ($customer['name'] ?? 'Pelanggan')), 0, 50),
            'email' => filled($customer['email'] ?? null) ? (string) $customer['email'] : null,
            'phone' => filled($customer['phone'] ?? null) ? (string) $customer['phone'] : null,
        ], fn ($value) => filled($value));

        $payload = [
            'transaction_details' => [
                'order_id' => $orderCode,
                'gross_amount' => $total,
            ],
            'item_details' => [[
                'id' => $orderCode,
                'price' => $total,
                'quantity' => 1,
                'name' => mb_substr(trim($itemName), 0, 50),
            ]],
            'customer_details' => $customerDetails,
            'callbacks' => [
                'finish' => route('invoice.show', ['orderCode' => $orderCode]),
            ],
            'expiry' => [
                'start_time' => ($startsAt ?? now())->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => 15,
            ],
        ];

        if ($enabledPayments !== []) {
            $payload['enabled_payments'] = array_values($enabledPayments);
        }

        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post($this->snapBaseUrl() . '/snap/v1/transactions', $payload);

        $token = $response->json('token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            $message = $response->json('error_messages.0')
                ?? $response->json('status_message')
                ?? ('HTTP ' . $response->status());

            throw new RuntimeException('Midtrans Snap error: ' . $message);
        }

        return [
            'token' => $token,
            'redirect_url' => $response->json('redirect_url'),
        ];
    }

    /**
     * Cek status transaksi langsung ke API Midtrans.
     *
     * @throws RuntimeException
     */
    public function fetchTransactionStatus(string $orderCode): array
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Midtrans belum dikonfigurasi.');
        }

        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->timeout(15)
            ->get($this->apiBaseUrl() . '/v2/' . rawurlencode($orderCode) . '/status');

        $data = $response->json();
        if (! $response->successful() || ! is_array($data) || ! isset($data['transaction_status'])) {
            $message = is_array($data)
                ? ($data['status_message'] ?? ('HTTP ' . $response->status()))
                : ('HTTP ' . $response->status());

            throw new RuntimeException('Midtrans status error: ' . $message);
        }

        return $data;
    }

    /**
     * Verifikasi signature notifikasi webhook Midtrans (SHA-512).
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            return false;
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $key) {
            if (! isset($payload[$key])) {
                return false;
            }
        }

        $expected = hash(
            'sha512',
            (string) $payload['order_id']
            . (string) $payload['status_code']
            . (string) $payload['gross_amount']
            . $serverKey
        );

        return hash_equals($expected, (string) $payload['signature_key']);
    }

    /**
     * Terapkan status transaksi Midtrans ke order secara idempoten
     * (dipakai oleh webhook maupun sinkronisasi status manual).
     */
    public function applyTransactionStatus(Order $order, array $payload): Order
    {
        return DB::transaction(function () use ($order, $payload) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            $txStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
            $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? ''));
            $currentPayment = $locked->payment_status;
            $alreadyPaid = $currentPayment === 'PAID';

            // Top Up & Marketplace Akun langsung selesai setelah pembayaran Midtrans lunas.
            // Jasa Joki tetap DIPROSES sampai admin menyelesaikan pengerjaan.
            $autoComplete = in_array($locked->service_type, ['topup', 'akun'], true);
            $paidStatus = $autoComplete ? 'SELESAI' : 'DIPROSES';

            $updates = [
                'payment_gateway' => 'midtrans',
                'payment_payload' => $payload,
            ];

            if (filled($payload['transaction_id'] ?? null)) {
                $updates['payment_reference'] = (string) $payload['transaction_id'];
            }

            $markPaid = function () use (&$updates, $locked, $alreadyPaid, $autoComplete, $paidStatus) {
                $updates['payment_status'] = 'PAID';
                if (! $locked->paid_at) {
                    $updates['paid_at'] = now();
                }
                // Jangan timpa status yang sudah diubah admin (mis. SELESAI/DITOLAK)
                // saat webhook yang sama dikirim ulang.
                if (! $alreadyPaid && in_array($locked->status, ['PENDING', 'KEDALUWARSA', 'DITOLAK'], true)) {
                    $updates['status'] = $paidStatus;
                } elseif ($alreadyPaid && $autoComplete && $locked->status === 'DIPROSES') {
                    // Order lama yang sudah PAID sebelum aturan auto-selesai diterapkan.
                    $updates['status'] = 'SELESAI';
                }
            };

            if ($txStatus === 'capture') {
                if ($fraudStatus === 'challenge') {
                    if (! $alreadyPaid) {
                        $updates['payment_status'] = 'CHALLENGE';
                    }
                } elseif ($fraudStatus === '' || $fraudStatus === 'accept') {
                    $markPaid();
                }
            } elseif ($txStatus === 'settlement') {
                $markPaid();
            } elseif ($txStatus === 'pending') {
                if (! $alreadyPaid) {
                    $updates['payment_status'] = 'PENDING';
                }
            } elseif (in_array($txStatus, ['deny', 'cancel', 'failure'], true)) {
                if (! $alreadyPaid) {
                    $updates['payment_status'] = $txStatus === 'cancel' ? 'CANCELLED' : 'FAILED';
                    if ($locked->status === 'PENDING') {
                        $updates['status'] = 'DITOLAK';
                    }
                }
            } elseif ($txStatus === 'expire') {
                if (! $alreadyPaid) {
                    $updates['payment_status'] = 'EXPIRED';
                    if ($locked->status === 'PENDING') {
                        $updates['status'] = 'KEDALUWARSA';
                    }
                }
            } elseif (in_array($txStatus, ['refund', 'partial_refund'], true)) {
                $updates['payment_status'] = 'REFUNDED';
            } elseif (in_array($txStatus, ['chargeback', 'partial_chargeback'], true)) {
                $updates['payment_status'] = 'CHARGEBACK';
            } elseif ($currentPayment === null) {
                $updates['payment_status'] = 'PENDING';
            }

            $locked->update($updates);
            $fresh = $locked->fresh();

            if (in_array($fresh->status, ['DITOLAK', 'KEDALUWARSA'], true)) {
                $this->expiry->releaseReservedAccount($fresh);
            }

            if ($fresh->status === 'SELESAI' && $fresh->service_type === 'akun') {
                $this->markReferencedAccountSold($fresh);
            } elseif ($fresh->status === 'DIPROSES' && $fresh->service_type === 'akun' && $fresh->game_account_id) {
                // Jika pembayaran masuk setelah order sempat kedaluwarsa,
                // reservasi akun diambil kembali bila stok masih tersedia.
                $account = GameAccount::find($fresh->game_account_id);
                if ($account && $account->status === 'READY') {
                    $account->update(['status' => 'RESERVED']);
                }
            }

            if (! $alreadyPaid && $fresh->payment_status === 'PAID') {
                ActivityLog::record(
                    'Midtrans',
                    'Pembayaran Midtrans Berhasil',
                    "{$fresh->order_code} • {$fresh->payment_method} • Rp " . number_format($fresh->total, 0, ',', '.'),
                    'success'
                );
            }

            Log::info('Midtrans status diterapkan', [
                'order_code' => $fresh->order_code,
                'transaction_status' => $txStatus,
                'payment_status' => $fresh->payment_status,
                'order_status' => $fresh->status,
            ]);

            return $fresh;
        });
    }

    private function markReferencedAccountSold(Order $order): void
    {
        if ($order->game_account_id) {
            GameAccount::whereKey($order->game_account_id)->update(['status' => 'SOLD']);

            return;
        }

        if (preg_match('/#RX-\d+/', $order->target . ' ' . $order->item, $matches)) {
            GameAccount::where('code', $matches[0])->update(['status' => 'SOLD']);
        }
    }
}
