<?php

namespace App\Http\Controllers;

use App\Models\AccountConsignment;
use App\Models\ActivityLog;
use App\Models\Game;
use App\Models\GameAccount;
use App\Models\JokiItem;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\StoreSetting;
use App\Models\TopupItem;
use App\Models\Voucher;
use App\Services\GameNicknameService;
use App\Services\MidtransService;
use App\Services\OrderExpiryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly OrderExpiryService $expiry,
        private readonly MidtransService $midtrans,
    ) {
    }

    public function index(Request $request): View
    {
        return view('storefront', [
            'initialData' => $this->buildBootstrapPayload($request),
            'initialInvoiceCode' => $request->query('invoice'),
        ]);
    }

    public function invoice(Request $request, string $orderCode): View
    {
        return view('storefront', [
            'initialData' => $this->buildBootstrapPayload($request, includeDefaultInvoice: false),
            'initialInvoiceCode' => strtoupper(trim($orderCode)),
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        return response()->json($this->buildBootstrapPayload($request));
    }

    public function verifyGameId(Request $request, GameNicknameService $nicknameService): JsonResponse
    {
        $data = $request->validate([
            'game_id' => ['required', 'string'],
            'user_id' => ['required', 'string', 'min:2', 'max:60'],
            'zone_id' => ['nullable', 'string', 'max:30'],
        ]);

        $game = Game::where('slug', $data['game_id'])->firstOrFail();
        $uid = trim($data['user_id']);
        $zid = trim((string) ($data['zone_id'] ?? ''));

        if ($game->has_zone && $zid === '') {
            return response()->json([
                'valid' => false,
                'message' => "{$game->zone_label} wajib diisi untuk {$game->name}.",
            ], 422);
        }

        $result = $nicknameService->check($game, $uid, $zid);

        if (! $result['ok']) {
            return response()->json([
                'valid' => false,
                'supported' => $result['supported'],
                'message' => $result['message'],
            ], $result['status'] ?? 422);
        }

        return response()->json([
            'valid' => true,
            'nickname' => $result['nickname'],
            'game' => $result['game'] ?? $game->name,
            'server' => $result['server'] ?? null,
            'country' => $result['country'] ?? null,
            'publisher' => $game->publisher,
        ]);
    }

    public function checkVoucher(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'subtotal' => ['required', 'integer', 'min:0'],
        ]);

        $code = strtoupper(trim($data['code']));
        $voucher = Voucher::where('code', $code)->first();

        if (! $voucher || ! $voucher->active) {
            return response()->json([
                'valid' => false,
                'message' => 'Kode voucher tidak ditemukan atau sedang tidak aktif.',
            ], 422);
        }

        if ((int) $data['subtotal'] < $voucher->min_amount) {
            return response()->json([
                'valid' => false,
                'message' => 'Minimal transaksi untuk voucher ini adalah Rp ' . number_format($voucher->min_amount, 0, ',', '.'),
            ], 422);
        }

        $discount = $voucher->calculateDiscount((int) $data['subtotal']);

        return response()->json([
            'valid' => true,
            'code' => $voucher->code,
            'discount' => $discount,
            'message' => "Voucher {$voucher->code} berhasil digunakan! Potongan Rp " . number_format($discount, 0, ',', '.'),
        ]);
    }

    public function createTopupOrder(Request $request, GameNicknameService $nicknameService): JsonResponse
    {
        if ($resp = $this->guardMaintenance()) {
            return $resp;
        }

        $data = $request->validate([
            'game_slug' => ['required', 'string'],
            'item_id' => ['required', 'integer'],
            'user_id' => ['required', 'string', 'min:2', 'max:60'],
            'zone_id' => ['nullable', 'string', 'max:30'],
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'payment_id' => ['required', 'integer'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
        ]);

        $game = Game::where('slug', $data['game_slug'])->firstOrFail();
        $item = TopupItem::where('game_id', $game->id)->findOrFail($data['item_id']);
        $payment = PaymentMethod::where('active', true)->findOrFail($data['payment_id']);

        $uid = trim($data['user_id']);
        $zid = trim((string) ($data['zone_id'] ?? ''));
        if ($game->has_zone && $zid === '') {
            return response()->json(['message' => "{$game->zone_label} wajib diisi!"], 422);
        }

        // Nickname tidak lagi dipercaya dari client: untuk game yang didukung
        // API, backend memverifikasi ulang ID akun sebelum pesanan dibuat.
        $nick = 'Belum diverifikasi';
        if ($nicknameService->isSupported($game->slug)) {
            $verification = $nicknameService->check($game, $uid, $zid);
            if (! $verification['ok']) {
                return response()->json([
                    'valid' => false,
                    'supported' => $verification['supported'],
                    'message' => $verification['message'],
                ], $verification['status'] ?? 422);
            }
            $nick = $verification['nickname'];
        }

        $subtotal = (int) $item->price;
        $fee = (int) $payment->fee;
        $discount = 0;
        $appliedVoucher = null;

        if (! empty($data['voucher_code'])) {
            $vCode = strtoupper(trim($data['voucher_code']));
            $voucher = Voucher::where('code', $vCode)->where('active', true)->first();
            if ($voucher && $subtotal >= $voucher->min_amount) {
                $discount = $voucher->calculateDiscount($subtotal);
                $appliedVoucher = $voucher;
            }
        }

        $total = max(0, $subtotal + $fee - $discount);
        $target = $zid !== '' ? "{$uid} ({$zid}) {$nick}" : "{$uid} ({$nick})";
        $phone = $this->normalizePhone($data['phone']);
        $orderCode = $this->generateOrderCode('TRX-' . now()->format('Ymd'));

        $order = DB::transaction(function () use ($request, $orderCode, $game, $item, $target, $subtotal, $fee, $discount, $total, $appliedVoucher, $payment, $phone) {
            if ($appliedVoucher) {
                $appliedVoucher->increment('used');
            }

            return Order::create([
                'order_code' => $orderCode,
                'user_id' => $request->user()?->id,
                'service_type' => 'topup',
                'customer' => $request->user()?->name ?? 'Pelanggan Storefront',
                'phone' => $phone,
                'item' => "{$game->code}: {$item->name}",
                'target' => $target,
                'subtotal' => $subtotal,
                'fee' => $fee,
                'discount' => $discount,
                'total' => $total,
                'voucher_code' => $appliedVoucher?->code,
                'payment_method' => $payment->name,
                'status' => 'PENDING',
                'expires_at' => now()->addMinutes(15),
            ]);
        });

        $this->rememberOrderCode($request, $order->order_code);
        ActivityLog::record($order->customer, 'Pesanan Top Up Baru', "{$order->order_code} • {$order->item}", 'info');

        if ($error = $this->initiateMidtransPayment($order, $payment, [
            'name' => $order->customer,
            'email' => $request->user()?->email,
            'phone' => $order->phone,
        ], $appliedVoucher)) {
            return $error;
        }
        $order->refresh();

        return response()->json([
            'message' => $order->payment_gateway === 'midtrans'
                ? "Pesanan {$order->order_code} berhasil dibuat! Lanjutkan pembayaran via Midtrans."
                : "Pesanan {$order->order_code} berhasil dibuat!",
            'order' => $this->serializeOrder($order, true),
        ], 201);
    }

    public function createJokiOrder(Request $request): JsonResponse
    {
        if ($resp = $this->guardMaintenance()) {
            return $resp;
        }

        $data = $request->validate([
            'joki_item_id' => ['required', 'integer'],
            'qty' => ['required', 'integer', 'min:1', 'max:50'],
            'login_via' => ['required', 'string', 'max:30'],
            'game_account_id' => ['required', 'string', 'max:80'],
            'account_email' => ['required', 'string', 'max:120'],
            'account_password' => ['required', 'string', 'max:120'],
            'heroes' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:250'],
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'payment_id' => ['required', 'integer'],
        ]);

        $jokiItem = JokiItem::findOrFail($data['joki_item_id']);
        $payment = PaymentMethod::where('active', true)->findOrFail($data['payment_id']);

        $qty = $jokiItem->type === 'eceran' ? (int) $data['qty'] : 1;
        $subtotal = (int) $jokiItem->price * $qty;
        $fee = (int) $payment->fee;
        $total = $subtotal + $fee;
        $phone = $this->normalizePhone($data['phone']);
        $heroes = trim((string) ($data['heroes'] ?? '')) ?: 'Bebas (Meta)';
        $itemText = $jokiItem->type === 'eceran' ? "{$jokiItem->name} x{$qty}★" : $jokiItem->name;
        $orderCode = $this->generateOrderCode('TRX-JOKI');

        $customerName = $request->user()?->name ?? "Order Joki ({$phone})";
        $target = "{$data['login_via']}: {$data['account_email']} | ID: {$data['game_account_id']} | Req: {$heroes}";

        $order = Order::create([
            'order_code' => $orderCode,
            'user_id' => $request->user()?->id,
            'service_type' => 'joki',
            'customer' => $customerName,
            'phone' => $phone,
            'item' => $itemText,
            'target' => $target,
            'subtotal' => $subtotal,
            'fee' => $fee,
            'discount' => 0,
            'total' => $total,
            'payment_method' => $payment->name,
            'status' => 'PENDING',
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            'account_password' => $data['account_password'],
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->rememberOrderCode($request, $order->order_code);
        ActivityLog::record($customerName, 'Pesanan Jasa Joki Baru', "{$order->order_code} • {$order->item}", 'info');

        if ($error = $this->initiateMidtransPayment($order, $payment, [
            'name' => $order->customer,
            'email' => $request->user()?->email,
            'phone' => $order->phone,
        ])) {
            return $error;
        }
        $order->refresh();

        return response()->json([
            'message' => $order->payment_gateway === 'midtrans'
                ? "Pesanan Joki {$order->order_code} berhasil dibuat! Lanjutkan pembayaran via Midtrans."
                : "Pesanan Joki {$order->order_code} berhasil dibuat!",
            'order' => $this->serializeOrder($order, true),
        ], 201);
    }

    public function createAccountOrder(Request $request): JsonResponse
    {
        if ($resp = $this->guardMaintenance()) {
            return $resp;
        }

        $data = $request->validate([
            'account_id' => ['required', 'integer'],
            'buyer_name' => ['required', 'string', 'max:100'],
            'buyer_phone' => ['required', 'string', 'min:8', 'max:20'],
            'buyer_email' => ['required', 'email', 'max:120'],
            'payment_id' => ['required', 'integer'],
        ]);

        $payment = PaymentMethod::where('active', true)->find($data['payment_id']);
        if (! $payment) {
            return response()->json([
                'message' => 'Metode pembayaran tidak tersedia atau sedang nonaktif.',
            ], 422);
        }

        // Lepaskan dulu reservasi akun dari order yang sudah kedaluwarsa.
        $this->expiry->expireOverdue();

        $order = DB::transaction(function () use ($request, $data, $payment) {
            $account = GameAccount::whereKey($data['account_id'])->lockForUpdate()->firstOrFail();

            if ($account->status !== 'READY') {
                return null;
            }

            $orderCode = $this->generateOrderCode('TRX-ACC');
            $subtotal = (int) $account->price;
            $fee = (int) $payment->fee;
            $total = $subtotal + $fee;

            $order = Order::create([
                'order_code' => $orderCode,
                'user_id' => $request->user()?->id,
                'game_account_id' => $account->id,
                'service_type' => 'akun',
                'customer' => trim($data['buyer_name']),
                'phone' => $this->normalizePhone($data['buyer_phone']),
                'item' => "{$account->title} ({$account->code})",
                'target' => "Akun {$account->code} ({$account->game_code}) • Email: {$data['buyer_email']}",
                'subtotal' => $subtotal,
                'fee' => $fee,
                'discount' => 0,
                'total' => $total,
                'payment_method' => $payment->name,
                'status' => 'PENDING',
                'expires_at' => now()->addMinutes(15),
            ]);

            // Reservasi stok: akun tidak bisa di-checkout pembeli lain
            // selama order ini masih aktif (PENDING/DIPROSES).
            $account->update(['status' => 'RESERVED']);

            return $order;
        });

        if (! $order) {
            return response()->json([
                'message' => 'Maaf, akun ini sudah terjual, sedang dipesan, atau tidak tersedia.',
            ], 422);
        }

        $this->rememberOrderCode($request, $order->order_code);
        ActivityLog::record($order->customer, 'Checkout Akun Marketplace', "{$order->order_code} • {$order->item}", 'info');

        if ($error = $this->initiateMidtransPayment($order, $payment, [
            'name' => $order->customer,
            'email' => $data['buyer_email'],
            'phone' => $order->phone,
        ])) {
            return $error;
        }
        $order->refresh();

        return response()->json([
            'message' => $order->payment_gateway === 'midtrans'
                ? "Pesanan akun berhasil dibuat! Kode: {$order->order_code}. Lanjutkan pembayaran via Midtrans."
                : "Pesanan akun berhasil dibuat! Kode: {$order->order_code}",
            'order' => $this->serializeOrder($order, true),
        ], 201);
    }

    public function findOrder(Request $request, string $orderCode): JsonResponse
    {
        $this->expiry->expireOverdue();

        $code = strtoupper(trim($orderCode));
        $order = Order::whereRaw('UPPER(order_code) = ?', [$code])->first();

        if (! $order) {
            return response()->json([
                'message' => "Transaksi dengan kode {$code} tidak ditemukan.",
            ], 404);
        }

        return response()->json([
            'order' => $this->serializeOrder($order, $this->canViewFullOrder($request, $order)),
        ]);
    }

    public function submitProof(Request $request, string $orderCode): JsonResponse
    {
        $data = $request->validate([
            'proof_code' => ['required', 'string', 'min:4', 'max:80'],
        ]);

        $this->expiry->expireOverdue();

        $code = strtoupper(trim($orderCode));
        $proof = strtoupper(trim($data['proof_code']));

        $order = Order::whereRaw('UPPER(order_code) = ?', [$code])->firstOrFail();

        if ($order->status === 'KEDALUWARSA') {
            return response()->json([
                'message' => 'Pesanan sudah kedaluwarsa karena melewati batas waktu pembayaran. Silakan buat pesanan baru.',
            ], 422);
        }

        if (in_array($order->status, ['SELESAI', 'DITOLAK'], true)) {
            return response()->json([
                'message' => "Pesanan berstatus {$order->status} tidak dapat mengirim ulang bukti pembayaran.",
            ], 422);
        }

        if ($order->payment_gateway === 'midtrans') {
            return response()->json([
                'message' => 'Pesanan ini menggunakan pembayaran otomatis Midtrans. Selesaikan pembayaran di halaman Midtrans atau klik Cek Status Pembayaran.',
            ], 422);
        }

        $duplicate = Order::where('id', '!=', $order->id)
            ->whereRaw('UPPER(proof_code) = ?', [$proof])
            ->where('status', '!=', 'DITOLAK')
            ->exists();

        if ($duplicate) {
            return response()->json([
                'message' => 'Nomor referensi bukti transfer ini sudah digunakan pada transaksi lain.',
            ], 422);
        }

        $order->update(['proof_code' => $proof]);
        $this->rememberOrderCode($request, $order->order_code);
        ActivityLog::record($order->customer, 'Kirim Bukti Pembayaran', "{$order->order_code} • Ref: {$proof}", 'info');

        return response()->json([
            'message' => 'Bukti transfer terkirim! Admin sedang memverifikasi pesanan Anda.',
            'order' => $this->serializeOrder($order, true),
        ]);
    }

    /**
     * Webhook HTTP Notification Midtrans (server-to-server, tanpa CSRF).
     */
    public function midtransNotification(Request $request): JsonResponse
    {
        if (! $this->midtrans->isEnabled()) {
            return response()->json(['message' => 'Midtrans belum dikonfigurasi.'], 503);
        }

        $payload = $request->json()->all();
        if (! $this->midtrans->verifySignature($payload)) {
            Log::warning('Midtrans webhook ditolak: signature tidak valid', [
                'order_id' => $payload['order_id'] ?? null,
            ]);

            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $orderCode = (string) ($payload['order_id'] ?? '');
        $order = Order::where('order_code', $orderCode)->first();
        if (! $order) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        if (isset($payload['gross_amount'])) {
            $gross = (int) round((float) $payload['gross_amount']);
            if ($gross !== (int) $order->total) {
                Log::warning('Midtrans webhook ditolak: nominal tidak sesuai', [
                    'order_code' => $order->order_code,
                    'expected' => $order->total,
                    'received' => $payload['gross_amount'],
                ]);

                return response()->json(['message' => 'Nominal transaksi tidak sesuai.'], 422);
            }
        }

        $order = $this->midtrans->applyTransactionStatus($order, $payload);

        return response()->json([
            'message' => 'OK',
            'paymentStatus' => $order->payment_status,
            'orderStatus' => $order->status,
        ]);
    }

    /**
     * Sinkronisasi status pembayaran Midtrans secara manual dari halaman invoice.
     */
    public function syncMidtransStatus(Request $request, string $orderCode): JsonResponse
    {
        $this->expiry->expireOverdue();

        $code = strtoupper(trim($orderCode));
        $order = Order::whereRaw('UPPER(order_code) = ?', [$code])->first();
        if (! $order) {
            return response()->json([
                'message' => "Transaksi dengan kode {$code} tidak ditemukan.",
            ], 404);
        }

        if ($order->payment_gateway !== 'midtrans') {
            return response()->json([
                'order' => $this->serializeOrder($order, $this->canViewFullOrder($request, $order)),
            ]);
        }

        if (! $this->midtrans->isEnabled()) {
            return response()->json(['message' => 'Midtrans belum dikonfigurasi.'], 503);
        }

        try {
            $payload = $this->midtrans->fetchTransactionStatus($order->order_code);
            $order = $this->midtrans->applyTransactionStatus($order, $payload);
        } catch (RuntimeException $e) {
            Log::warning('Gagal sinkronisasi status Midtrans', [
                'order_code' => $order->order_code,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Gagal mengecek status pembayaran ke Midtrans. Silakan coba lagi sebentar.',
            ], 502);
        }

        return response()->json([
            'message' => 'Status pembayaran berhasil diperbarui.',
            'order' => $this->serializeOrder($order, $this->canViewFullOrder($request, $order)),
        ]);
    }

    public function myOrders(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
        }

        $this->expiry->expireOverdue();

        $orders = Order::where('user_id', $user->id)
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (Order $o) => $this->serializeOrder($o, true));

        return response()->json(['orders' => $orders]);
    }

    public function submitConsignment(Request $request): JsonResponse
    {
        if ($resp = $this->guardMaintenance()) {
            return $resp;
        }

        $data = $request->validate([
            'game' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'min:5', 'max:160'],
            'price' => ['required', 'integer', 'min:10000'],
            'phone' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        $consignment = AccountConsignment::create([
            'user_id' => $request->user()?->id,
            'game' => trim($data['game']),
            'title' => trim($data['title']),
            'price' => (int) $data['price'],
            'phone' => $this->normalizePhone($data['phone']),
            'status' => 'PENDING',
        ]);

        ActivityLog::record(
            $request->user()?->name ?? $consignment->phone,
            'Titip Jual Akun',
            "{$consignment->game} • {$consignment->title} (Rp " . number_format($consignment->price, 0, ',', '.') . ')',
            'info'
        );

        return response()->json([
            'message' => 'Data akun terkirim! Admin akan menghubungi nomor WA Anda.',
            'consignment' => $consignment,
        ], 201);
    }

    private function buildBootstrapPayload(Request $request, bool $includeDefaultInvoice = true): array
    {
        $this->expiry->expireOverdue();

        $settings = StoreSetting::current();
        $games = Game::with('items')->orderBy('sort_order')->orderBy('id')->get();
        $jokiItems = JokiItem::orderBy('id')->get();
        $accounts = GameAccount::orderByDesc('id')->get();
        $payments = PaymentMethod::where('active', true)->orderBy('id')->get();

        $user = $request->user();

        $defaultInvoice = null;
        if ($includeDefaultInvoice) {
            $latestOrder = $this->resolveDefaultInvoiceOrder($request);
            if ($latestOrder) {
                $defaultInvoice = $this->serializeOrder($latestOrder, true);
            }
        }

        return [
            'gamesCatalog' => $games->map(fn (Game $g) => [
                'id' => $g->slug,
                'dbId' => $g->id,
                'code' => $g->code,
                'name' => $g->name,
                'publisher' => $g->publisher,
                'category' => $g->category,
                'icon' => $g->icon,
                'badge' => $g->badge,
                'image' => $g->image ? asset($g->image) : null,
                'hasZone' => $g->has_zone,
                'uidLabel' => $g->uid_label,
                'zoneLabel' => $g->zone_label,
                'uidPlaceholder' => $g->uid_placeholder,
                'zonePlaceholder' => $g->zone_placeholder,
                'desc' => $g->description,
                'guide' => $g->guide,
                'items' => $g->items->map(fn (TopupItem $i) => [
                    'id' => $i->id,
                    'name' => $i->name,
                    'price' => $i->price,
                    'type' => $i->type,
                    'badge' => $i->badge,
                ])->values(),
            ])->values(),
            'jokiItems' => $jokiItems->map(fn (JokiItem $j) => [
                'id' => $j->id,
                'name' => $j->name,
                'price' => $j->price,
                'type' => $j->type,
                'badge' => $j->badge,
            ])->values(),
            'accounts' => $accounts->map(fn (GameAccount $a) => [
                'dbId' => $a->id,
                'id' => $a->code,
                'game' => $a->game,
                'gameCode' => $a->game_code,
                'title' => $a->title,
                'hero' => $a->hero,
                'skin' => $a->skin,
                'wr' => $a->wr,
                'tier' => $a->tier,
                'tierFull' => $a->tier_full,
                'bind' => $a->bind,
                'images' => $a->screenshots(),
                'price' => $a->price,
                'status' => $a->status,
            ])->values(),
            'paymentChannels' => $payments->map(fn (PaymentMethod $p) => [
                'id' => $p->id,
                'slug' => $p->slug,
                'name' => $p->name,
                'type' => $p->type,
                'sub' => $p->sub ?: ($p->account ?: 'Pembayaran Otomatis'),
                'icon' => $p->icon ?: 'fa-wallet',
                'fee' => $p->fee,
                'account' => $p->account,
            ])->values(),
            'settings' => [
                'name' => $settings->name,
                'tagline' => $settings->tagline,
                'whatsapp' => $settings->whatsapp,
                'email' => $settings->email,
                'address' => $settings->address,
                'hours' => $settings->hours,
                'instagram' => $settings->instagram,
                'tiktok' => $settings->tiktok,
                'announcement' => $settings->announcement,
                'maintenance' => $settings->maintenance,
            ],
            'midtrans' => [
                'enabled' => $this->midtrans->isEnabled(),
                'clientKey' => $this->midtrans->clientKey(),
                'snapUrl' => $this->midtrans->snapScriptUrl(),
            ],
            'currentUser' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'phone' => $user->phone,
                'email' => $user->email,
                'role' => $user->role,
                'provider' => $user->provider,
            ] : null,
            'defaultInvoice' => $defaultInvoice,
        ];
    }

    private function serializeOrder(Order $order, bool $full = false): array
    {
        $payChannel = PaymentMethod::where('name', $order->payment_method)->first();
        $remaining = $order->expires_at
            ? max(0, (int) now()->diffInSeconds($order->expires_at, false))
            : 900;

        $serviceLabelMap = [
            'topup' => 'Top Up Game',
            'joki' => 'Jasa Joki Rank MLBB',
            'akun' => 'Jual Beli Akun Bergaransi',
        ];

        $payload = [
            'orderId' => $order->order_code,
            'serviceType' => $order->service_type,
            'serviceLabel' => $serviceLabelMap[$order->service_type] ?? 'Layanan REXAR STORE',
            'item' => $order->item,
            'target' => $full ? $order->target : $this->maskSensitiveTarget($order->target),
            'subtotal' => $order->subtotal,
            'fee' => $order->fee,
            'discount' => $order->discount,
            'total' => $order->total,
            'voucherCode' => $order->voucher_code,
            'payment' => $order->payment_method,
            'paymentAccount' => $payChannel?->account,
            'paymentGateway' => $order->payment_gateway,
            'paymentStatus' => $order->payment_status,
            'paidAt' => $order->paid_at?->toIso8601String(),
            'proofCode' => $order->proof_code,
            'status' => $order->status,
            'remainingSeconds' => $remaining,
            'createdAt' => $order->created_at?->toIso8601String(),
        ];

        if ($full) {
            $payload['customer'] = $order->customer;
            $payload['phone'] = $order->phone;
            $payload['snapToken'] = $order->snap_token;
            $payload['paymentUrl'] = $order->payment_url;
            $payload['paymentReference'] = $order->payment_reference;
        }

        return $payload;
    }

    /**
     * Buat transaksi Snap Midtrans untuk order baru (jika key sudah diisi).
     * Saat key belum diisi, order tetap memakai alur verifikasi manual.
     */
    private function initiateMidtransPayment(Order $order, PaymentMethod $payment, array $customer, ?Voucher $voucher = null): ?JsonResponse
    {
        if (! $this->midtrans->isEnabled()) {
            return null;
        }

        try {
            $transaction = $this->midtrans->createSnapTransaction(
                $order->order_code,
                (int) $order->total,
                (string) $order->item,
                $customer,
                $this->midtrans->enabledPaymentsFor($payment),
                $order->created_at
            );
        } catch (RuntimeException $e) {
            Log::error('Gagal membuat transaksi Midtrans', [
                'order_code' => $order->order_code,
                'error' => $e->getMessage(),
            ]);

            $order->update([
                'payment_gateway' => 'midtrans',
                'payment_status' => 'FAILED',
                'status' => 'DITOLAK',
                'notes' => trim((string) (($order->notes ? $order->notes . ' | ' : '') . 'Gagal membuat transaksi Midtrans')),
            ]);

            if ($voucher) {
                $voucher->decrement('used');
            }
            if ($order->service_type === 'akun') {
                $this->expiry->releaseReservedAccount($order);
            }

            return response()->json([
                'message' => 'Gagal membuat transaksi pembayaran Midtrans. Silakan coba lagi beberapa saat lagi.',
            ], 502);
        }

        $order->update([
            'payment_gateway' => 'midtrans',
            'payment_status' => 'PENDING',
            'snap_token' => $transaction['token'],
            'payment_url' => $transaction['redirect_url'] ?? null,
        ]);

        return null;
    }

    private function maskSensitiveTarget(string $target): string
    {
        return preg_replace_callback(
            '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i',
            function (array $matches): string {
                [$local, $domain] = explode('@', $matches[0], 2);
                $visible = mb_substr($local, 0, 1);

                return $visible . str_repeat('*', max(3, mb_strlen($local) - 1)) . '@' . $domain;
            },
            $target
        ) ?? $target;
    }

    private function canViewFullOrder(Request $request, Order $order): bool
    {
        $user = $request->user();
        if ($user && $order->user_id !== null && (int) $order->user_id === (int) $user->id) {
            return true;
        }

        return $this->isRecentOrder($request, $order->order_code);
    }

    private function rememberOrderCode(Request $request, string $code): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $codes = $request->session()->get('recent_order_codes', []);
        if (! is_array($codes)) {
            $codes = [];
        }

        $code = strtoupper($code);
        $codes = array_values(array_filter($codes, fn ($existing) => strtoupper((string) $existing) !== $code));
        $codes[] = $code;

        $request->session()->put('recent_order_codes', array_slice($codes, -10));
    }

    private function isRecentOrder(Request $request, string $code): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        $codes = $request->session()->get('recent_order_codes', []);

        return is_array($codes) && in_array(strtoupper($code), array_map(fn ($c) => strtoupper((string) $c), $codes), true);
    }

    private function resolveDefaultInvoiceOrder(Request $request): ?Order
    {
        if ($request->hasSession()) {
            $codes = array_reverse($request->session()->get('recent_order_codes', []));
            foreach ($codes as $code) {
                $order = Order::whereRaw('UPPER(order_code) = ?', [strtoupper((string) $code)])->first();
                if ($order) {
                    return $order;
                }
            }
        }

        $user = $request->user();
        if ($user) {
            return Order::where('user_id', $user->id)->latest('id')->first();
        }

        return null;
    }

    private function guardMaintenance(): ?JsonResponse
    {
        if (StoreSetting::current()->maintenance) {
            return response()->json([
                'message' => 'Toko sedang dalam mode maintenance sementara. Silakan coba lagi nanti.',
            ], 503);
        }

        return null;
    }

    private function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?: '';
        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }
        if ($digits !== '' && ! str_starts_with($digits, '0')) {
            return '0' . $digits;
        }

        return $digits ?: trim($raw);
    }

    private function generateOrderCode(string $prefix): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = $prefix . '-' . $suffix;
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }
}
