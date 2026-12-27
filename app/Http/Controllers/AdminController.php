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
use App\Models\User;
use App\Models\Voucher;
use App\Services\OrderExpiryService;
use App\Services\OwnerReportExcel;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    private const REPORT_PROFIT_MARGIN = 0.18;

    private const REPORT_PERIODS = ['7', '30', '90', 'all'];

    public function __construct(
        private readonly OrderExpiryService $expiry,
        private readonly OwnerReportExcel $reportExcel,
    ) {
    }

    public function index(Request $request): View
    {
        return view('admin.index', [
            'initialAdminData' => $this->buildAdminPayload($request),
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        return response()->json($this->buildAdminPayload($request));
    }

    // ================= ORDERS =================

    public function approveOrder(Request $request, string $orderCode): JsonResponse
    {
        $this->expiry->expireOverdue();

        $order = Order::where('order_code', $orderCode)->firstOrFail();

        if ($order->payment_gateway === 'midtrans' && $order->payment_status !== 'PAID') {
            return response()->json([
                'message' => "Pembayaran Midtrans untuk {$order->order_code} belum lunas. Selesaikan pembayaran terlebih dahulu.",
            ], 422);
        }

        if ($order->status === 'KEDALUWARSA') {
            return response()->json([
                'message' => "Transaksi {$order->order_code} sudah kedaluwarsa dan tidak dapat disetujui.",
            ], 422);
        }

        DB::transaction(function () use ($order) {
            $order->update([
                'status' => 'SELESAI',
                'payment_status' => 'PAID',
                'paid_at' => $order->paid_at ?? now(),
            ]);
            $this->markReferencedAccountSold($order);
        });

        ActivityLog::record(
            $request->user()->name,
            'Setujui Pembayaran',
            "{$order->order_code} • Rp " . number_format($order->total, 0, ',', '.'),
            'success'
        );

        return response()->json([
            'message' => "Transaksi {$order->order_code} DISETUJUI!",
            'order' => $this->serializeOrder($order->fresh()),
        ]);
    }

    public function rejectOrder(Request $request, string $orderCode): JsonResponse
    {
        $order = Order::where('order_code', $orderCode)->firstOrFail();

        DB::transaction(function () use ($order) {
            $updates = ['status' => 'DITOLAK'];
            if ($order->payment_status !== null && ! in_array($order->payment_status, ['PAID', 'REFUNDED', 'CHARGEBACK'], true)) {
                $updates['payment_status'] = 'FAILED';
            }
            $order->update($updates);
            $this->expiry->releaseReservedAccount($order);
        });

        ActivityLog::record(
            $request->user()->name,
            'Tolak Pembayaran',
            "{$order->order_code} • Rp " . number_format($order->total, 0, ',', '.'),
            'error'
        );

        return response()->json([
            'message' => "Transaksi {$order->order_code} DITOLAK!",
            'order' => $this->serializeOrder($order->fresh()),
        ]);
    }

    public function updateOrderStatus(Request $request, string $orderCode): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:PENDING,DIPROSES,SELESAI,DITOLAK'],
        ]);

        $this->expiry->expireOverdue();
        $order = Order::where('order_code', $orderCode)->firstOrFail();

        if ($data['status'] === 'SELESAI' && $order->payment_gateway === 'midtrans' && $order->payment_status !== 'PAID') {
            return response()->json([
                'message' => "Pembayaran Midtrans untuk {$order->order_code} belum lunas. Status belum bisa diubah ke SELESAI.",
            ], 422);
        }

        $previousStatus = $order->status;

        DB::transaction(function () use ($order, $data, $previousStatus) {
            $updates = ['status' => $data['status']];
            if ($data['status'] === 'SELESAI') {
                $updates['payment_status'] = 'PAID';
                $updates['paid_at'] = $order->paid_at ?? now();
            } elseif ($data['status'] === 'DITOLAK'
                && $order->payment_status !== null
                && ! in_array($order->payment_status, ['PAID', 'REFUNDED', 'CHARGEBACK'], true)) {
                $updates['payment_status'] = 'FAILED';
            }
            $order->update($updates);
            if ($data['status'] === 'SELESAI') {
                $this->markReferencedAccountSold($order);
            } elseif ($data['status'] === 'DITOLAK' && $previousStatus !== 'DITOLAK') {
                $this->expiry->releaseReservedAccount($order);
            }
        });

        ActivityLog::record($request->user()->name, 'Ubah Status Pesanan', "{$order->order_code} → {$data['status']}");

        return response()->json([
            'message' => "Status pesanan {$order->order_code} diubah menjadi {$data['status']}",
            'order' => $this->serializeOrder($order->fresh()),
        ]);
    }

    // ================= GAMES & TOPUP ITEMS =================

    public function storeGame(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:games,code'],
            'name' => ['required', 'string', 'max:120'],
            'publisher' => ['nullable', 'string', 'max:100'],
            'category' => ['required', 'in:moba,fps,rpg'],
            'icon' => ['nullable', 'string', 'max:60'],
        ]);

        $code = strtoupper(trim($data['code']));
        $baseSlug = Str::slug($code) ?: 'game';
        $slug = $baseSlug;
        $i = 1;
        while (Game::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $i++;
        }

        $game = Game::create([
            'slug' => $slug,
            'code' => $code,
            'name' => trim($data['name']),
            'publisher' => trim((string) ($data['publisher'] ?? '')) ?: '-',
            'category' => $data['category'],
            'icon' => $data['icon'] ?: 'fa-gamepad',
            'badge' => 'Baru',
            'has_zone' => false,
            'uid_label' => 'User ID',
            'uid_placeholder' => '12345678',
            'description' => 'Top up ' . trim($data['name']) . ' resmi dan cepat 24 jam.',
            'guide' => 'Masukkan ID akun game Anda dengan benar.',
            'sort_order' => (Game::max('sort_order') ?? 0) + 1,
        ]);

        ActivityLog::record($request->user()->name, 'Tambah Game', "{$game->name} ({$game->code})", 'success');

        return response()->json([
            'message' => "Game {$game->name} ditambahkan ke katalog!",
            'game' => $this->serializeGame($game->load('items')),
        ], 201);
    }

    public function updateGame(Request $request, string $slug): JsonResponse
    {
        $game = Game::where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:games,code,' . $game->id],
            'name' => ['required', 'string', 'max:120'],
            'publisher' => ['nullable', 'string', 'max:100'],
            'category' => ['required', 'in:moba,fps,rpg'],
            'icon' => ['nullable', 'string', 'max:60'],
        ]);

        $game->update([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'publisher' => trim((string) ($data['publisher'] ?? '')) ?: '-',
            'category' => $data['category'],
            'icon' => $data['icon'] ?: 'fa-gamepad',
        ]);

        ActivityLog::record($request->user()->name, 'Ubah Game', "{$game->name} ({$game->code})");

        return response()->json([
            'message' => "Game {$game->name} berhasil diperbarui.",
            'game' => $this->serializeGame($game->load('items')),
        ]);
    }

    public function destroyGame(Request $request, string $slug): JsonResponse
    {
        $game = Game::where('slug', $slug)->firstOrFail();
        $label = "{$game->name} ({$game->code})";
        $game->delete();

        ActivityLog::record($request->user()->name, 'Hapus Game', $label, 'error');

        return response()->json(['message' => "Game {$game->name} dihapus dari katalog."]);
    }

    public function storeTopupItem(Request $request, string $slug): JsonResponse
    {
        $game = Game::where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:500'],
            'type' => ['nullable', 'in:all,populer,pass'],
        ]);

        $item = $game->items()->create([
            'name' => trim($data['name']),
            'price' => (int) $data['price'],
            'type' => $data['type'] ?? 'all',
            'badge' => 'Baru',
        ]);

        ActivityLog::record(
            $request->user()->name,
            'Tambah Item Top Up',
            "{$item->name} • Rp " . number_format($item->price, 0, ',', '.') . " ({$game->name})",
            'success'
        );

        return response()->json([
            'message' => "{$item->name} ditambahkan ke {$game->name}!",
            'item' => $item,
        ], 201);
    }

    public function updateTopupItem(Request $request, TopupItem $item): JsonResponse
    {
        $data = $request->validate([
            'price' => ['required', 'integer', 'min:500'],
        ]);

        $oldPrice = $item->price;
        $item->update(['price' => (int) $data['price']]);

        ActivityLog::record(
            $request->user()->name,
            'Ubah Harga Top Up',
            "{$item->game->name} — {$item->name}: Rp " . number_format($oldPrice, 0, ',', '.') . ' → Rp ' . number_format($item->price, 0, ',', '.')
        );

        return response()->json([
            'message' => "Harga {$item->name} diperbarui!",
            'item' => $item,
        ]);
    }

    public function destroyTopupItem(Request $request, TopupItem $item): JsonResponse
    {
        $name = $item->name;
        $item->delete();
        ActivityLog::record($request->user()->name, 'Hapus Item Top Up', $name, 'error');

        return response()->json(['message' => "Item {$name} dihapus."]);
    }

    // ================= JOKI ITEMS =================

    public function storeJokiItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:1000'],
            'type' => ['nullable', 'in:eceran,paket'],
        ]);

        $item = JokiItem::create([
            'name' => trim($data['name']),
            'price' => (int) $data['price'],
            'type' => $data['type'] ?? 'paket',
            'badge' => 'Baru',
        ]);

        ActivityLog::record(
            $request->user()->name,
            'Tambah Paket Joki',
            "{$item->name} • Rp " . number_format($item->price, 0, ',', '.'),
            'success'
        );

        return response()->json([
            'message' => "Paket Joki \"{$item->name}\" ditambahkan!",
            'item' => $item,
        ], 201);
    }

    public function updateJokiItem(Request $request, JokiItem $item): JsonResponse
    {
        $data = $request->validate([
            'price' => ['required', 'integer', 'min:1000'],
        ]);

        $old = $item->price;
        $item->update(['price' => (int) $data['price']]);

        ActivityLog::record(
            $request->user()->name,
            'Ubah Tarif Joki',
            "{$item->name}: Rp " . number_format($old, 0, ',', '.') . ' → Rp ' . number_format($item->price, 0, ',', '.')
        );

        return response()->json([
            'message' => "Tarif {$item->name} diperbarui!",
            'item' => $item,
        ]);
    }

    public function destroyJokiItem(Request $request, JokiItem $item): JsonResponse
    {
        $name = $item->name;
        $item->delete();
        ActivityLog::record($request->user()->name, 'Hapus Paket Joki', $name, 'error');

        return response()->json(['message' => "Paket {$name} dihapus."]);
    }

    // ================= GAME ACCOUNTS & CONSIGNMENTS =================

    public function storeAccount(Request $request): JsonResponse
    {
        $data = $request->validate($this->accountValidationRules());

        $gameNames = ['MLBB' => 'Mobile Legends', 'FF' => 'Free Fire', 'PUBG' => 'PUBG Mobile'];
        do {
            $code = '#RX-' . random_int(2100, 9999);
        } while (GameAccount::where('code', $code)->exists());

        $images = $this->storeAccountScreenshots($request);

        $account = GameAccount::create([
            'code' => $code,
            'game' => $gameNames[$data['game_code']] ?? 'Mobile Legends',
            'game_code' => $data['game_code'],
            'title' => trim($data['title']),
            'hero' => (int) ($data['hero'] ?? 100),
            'skin' => (int) ($data['skin'] ?? 200),
            'wr' => trim((string) ($data['wr'] ?? '65%')),
            'tier' => $data['tier'],
            'tier_full' => $data['tier'],
            'bind' => trim($data['bind']),
            'images' => $images ?: null,
            'price' => (int) $data['price'],
            'status' => 'READY',
        ]);

        ActivityLog::record(
            $request->user()->name,
            'Tambah Akun Marketplace',
            "{$account->code} • {$account->title} • Rp " . number_format($account->price, 0, ',', '.'),
            'success'
        );

        return response()->json([
            'message' => "Akun {$account->code} berhasil diposting ke Marketplace!",
            'account' => $this->serializeAccount($account),
        ], 201);
    }

    public function updateAccount(Request $request, GameAccount $account): JsonResponse
    {
        $data = $request->validate($this->accountValidationRules());

        $gameNames = ['MLBB' => 'Mobile Legends', 'FF' => 'Free Fire', 'PUBG' => 'PUBG Mobile'];
        $disk = Storage::disk('public');
        $images = is_array($account->images) ? $account->images : [];

        foreach (array_unique($data['remove_screenshots'] ?? []) as $slot) {
            $candidateKeys = array_filter([$slot, GameAccount::LEGACY_SCREENSHOT_KEYS[$slot] ?? null]);
            foreach ($candidateKeys as $key) {
                if (isset($images[$key])) {
                    $disk->delete($images[$key]);
                    unset($images[$key]);
                }
            }
        }

        $files = $request->file('screenshots', []);
        foreach (array_keys(GameAccount::SCREENSHOT_SLOTS) as $slot) {
            $file = $files[$slot] ?? null;
            if ($file instanceof UploadedFile) {
                $candidateKeys = array_filter([$slot, GameAccount::LEGACY_SCREENSHOT_KEYS[$slot] ?? null]);
                foreach ($candidateKeys as $key) {
                    if (isset($images[$key])) {
                        $disk->delete($images[$key]);
                        unset($images[$key]);
                    }
                }
                $images[$slot] = $file->store('account-screenshots', 'public');
            }
        }

        $account->update([
            'game' => $gameNames[$data['game_code']] ?? $account->game,
            'game_code' => $data['game_code'],
            'title' => trim($data['title']),
            'hero' => (int) ($data['hero'] ?? 100),
            'skin' => (int) ($data['skin'] ?? 200),
            'wr' => trim((string) ($data['wr'] ?? '65%')),
            'tier' => $data['tier'],
            'tier_full' => $data['tier'] === $account->tier ? $account->tier_full : $data['tier'],
            'bind' => trim($data['bind']),
            'images' => $images ?: null,
            'price' => (int) $data['price'],
        ]);

        $shotCount = count($account->fresh()->screenshots());

        ActivityLog::record(
            $request->user()->name,
            'Ubah Akun Marketplace',
            "{$account->code} • {$account->title} • {$shotCount} screenshot",
            'success'
        );

        return response()->json([
            'message' => "Akun {$account->code} berhasil diperbarui!",
            'account' => $this->serializeAccount($account->fresh()),
        ]);
    }

    public function toggleAccountStatus(Request $request, GameAccount $account): JsonResponse
    {
        $account->update([
            'status' => $account->status === 'READY' ? 'SOLD' : 'READY',
        ]);

        ActivityLog::record($request->user()->name, 'Ubah Status Akun', "{$account->code} → {$account->status}");

        return response()->json([
            'message' => "Status akun {$account->code} diubah ke {$account->status}",
            'account' => $this->serializeAccount($account),
        ]);
    }

    public function destroyAccount(Request $request, GameAccount $account): JsonResponse
    {
        $code = $account->code;
        $images = is_array($account->images) ? $account->images : [];
        foreach ($images as $path) {
            if (is_string($path) && $path !== '') {
                Storage::disk('public')->delete($path);
            }
        }
        $account->delete();

        ActivityLog::record($request->user()->name, 'Hapus Akun', "{$code} dihapus dari katalog", 'error');

        return response()->json(['message' => "Akun {$code} dihapus dari katalog"]);
    }

    public function approveConsignment(Request $request, AccountConsignment $consignment): JsonResponse
    {
        if ($consignment->status !== 'PENDING') {
            return response()->json(['message' => 'Pengajuan titip jual sudah diproses sebelumnya.'], 422);
        }

        $gameCode = str_contains(strtoupper($consignment->game), 'FREE FIRE') ? 'FF'
            : (str_contains(strtoupper($consignment->game), 'PUBG') ? 'PUBG' : 'MLBB');

        do {
            $code = '#RX-' . random_int(2100, 9999);
        } while (GameAccount::where('code', $code)->exists());

        $account = DB::transaction(function () use ($consignment, $gameCode, $code) {
            $consignment->update(['status' => 'APPROVED']);

            return GameAccount::create([
                'code' => $code,
                'game' => $consignment->game,
                'game_code' => $gameCode,
                'title' => '[' . $gameCode . '] ' . $consignment->title,
                'hero' => 100,
                'skin' => 150,
                'wr' => '65%',
                'tier' => 'Mythic',
                'tier_full' => 'Mythic',
                'bind' => 'Titip Jual Rekber Resmi',
                'price' => $consignment->price,
                'status' => 'READY',
            ]);
        });

        ActivityLog::record($request->user()->name, 'Setujui Titip Jual', "{$consignment->title} → {$account->code}", 'success');

        return response()->json([
            'message' => "Titip jual disetujui & diposting sebagai {$account->code}!",
            'account' => $this->serializeAccount($account),
            'consignment' => $consignment->fresh(),
        ]);
    }

    public function rejectConsignment(Request $request, AccountConsignment $consignment): JsonResponse
    {
        $consignment->update(['status' => 'REJECTED']);
        ActivityLog::record($request->user()->name, 'Tolak Titip Jual', $consignment->title, 'error');

        return response()->json([
            'message' => 'Pengajuan titip jual ditolak.',
            'consignment' => $consignment->fresh(),
        ]);
    }

    // ================= PAYMENT METHODS =================

    public function storePayment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:qris,ewallet,bank'],
            'fee' => ['required', 'integer', 'min:0'],
            'account' => ['nullable', 'string', 'max:120'],
            'active' => ['boolean'],
        ]);

        $base = Str::slug($data['name']) ?: 'pay';
        $slug = $base;
        $i = 1;
        while (PaymentMethod::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        $iconMap = ['qris' => 'fa-qrcode', 'ewallet' => 'fa-wallet', 'bank' => 'fa-building-columns'];

        $payment = PaymentMethod::create([
            'slug' => $slug,
            'name' => trim($data['name']),
            'type' => $data['type'],
            'sub' => $data['fee'] > 0 ? 'Biaya Layanan Rp ' . number_format($data['fee'], 0, ',', '.') : 'Bebas Biaya Admin',
            'icon' => $iconMap[$data['type']] ?? 'fa-wallet',
            'fee' => (int) $data['fee'],
            'account' => trim((string) ($data['account'] ?? '')) ?: null,
            'active' => (bool) ($data['active'] ?? true),
        ]);

        ActivityLog::record($request->user()->name, 'Tambah Metode Pembayaran', $payment->name, 'success');

        return response()->json([
            'message' => "Metode {$payment->name} ditambahkan.",
            'payment' => $payment,
        ], 201);
    }

    public function updatePayment(Request $request, PaymentMethod $payment): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:qris,ewallet,bank'],
            'fee' => ['required', 'integer', 'min:0'],
            'account' => ['nullable', 'string', 'max:120'],
            'active' => ['boolean'],
        ]);

        $iconMap = ['qris' => 'fa-qrcode', 'ewallet' => 'fa-wallet', 'bank' => 'fa-building-columns'];

        $payment->update([
            'name' => trim($data['name']),
            'type' => $data['type'],
            'sub' => $data['fee'] > 0 ? 'Biaya Layanan Rp ' . number_format($data['fee'], 0, ',', '.') : 'Bebas Biaya Admin',
            'icon' => $iconMap[$data['type']] ?? 'fa-wallet',
            'fee' => (int) $data['fee'],
            'account' => trim((string) ($data['account'] ?? '')) ?: null,
            'active' => (bool) ($data['active'] ?? true),
        ]);

        ActivityLog::record($request->user()->name, 'Ubah Metode Pembayaran', $payment->name);

        return response()->json([
            'message' => "Metode {$payment->name} berhasil diperbarui.",
            'payment' => $payment,
        ]);
    }

    public function togglePayment(Request $request, PaymentMethod $payment): JsonResponse
    {
        $payment->update(['active' => ! $payment->active]);
        $state = $payment->active ? 'AKTIF' : 'NONAKTIF';
        ActivityLog::record($request->user()->name, 'Ubah Status Pembayaran', "{$payment->name} → {$state}");

        return response()->json([
            'message' => "Metode {$payment->name} " . ($payment->active ? 'diaktifkan' : 'dinonaktifkan') . '.',
            'payment' => $payment,
        ]);
    }

    public function destroyPayment(Request $request, PaymentMethod $payment): JsonResponse
    {
        $name = $payment->name;
        $payment->delete();
        ActivityLog::record($request->user()->name, 'Hapus Metode Pembayaran', $name, 'error');

        return response()->json(['message' => "Metode {$name} dihapus."]);
    }

    // ================= VOUCHERS =================

    public function storeVoucher(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:vouchers,code'],
            'type' => ['required', 'in:percent,nominal'],
            'value' => ['required', 'integer', 'min:1'],
            'min_amount' => ['nullable', 'integer', 'min:0'],
            'active' => ['boolean'],
        ]);

        if ($data['type'] === 'percent' && (int) $data['value'] > 100) {
            return response()->json(['message' => 'Diskon persen maksimal 100%.'], 422);
        }

        $voucher = Voucher::create([
            'code' => strtoupper(trim($data['code'])),
            'type' => $data['type'],
            'value' => (int) $data['value'],
            'min_amount' => (int) ($data['min_amount'] ?? 0),
            'active' => (bool) ($data['active'] ?? true),
            'used' => 0,
        ]);

        ActivityLog::record($request->user()->name, 'Buat Voucher', $voucher->code, 'success');

        return response()->json([
            'message' => "Voucher {$voucher->code} berhasil dibuat.",
            'voucher' => $this->serializeVoucher($voucher),
        ], 201);
    }

    public function updateVoucher(Request $request, string $code): JsonResponse
    {
        $voucher = Voucher::where('code', strtoupper($code))->firstOrFail();

        $data = $request->validate([
            'type' => ['required', 'in:percent,nominal'],
            'value' => ['required', 'integer', 'min:1'],
            'min_amount' => ['nullable', 'integer', 'min:0'],
            'active' => ['boolean'],
        ]);

        $voucher->update([
            'type' => $data['type'],
            'value' => (int) $data['value'],
            'min_amount' => (int) ($data['min_amount'] ?? 0),
            'active' => (bool) ($data['active'] ?? true),
        ]);

        ActivityLog::record($request->user()->name, 'Ubah Voucher', $voucher->code);

        return response()->json([
            'message' => "Voucher {$voucher->code} diperbarui.",
            'voucher' => $this->serializeVoucher($voucher),
        ]);
    }

    public function toggleVoucher(Request $request, string $code): JsonResponse
    {
        $voucher = Voucher::where('code', strtoupper($code))->firstOrFail();
        $voucher->update(['active' => ! $voucher->active]);
        $state = $voucher->active ? 'AKTIF' : 'NONAKTIF';
        ActivityLog::record($request->user()->name, 'Ubah Status Voucher', "{$voucher->code} → {$state}");

        return response()->json([
            'message' => "Voucher {$voucher->code} " . ($voucher->active ? 'diaktifkan' : 'dinonaktifkan') . '.',
            'voucher' => $this->serializeVoucher($voucher),
        ]);
    }

    public function destroyVoucher(Request $request, string $code): JsonResponse
    {
        $voucher = Voucher::where('code', strtoupper($code))->firstOrFail();
        $vCode = $voucher->code;
        $voucher->delete();
        ActivityLog::record($request->user()->name, 'Hapus Voucher', $vCode, 'error');

        return response()->json(['message' => "Voucher {$vCode} dihapus."]);
    }

    // ================= USERS =================

    public function storeUser(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'alpha_dash', 'max:40', 'unique:users,username'],
            'role' => ['required', 'in:MEMBER,ADMIN,OWNER'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'username' => strtolower(trim($data['username'])),
            'role' => $data['role'],
            'provider' => 'local',
            'password' => Hash::make($data['password']),
        ]);

        ActivityLog::record($request->user()->name, 'Tambah Pengguna', "{$user->name} ({$user->username}) • {$user->role}", 'success');

        return response()->json([
            'message' => "Pengguna {$user->name} ditambahkan.",
            'user' => $this->serializeUser($user),
        ], 201);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'role' => ['required', 'in:MEMBER,ADMIN,OWNER'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if ($user->id === $request->user()->id && $data['role'] !== $user->role) {
            return response()->json(['message' => 'Tidak dapat mengubah role akun yang sedang aktif.'], 422);
        }

        $payload = [
            'name' => trim($data['name']),
            'role' => $data['role'],
        ];
        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);
        ActivityLog::record($request->user()->name, 'Ubah Pengguna', "{$user->name} ({$user->username}) • {$user->role}");

        return response()->json([
            'message' => "Pengguna {$user->name} diperbarui.",
            'user' => $this->serializeUser($user),
        ]);
    }

    public function updateUserRole(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', 'in:MEMBER,ADMIN,OWNER'],
        ]);

        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Tidak dapat mengubah role akun yang sedang aktif.'], 422);
        }

        $old = $user->role;
        $user->update(['role' => $data['role']]);
        ActivityLog::record($request->user()->name, 'Ubah Role Pengguna', "{$user->name} ({$user->username}): {$old} → {$data['role']}");

        return response()->json([
            'message' => "Role {$user->name} diubah ke {$data['role']}.",
            'user' => $this->serializeUser($user),
        ]);
    }

    public function destroyUser(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Tidak dapat menghapus akun yang sedang aktif.'], 422);
        }

        $label = "{$user->name} ({$user->username})";
        $user->delete();
        ActivityLog::record($request->user()->name, 'Hapus Pengguna', $label, 'error');

        return response()->json(['message' => "Pengguna {$label} dihapus."]);
    }

    // ================= SETTINGS & LOGS =================

    public function updateSettings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:180'],
            'hours' => ['nullable', 'string', 'max:80'],
            'instagram' => ['nullable', 'string', 'max:200'],
            'tiktok' => ['nullable', 'string', 'max:200'],
            'announcement' => ['nullable', 'string', 'max:500'],
            'maintenance' => ['boolean'],
        ]);

        $settings = StoreSetting::current();
        $settings->update($data);

        ActivityLog::record(
            $request->user()->name,
            'Simpan Pengaturan Toko',
            "{$settings->name} • Maintenance: " . ($settings->maintenance ? 'ON' : 'OFF'),
            'success'
        );

        return response()->json([
            'message' => 'Pengaturan toko berhasil disimpan.',
            'settings' => $settings->fresh(),
        ]);
    }

    public function clearLogs(): JsonResponse
    {
        ActivityLog::query()->delete();

        return response()->json(['message' => 'Log aktivitas berhasil dibersihkan.']);
    }

    // ================= OWNER REPORT =================

    public function ownerReport(Request $request): JsonResponse
    {
        $period = $this->normalizeReportPeriod((string) $request->query('period', '30'));
        $orders = $this->completedOrdersForPeriod($period);

        $totalRevenue = (int) $orders->sum('total');
        $count = $orders->count();
        $profit = (int) round($totalRevenue * self::REPORT_PROFIT_MARGIN);
        $avg = $count > 0 ? (int) round($totalRevenue / $count) : 0;

        $byDay = $orders->groupBy(fn (Order $o) => $this->reportDate($o)->toDateString())
            ->map(fn ($group, $date) => ['date' => $date, 'total' => (int) $group->sum('total')])
            ->sortByDesc('total')
            ->first();

        $serviceAgg = [
            'topup' => ['count' => 0, 'total' => 0],
            'joki' => ['count' => 0, 'total' => 0],
            'akun' => ['count' => 0, 'total' => 0],
        ];
        foreach ($orders as $o) {
            $k = in_array($o->service_type, ['topup', 'joki', 'akun'], true) ? $o->service_type : 'topup';
            $serviceAgg[$k]['count']++;
            $serviceAgg[$k]['total'] += (int) $o->total;
        }

        $topProducts = $orders->groupBy('item')
            ->map(fn ($group, $item) => [
                'item' => $item,
                'qty' => $group->count(),
                'total' => (int) $group->sum('total'),
            ])
            ->sortByDesc('total')
            ->take(5)
            ->values();

        $paymentDist = $orders->groupBy('payment_method')
            ->map(fn ($group, $name) => [
                'name' => $name,
                'count' => $group->count(),
                'total' => (int) $group->sum('total'),
            ])
            ->sortByDesc('total')
            ->values();

        $recent = $orders->sortByDesc(fn (Order $o) => $this->reportDate($o)->getTimestamp())
            ->take(6)
            ->map(fn (Order $o) => $this->serializeOrder($o))
            ->values();

        return response()->json([
            'period' => $period,
            'periodLabel' => $this->reportPeriodLabel($period),
            'generatedAt' => now()->toIso8601String(),
            'profitMargin' => self::REPORT_PROFIT_MARGIN,
            'totalRevenue' => $totalRevenue,
            'count' => $count,
            'profit' => $profit,
            'avgOrder' => $avg,
            'bestDay' => $byDay ? [
                'label' => Carbon::parse($byDay['date'])->locale('id')->translatedFormat('d M Y'),
                'total' => $byDay['total'],
            ] : null,
            'trend' => $this->buildReportTrend($orders, $period),
            'services' => $serviceAgg,
            'topProducts' => $topProducts,
            'payments' => $paymentDist,
            'recentOrders' => $recent,
            'pendingCount' => $this->reportStatusCount('PENDING', $period),
            'processingCount' => $this->reportStatusCount('DIPROSES', $period),
            'rejectedCount' => $this->reportStatusCount('DITOLAK', $period),
            'expiredCount' => $this->reportStatusCount('KEDALUWARSA', $period),
        ]);
    }

    public function exportReportCsv(Request $request): StreamedResponse
    {
        $period = $this->normalizeReportPeriod((string) $request->query('period', '30'));
        $orders = $this->completedOrdersForPeriod($period);
        $periodLabel = $this->reportPeriodLabel($period);
        $filename = "laporan-rexar-{$period}-" . now()->format('Y-m-d') . '.csv';
        $totalRevenue = (int) $orders->sum('total');

        ActivityLog::record($request->user()->name, 'Ekspor Laporan CSV', "{$orders->count()} transaksi (periode {$periodLabel})", 'success');

        $serviceNames = ['topup' => 'Top Up Game', 'joki' => 'Jasa Joki', 'akun' => 'JB Akun'];

        return response()->streamDownload(function () use ($orders, $serviceNames, $totalRevenue, $periodLabel) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Tanggal Order', 'Tanggal Lunas', 'Pelanggan', 'Telepon', 'Layanan', 'Item', 'Metode', 'Status Pembayaran', 'Total'], ',', '"', '');

            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->order_code,
                    $o->created_at?->format('d/m/Y H:i'),
                    $o->paid_at?->format('d/m/Y H:i') ?? '-',
                    $o->customer,
                    $o->phone,
                    $serviceNames[$o->service_type] ?? 'Top Up Game',
                    $o->item,
                    $o->payment_method,
                    $o->payment_status ?? '-',
                    $o->total,
                ], ',', '"', '');
            }

            fputcsv($out, ['', '', '', '', '', '', '', '', "TOTAL ({$periodLabel})", $totalRevenue], ',', '"', '');

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportReportExcel(Request $request): StreamedResponse
    {
        $period = $this->normalizeReportPeriod((string) $request->query('period', '30'));
        $orders = $this->completedOrdersForPeriod($period);
        $periodLabel = $this->reportPeriodLabel($period);
        $filename = "laporan-rexar-{$period}-" . now()->format('Y-m-d') . '.xlsx';
        $totalRevenue = (int) $orders->sum('total');

        ActivityLog::record($request->user()->name, 'Ekspor Laporan Excel', "{$orders->count()} transaksi (periode {$periodLabel})", 'success');

        $spreadsheet = $this->reportExcel->build(
            $orders,
            $periodLabel,
            [
                'SELESAI' => $orders->count(),
                'PENDING' => $this->reportStatusCount('PENDING', $period),
                'DIPROSES' => $this->reportStatusCount('DIPROSES', $period),
                'DITOLAK' => $this->reportStatusCount('DITOLAK', $period),
                'KEDALUWARSA' => $this->reportStatusCount('KEDALUWARSA', $period),
            ],
            self::REPORT_PROFIT_MARGIN,
        );

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    // ================= HELPERS =================

    private function buildAdminPayload(Request $request): array
    {
        $this->expiry->expireOverdue();

        $user = $request->user();
        $settings = StoreSetting::current();

        return [
            'currentUser' => $this->serializeUser($user),
            'orders' => Order::latest('id')->get()->map(fn (Order $o) => $this->serializeOrder($o))->values(),
            'gamesCatalog' => Game::with('items')->orderBy('sort_order')->orderBy('id')->get()->map(fn (Game $g) => $this->serializeGame($g))->values(),
            'jokiItems' => JokiItem::orderBy('id')->get()->values(),
            'accounts' => GameAccount::orderByDesc('id')->get()->map(fn (GameAccount $a) => $this->serializeAccount($a))->values(),
            'consignments' => AccountConsignment::latest('id')->get()->values(),
            'payments' => PaymentMethod::orderBy('id')->get()->values(),
            'vouchers' => Voucher::orderBy('id')->get()->map(fn (Voucher $v) => $this->serializeVoucher($v))->values(),
            'users' => User::orderBy('id')->get()->map(fn (User $u) => $this->serializeUser($u))->values(),
            'settings' => $settings,
            'logs' => ActivityLog::latest('id')->limit(200)->get()->map(fn (ActivityLog $l) => [
                'id' => $l->id,
                'time' => $l->created_at?->toIso8601String(),
                'actor' => $l->actor,
                'action' => $l->action,
                'detail' => $l->detail,
                'type' => $l->type,
            ])->values(),
        ];
    }

    private function markReferencedAccountSold(Order $order): void
    {
        if ($order->service_type !== 'akun') {
            return;
        }

        if ($order->game_account_id) {
            GameAccount::whereKey($order->game_account_id)->update(['status' => 'SOLD']);

            return;
        }

        if (preg_match('/#RX-\d+/', $order->target . ' ' . $order->item, $matches)) {
            GameAccount::where('code', $matches[0])->update(['status' => 'SOLD']);
        }
    }

    private function normalizeReportPeriod(string $period): string
    {
        return in_array($period, self::REPORT_PERIODS, true) ? $period : '30';
    }

    private function reportPeriodLabel(string $period): string
    {
        return match ($period) {
            '7' => '7 hari terakhir',
            '30' => '30 hari terakhir',
            '90' => '90 hari terakhir',
            default => 'seluruh periode',
        };
    }

    /**
     * Tanggal efektif transaksi: tanggal lunas (Midtrans / approve admin) bila ada,
     * fallback ke tanggal order untuk data lama yang belum punya paid_at.
     */
    private function reportDate(Order $order): Carbon
    {
        return ($order->paid_at ?? $order->created_at ?? now())->copy();
    }

    private function reportPeriodStart(string $period): ?Carbon
    {
        $today = now()->startOfDay();

        return match ($period) {
            '7' => $today->copy()->subDays(6),
            '30' => $today->copy()->subDays(29),
            '90' => $today->copy()->subDays(90),
            default => null,
        };
    }

    private function applyReportPeriod($query, string $period)
    {
        $start = $this->reportPeriodStart($period);
        if ($start !== null) {
            $query->where(function ($q) use ($start) {
                $q->where('paid_at', '>=', $start)
                    ->orWhere(function ($legacy) use ($start) {
                        $legacy->whereNull('paid_at')->where('created_at', '>=', $start);
                    });
            });
        }

        return $query;
    }

    private function reportStatusCount(string $status, string $period): int
    {
        return $this->applyReportPeriod(Order::where('status', $status), $period)->count();
    }

    private function completedOrdersForPeriod(string $period)
    {
        $query = $this->applyReportPeriod(Order::where('status', 'SELESAI'), $period);

        return $query->get()
            ->sortBy(fn (Order $o) => $this->reportDate($o)->getTimestamp())
            ->values();
    }

    private function buildReportTrend($orders, string $period): array
    {
        $now = now()->startOfDay();
        $buckets = [];

        if ($period === '7' || $period === '30') {
            $days = $period === '7' ? 7 : 30;
            for ($i = $days - 1; $i >= 0; $i--) {
                $d = $now->copy()->subDays($i);
                $buckets[$d->toDateString()] = [
                    'label' => $d->format('j/n'),
                    'title' => $d->locale('id')->translatedFormat('d M'),
                    'total' => 0,
                ];
            }
            foreach ($orders as $o) {
                $key = $this->reportDate($o)->toDateString();
                if (isset($buckets[$key])) {
                    $buckets[$key]['total'] += (int) $o->total;
                }
            }

            return array_values($buckets);
        }

        if ($period === '90') {
            $range = [];
            for ($i = 12; $i >= 0; $i--) {
                $to = $now->copy()->subDays($i * 7)->endOfDay();
                $from = $to->copy()->subDays(6)->startOfDay();
                $range[] = [
                    'label' => $from->format('j/n'),
                    'title' => 'Minggu ' . $from->format('j/n') . ' – ' . $to->format('j/n'),
                    'from' => $from,
                    'to' => $to,
                    'total' => 0,
                ];
            }
            foreach ($orders as $o) {
                $date = $this->reportDate($o);
                foreach ($range as &$bucket) {
                    if ($date->between($bucket['from'], $bucket['to'])) {
                        $bucket['total'] += (int) $o->total;
                        break;
                    }
                }
                unset($bucket);
            }

            return array_map(fn ($b) => [
                'label' => $b['label'],
                'title' => $b['title'],
                'total' => $b['total'],
            ], $range);
        }

        // Periode "all": bucket bulanan dari transaksi paling awal s.d. bulan berjalan.
        $earliest = $now->copy();
        $byMonth = [];
        foreach ($orders as $o) {
            $date = $this->reportDate($o);
            if ($date->lt($earliest)) {
                $earliest = $date->copy();
            }
            $key = $date->format('Y-m');
            $byMonth[$key] = ($byMonth[$key] ?? 0) + (int) $o->total;
        }

        $cursor = $earliest->copy()->startOfMonth();
        $end = $now->copy()->startOfMonth();
        $multiYear = $earliest->year !== $now->year;
        while ($cursor->lte($end)) {
            $key = $cursor->format('Y-m');
            $buckets[] = [
                'label' => $cursor->locale('id')->translatedFormat($multiYear ? "M 'y" : 'M'),
                'title' => $cursor->locale('id')->translatedFormat('F Y'),
                'total' => (int) ($byMonth[$key] ?? 0),
            ];
            $cursor->addMonth();
        }

        return $buckets;
    }

    private function serializeOrder(Order $o): array
    {
        return [
            'id' => $o->order_code,
            'serviceType' => $o->service_type,
            'customer' => $o->customer,
            'phone' => $o->phone,
            'item' => $o->item,
            'target' => $o->target,
            'total' => $o->total,
            'payment' => $o->payment_method,
            'paymentGateway' => $o->payment_gateway,
            'paymentStatus' => $o->payment_status,
            'paymentReference' => $o->payment_reference,
            'paidAt' => $o->paid_at?->toIso8601String(),
            'proofCode' => $o->proof_code,
            'accountPassword' => $o->account_password,
            'status' => $o->status,
            'createdAt' => $o->created_at?->toIso8601String(),
        ];
    }

    private function serializeGame(Game $g): array
    {
        return [
            'id' => $g->slug,
            'dbId' => $g->id,
            'code' => $g->code,
            'name' => $g->name,
            'publisher' => $g->publisher,
            'category' => $g->category,
            'icon' => $g->icon,
            'items' => $g->items->map(fn (TopupItem $i) => [
                'id' => $i->id,
                'name' => $i->name,
                'price' => $i->price,
                'type' => $i->type,
                'badge' => $i->badge,
            ])->values(),
        ];
    }

    private function serializeAccount(GameAccount $a): array
    {
        return [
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
        ];
    }

    private function accountValidationRules(): array
    {
        return [
            'game_code' => ['required', 'in:MLBB,FF,PUBG'],
            'tier' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:180'],
            'hero' => ['nullable', 'integer', 'min:0'],
            'skin' => ['nullable', 'integer', 'min:0'],
            'wr' => ['nullable', 'string', 'max:20'],
            'bind' => ['required', 'string', 'max:150'],
            'price' => ['required', 'integer', 'min:10000'],
            'screenshots' => ['nullable', 'array:profil,skin,bind,wr'],
            'screenshots.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_screenshots' => ['nullable', 'array'],
            'remove_screenshots.*' => ['in:profil,skin,bind,wr'],
        ];
    }

    private function storeAccountScreenshots(Request $request): array
    {
        $images = [];
        $files = $request->file('screenshots', []);

        foreach (array_keys(GameAccount::SCREENSHOT_SLOTS) as $slot) {
            $file = $files[$slot] ?? null;
            if ($file instanceof UploadedFile) {
                $images[$slot] = $file->store('account-screenshots', 'public');
            }
        }

        return $images;
    }

    private function serializeVoucher(Voucher $v): array
    {
        return [
            'code' => $v->code,
            'type' => $v->type,
            'value' => $v->value,
            'min' => $v->min_amount,
            'active' => $v->active,
            'used' => $v->used,
        ];
    }

    private function serializeUser(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'username' => $u->username,
            'email' => $u->email,
            'phone' => $u->phone,
            'role' => $u->role,
            'provider' => $u->provider === 'google' ? 'Google' : 'Lokal',
        ];
    }
}
