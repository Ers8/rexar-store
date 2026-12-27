<?php

namespace Tests\Feature;

use App\Models\AccountConsignment;
use App\Models\Game;
use App\Models\GameAccount;
use App\Models\JokiItem;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Support\RexarStoreTestSeeder;
use Tests\TestCase;

class RexarStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Test manual tidak boleh ikut memakai key Midtrans dari .env lokal.
        config([
            'services.midtrans.server_key' => null,
            'services.midtrans.client_key' => null,
            'services.midtrans.is_production' => false,
            'services.midtrans.snap_base_url' => null,
            'services.midtrans.api_base_url' => null,
        ]);

        $this->seed(RexarStoreTestSeeder::class);
    }

    public function test_guest_and_member_cannot_access_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect('/login?redirect=admin');

        $member = User::where('username', 'desta')->firstOrFail();
        $this->actingAs($member)->get('/admin')->assertRedirect('/');
        $this->actingAs($member)->getJson('/api/admin/bootstrap')->assertStatus(403);
    }

    public function test_admin_can_access_admin_but_not_owner_report(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin')->assertStatus(200);
        $this->actingAs($admin)->getJson('/api/admin/report')->assertStatus(403);
        $this->actingAs($admin)->get('/api/admin/report/export-excel')->assertStatus(403);
        $this->actingAs($admin)->get('/api/admin/report/export-csv')->assertStatus(403);
    }

    public function test_owner_can_access_owner_report_and_export_excel_and_csv(): void
    {
        $owner = User::where('username', 'owner')->firstOrFail();

        $report = $this->actingAs($owner)->getJson('/api/admin/report?period=30');
        $report->assertStatus(200)
            ->assertJsonStructure(['totalRevenue', 'count', 'profit', 'trend', 'services', 'topProducts', 'payments']);

        $excel = $this->actingAs($owner)->get('/api/admin/report/export-excel?period=30');
        $excel->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $excel->headers->get('Content-Type'));
        $this->assertStringContainsString('laporan-rexar-30-', (string) $excel->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.xlsx', (string) $excel->headers->get('Content-Disposition'));
        $book = $this->readXlsxResponse($excel);
        $this->assertSame(['Ringkasan', 'Transaksi'], $book->getSheetNames());

        $csv = $this->actingAs($owner)->get('/api/admin/report/export-csv?period=30');
        $csv->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
    }

    public function test_owner_report_uses_payment_date_filters_period_and_exports_enriched_csv(): void
    {
        Order::query()->delete();
        $owner = User::where('username', 'owner')->firstOrFail();

        $create = function (array $attrs) {
            $order = Order::create([
                'order_code' => $attrs['order_code'],
                'service_type' => $attrs['service_type'] ?? 'topup',
                'customer' => 'Tester',
                'phone' => '081234567890',
                'item' => $attrs['item'] ?? 'Diamond 86',
                'target' => '12345',
                'subtotal' => $attrs['total'],
                'fee' => 0,
                'discount' => 0,
                'total' => $attrs['total'],
                'payment_method' => $attrs['payment_method'] ?? 'QRIS',
                'payment_status' => $attrs['payment_status'] ?? 'PAID',
                'status' => $attrs['status'] ?? 'SELESAI',
            ]);
            $order->timestamps = false;
            $order->forceFill([
                'created_at' => $attrs['created_at'],
                'paid_at' => $attrs['paid_at'] ?? null,
            ])->save();

            return $order;
        };

        // Lunas 2 hari lalu walau order dibuat 45 hari lalu -> masuk periode 7 hari.
        $create([
            'order_code' => 'TRX-LATE-PAID', 'total' => 100000, 'service_type' => 'akun',
            'item' => 'Akun Sultan', 'payment_method' => 'Midtrans', 'payment_status' => 'PAID',
            'created_at' => now()->subDays(45), 'paid_at' => now()->subDays(2)->setTime(10, 0),
        ]);
        // Order dibuat 2 hari lalu tapi lunas 40 hari lalu -> tidak masuk periode 7/30 hari.
        $create([
            'order_code' => 'TRX-OLD-PAID', 'total' => 50000,
            'created_at' => now()->subDays(2), 'paid_at' => now()->subDays(40),
        ]);
        // Order manual lama tanpa paid_at -> fallback tanggal order (3 hari lalu).
        $create([
            'order_code' => 'TRX-MANUAL', 'total' => 30000, 'service_type' => 'joki',
            'item' => 'Joki Mythic', 'payment_method' => 'BCA', 'payment_status' => null,
            'created_at' => now()->subDays(3), 'paid_at' => null,
        ]);
        $create(['order_code' => 'TRX-PENDING-IN', 'total' => 20000, 'status' => 'PENDING', 'created_at' => now()->subDay(), 'paid_at' => null]);
        $create(['order_code' => 'TRX-PENDING-OUT', 'total' => 20000, 'status' => 'PENDING', 'created_at' => now()->subDays(40), 'paid_at' => null]);
        $create(['order_code' => 'TRX-DIPROSES', 'total' => 25000, 'status' => 'DIPROSES', 'created_at' => now()->subDay(), 'paid_at' => now()->subDay()]);
        $create(['order_code' => 'TRX-DITOLAK', 'total' => 15000, 'status' => 'DITOLAK', 'created_at' => now()->subDays(2), 'paid_at' => null]);
        $create(['order_code' => 'TRX-EXPIRED', 'total' => 15000, 'status' => 'KEDALUWARSA', 'created_at' => now()->subDays(2), 'paid_at' => null]);
        $create(['order_code' => 'TRX-EXPIRED-OUT', 'total' => 15000, 'status' => 'KEDALUWARSA', 'created_at' => now()->subDays(50), 'paid_at' => null]);

        $report7 = $this->actingAs($owner)->getJson('/api/admin/report?period=7')->assertStatus(200);
        $report7->assertJsonPath('period', '7')
            ->assertJsonPath('periodLabel', '7 hari terakhir')
            ->assertJsonPath('totalRevenue', 130000)
            ->assertJsonPath('count', 2)
            ->assertJsonPath('profit', 23400)
            ->assertJsonPath('profitMargin', 0.18)
            ->assertJsonPath('bestDay.total', 100000)
            ->assertJsonPath('services.akun.total', 100000)
            ->assertJsonPath('services.joki.total', 30000)
            ->assertJsonPath('services.topup.total', 0)
            ->assertJsonPath('pendingCount', 1)
            ->assertJsonPath('processingCount', 1)
            ->assertJsonPath('rejectedCount', 1)
            ->assertJsonPath('expiredCount', 1)
            ->assertJsonCount(7, 'trend');

        $report30 = $this->actingAs($owner)->getJson('/api/admin/report?period=30')->assertStatus(200);
        $report30->assertJsonPath('totalRevenue', 130000)
            ->assertJsonPath('count', 2)
            ->assertJsonPath('pendingCount', 1)
            ->assertJsonPath('processingCount', 1)
            ->assertJsonPath('rejectedCount', 1)
            ->assertJsonPath('expiredCount', 1)
            ->assertJsonCount(30, 'trend');

        $report90 = $this->actingAs($owner)->getJson('/api/admin/report?period=90')->assertStatus(200);
        $report90->assertJsonPath('totalRevenue', 180000)
            ->assertJsonPath('count', 3)
            ->assertJsonPath('expiredCount', 2)
            ->assertJsonCount(13, 'trend');

        // Periode tidak dikenal fallback ke 30 hari.
        $this->actingAs($owner)->getJson('/api/admin/report?period=abc')
            ->assertStatus(200)
            ->assertJsonPath('period', '30')
            ->assertJsonCount(30, 'trend');

        // Semua waktu: bucket bulanan dari transaksi paling awal, total bucket = total omset.
        $reportAll = $this->actingAs($owner)->getJson('/api/admin/report?period=all')->assertStatus(200);
        $reportAll->assertJsonPath('totalRevenue', 180000)
            ->assertJsonPath('periodLabel', 'seluruh periode');
        $trend = collect($reportAll->json('trend'));
        $this->assertGreaterThanOrEqual(2, $trend->count());
        $this->assertSame(180000, (int) $trend->sum('total'));

        $csv = $this->actingAs($owner)->get('/api/admin/report/export-csv?period=7');
        $csv->assertStatus(200);
        $this->assertStringContainsString('laporan-rexar-7-', (string) $csv->headers->get('Content-Disposition'));
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Tanggal Lunas', $content);
        $this->assertStringContainsString('Status Pembayaran', $content);
        $this->assertStringContainsString('TRX-LATE-PAID', $content);
        $this->assertStringContainsString('TRX-MANUAL', $content);
        $this->assertStringNotContainsString('TRX-OLD-PAID', $content);
        $this->assertStringContainsString('TOTAL (7 hari terakhir)', $content);
        $this->assertStringContainsString(',130000', $content);

        $excel = $this->actingAs($owner)->get('/api/admin/report/export-excel?period=7');
        $excel->assertStatus(200);
        $this->assertStringContainsString('laporan-rexar-7-', (string) $excel->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.xlsx', (string) $excel->headers->get('Content-Disposition'));
        $book = $this->readXlsxResponse($excel);

        $summary = $book->getSheetByName('Ringkasan');
        $transactions = $book->getSheetByName('Transaksi');
        $this->assertNotNull($summary);
        $this->assertNotNull($transactions);

        // Ringkasan: KPI, komposisi layanan, status, dan metode pembayaran.
        $this->assertSame(130000, (int) $summary->getCell('A8')->getValue());
        $this->assertSame(23400, (int) $summary->getCell('B8')->getValue());
        $this->assertSame(65000, (int) $summary->getCell('C8')->getValue());
        $this->assertSame(2, (int) $summary->getCell('D8')->getValue());
        $this->assertSame(100000, (int) $summary->getCell('F8')->getValue());
        $this->assertSame('Total', $summary->getCell('A16')->getValue());
        $this->assertSame(130000, (int) $summary->getCell('C16')->getValue());
        $this->assertSame(2, (int) $summary->getCell('E13')->getValue());
        $this->assertSame(1, (int) $summary->getCell('E14')->getValue());
        $this->assertSame('Midtrans', $summary->getCell('D22')->getValue());
        $this->assertSame(100000, (int) $summary->getCell('F22')->getValue());

        // Transaksi: hanya transaksi selesai periode 7 hari, urut tanggal efektif naik.
        $this->assertSame('Kode', $transactions->getCell('A3')->getValue());
        $this->assertSame('Total', $transactions->getCell('J3')->getValue());
        $this->assertSame('TRX-MANUAL', $transactions->getCell('A4')->getValue());
        $this->assertSame('TRX-LATE-PAID', $transactions->getCell('A5')->getValue());
        $this->assertSame(100000, (int) $transactions->getCell('J5')->getValue());
        $this->assertSame('TOTAL (7 hari terakhir)', $transactions->getCell('A6')->getValue());
        $this->assertSame(130000, (int) $transactions->getCell('J6')->getValue());
        $this->assertNull($transactions->getCell('A7')->getValue());
        $this->assertStringContainsString('DD/MM/YYYY', $transactions->getStyle('B4')->getNumberFormat()->getFormatCode());
        $this->assertSame('081234567890', $transactions->getCell('E4')->getValue());
    }

    public function test_login_register_and_google_demo_auth_flow(): void
    {
        // Register new member
        $reg = $this->postJson('/register', [
            'name' => 'Budi Santoso',
            'username' => 'budi_test',
            'phone' => '081299998888',
            'password' => 'secret123',
        ]);
        $reg->assertStatus(201)->assertJsonPath('user.role', 'MEMBER');
        $this->assertAuthenticated();

        $this->postJson('/logout')->assertStatus(200);
        $this->assertGuest();

        // Login as owner
        $login = $this->postJson('/login', [
            'username' => 'owner',
            'password' => 'owner123',
        ]);
        $login->assertStatus(200)->assertJsonPath('user.role', 'OWNER');

        $this->postJson('/logout')->assertStatus(200);

        // Google demo login
        $google = $this->postJson('/auth/google-demo', [
            'name' => 'Tester Google',
            'email' => 'tester.google@gmail.com',
        ]);
        $google->assertStatus(200)->assertJsonPath('user.provider', 'google');
    }

    public function test_topup_order_computes_server_price_applies_voucher_and_accepts_proof(): void
    {
        $game = Game::where('slug', 'mlbb')->firstOrFail();
        $item = $game->items()->where('name', '257 Diamonds')->firstOrFail();
        $payment = PaymentMethod::where('slug', 'bca')->firstOrFail();

        Http::fake([
            'https://api.isan.eu.org/nickname/ml*' => Http::response([
                'success' => true,
                'game' => 'Mobile Legends: Bang Bang',
                'id' => 12345678,
                'server' => 2001,
                'name' => 'REXAR_GamerPro',
            ], 200),
        ]);

        // Verify game ID
        $this->postJson('/api/verify-game-id', [
            'game_id' => 'mlbb',
            'user_id' => '12345678',
            'zone_id' => '2001',
        ])->assertStatus(200)
            ->assertJsonPath('valid', true)
            ->assertJsonPath('nickname', 'REXAR_GamerPro');

        // Create topup order with REXAR2K voucher (Rp 2.000 discount) and BCA fee (Rp 1.000)
        $res = $this->postJson('/api/orders/topup', [
            'game_slug' => 'mlbb',
            'item_id' => $item->id,
            'user_id' => '12345678',
            'zone_id' => '2001',
            'nickname' => 'REXAR_GamerPro',
            'phone' => '81234567890',
            'payment_id' => $payment->id,
            'voucher_code' => 'REXAR2K',
        ]);

        $expectedTotal = $item->price + $payment->fee - 2000;
        $res->assertStatus(201)
            ->assertJsonPath('order.total', $expectedTotal)
            ->assertJsonPath('order.discount', 2000)
            ->assertJsonPath('order.status', 'PENDING');

        $orderCode = $res->json('order.orderId');

        // Lookup invoice
        $this->getJson("/api/orders/{$orderCode}")
            ->assertStatus(200)
            ->assertJsonPath('order.orderId', $orderCode);

        // Submit payment proof
        $this->postJson("/api/orders/{$orderCode}/proof", [
            'proof_code' => 'BCA-TEST-998877',
        ])->assertStatus(200)->assertJsonPath('order.proofCode', 'BCA-TEST-998877');

        // Duplicate proof on another order should be rejected
        $order2 = Order::where('order_code', 'TRX-JOKI-1043')->firstOrFail();
        $this->postJson("/api/orders/{$order2->order_code}/proof", [
            'proof_code' => 'BCA-TEST-998877',
        ])->assertStatus(422);
    }

    public function test_verify_game_id_calls_nickname_api_and_decodes_nickname(): void
    {
        Http::fake([
            'https://api.isan.eu.org/nickname/ml*' => Http::response([
                'success' => true,
                'game' => 'Mobile Legends: Bang Bang',
                'id' => 1007909047,
                'server' => 13044,
                'name' => 'Double%20BP%20Card%201%20Day',
                'country' => 'Indonesia',
            ]),
            'https://api.isan.eu.org/nickname/valo*' => Http::response([
                'success' => true,
                'game' => 'VALORANT',
                'id' => 'REXAR#ID01',
                'name' => 'REXAR',
            ]),
            'https://api.isan.eu.org/nickname/gi*' => Http::response([
                'success' => true,
                'game' => 'Genshin Impact',
                'id' => 812345678,
                'server' => 'Asia',
                'name' => 'Traveler%20ID',
            ]),
        ]);

        $this->postJson('/api/verify-game-id', [
            'game_id' => 'mlbb',
            'user_id' => '1007909047',
            'zone_id' => '13044',
        ])->assertStatus(200)
            ->assertJsonPath('valid', true)
            ->assertJsonPath('nickname', 'Double BP Card 1 Day')
            ->assertJsonPath('server', 13044)
            ->assertJsonPath('country', 'Indonesia');

        Http::assertSent(function ($request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return str_starts_with($request->url(), 'https://api.isan.eu.org/nickname/ml?')
                && ($query['id'] ?? null) === '1007909047'
                && ($query['server'] ?? null) === '13044'
                && ($query['decode'] ?? null) === 'false';
        });

        // Valorant Riot ID (tanda # tetap terkirim dengan benar)
        $this->postJson('/api/verify-game-id', [
            'game_id' => 'valorant',
            'user_id' => 'REXAR#ID01',
        ])->assertStatus(200)->assertJsonPath('nickname', 'REXAR');

        Http::assertSent(function ($request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return str_starts_with($request->url(), 'https://api.isan.eu.org/nickname/valo?')
                && ($query['id'] ?? null) === 'REXAR#ID01';
        });

        // Genshin Impact (server/zone tidak dikirim ke endpoint /gi)
        $this->postJson('/api/verify-game-id', [
            'game_id' => 'genshin',
            'user_id' => '812345678',
            'zone_id' => 'Asia',
        ])->assertStatus(200)->assertJsonPath('nickname', 'Traveler ID');

        Http::assertSent(function ($request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return str_starts_with($request->url(), 'https://api.isan.eu.org/nickname/gi?')
                && ! isset($query['server']);
        });
    }

    public function test_verify_game_id_handles_invalid_unsupported_and_api_errors(): void
    {
        Http::fake([
            'https://api.isan.eu.org/nickname/ff*' => Http::response([
                'success' => true,
                'game' => 'Garena Free Fire',
                'id' => 123,
            ]),
            'https://api.isan.eu.org/nickname/gi*' => Http::response([
                'success' => false,
                'message' => 'Not found',
            ], 404),
            'https://api.isan.eu.org/nickname/codm*' => Http::response('', 500),
        ]);

        // API Free Fire mengembalikan success tanpa name -> dianggap tidak ditemukan
        $this->postJson('/api/verify-game-id', [
            'game_id' => 'ff',
            'user_id' => '123',
        ])->assertStatus(422)->assertJsonPath('valid', false);

        // 404 dari API -> ID tidak ditemukan
        $this->postJson('/api/verify-game-id', [
            'game_id' => 'genshin',
            'user_id' => '600000000',
            'zone_id' => 'Asia',
        ])->assertStatus(422)->assertJsonPath('valid', false);

        // API error 5xx -> layanan tidak tersedia
        $this->postJson('/api/verify-game-id', [
            'game_id' => 'codm',
            'user_id' => '243402956362890880',
        ])->assertStatus(502)->assertJsonPath('valid', false);

        // ID non numerik ditolak sebelum memanggil API
        $this->postJson('/api/verify-game-id', [
            'game_id' => 'mlbb',
            'user_id' => 'abc',
            'zone_id' => '2001',
        ])->assertStatus(422)->assertJsonPath('message', 'User ID harus berupa angka.');
    }

    public function test_verify_game_id_skips_api_for_unsupported_games(): void
    {
        Http::fake();

        $this->postJson('/api/verify-game-id', [
            'game_id' => 'pubg',
            'user_id' => '5123456789',
        ])->assertStatus(422)
            ->assertJsonPath('valid', false)
            ->assertJsonPath('supported', false);

        Http::assertNothingSent();
    }

    public function test_joki_order_and_marketplace_account_checkout_and_admin_approval(): void
    {
        $joki = JokiItem::where('type', 'eceran')->firstOrFail();
        $payment = PaymentMethod::where('active', true)->firstOrFail();

        $jokiRes = $this->postJson('/api/orders/joki', [
            'joki_item_id' => $joki->id,
            'qty' => 4,
            'login_via' => 'Moonton',
            'game_account_id' => '12345678 (Pro)',
            'account_email' => 'player@gmail.com',
            'account_password' => 'secretpass',
            'heroes' => 'Fanny, Ling',
            'phone' => '081234567890',
            'payment_id' => $payment->id,
        ]);
        $jokiRes->assertStatus(201)
            ->assertJsonPath('order.total', ($joki->price * 4) + $payment->fee);

        // Account checkout (memilih metode pembayaran aktif)
        $account = GameAccount::where('code', '#RX-2085')->firstOrFail();
        $qris = PaymentMethod::where('slug', 'qris')->firstOrFail();
        $accRes = $this->postJson('/api/orders/account', [
            'account_id' => $account->id,
            'buyer_name' => 'Pembeli Test',
            'buyer_phone' => '081234567890',
            'buyer_email' => 'pembeli@gmail.com',
            'payment_id' => $qris->id,
        ]);
        $accRes->assertStatus(201)
            ->assertJsonPath('order.total', $account->price)
            ->assertJsonPath('order.payment', 'QRIS Instan');

        $this->assertEquals('RESERVED', $account->fresh()->status);

        $orderCode = $accRes->json('order.orderId');
        $admin = User::where('username', 'admin')->firstOrFail();

        // Admin approves order -> marks account SOLD automatically
        $this->actingAs($admin)
            ->postJson("/api/admin/orders/{$orderCode}/approve")
            ->assertStatus(200)
            ->assertJsonPath('order.status', 'SELESAI');

        $this->assertEquals('SOLD', $account->fresh()->status);
    }

    public function test_consignment_submission_and_admin_approval_creates_marketplace_listing(): void
    {
        $res = $this->postJson('/api/consignments', [
            'game' => 'Mobile Legends',
            'title' => 'Akun Mythic Glory 300 Skin',
            'price' => 1100000,
            'phone' => '081234567890',
        ]);
        $res->assertStatus(201);

        $consignment = AccountConsignment::latest('id')->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->postJson("/api/admin/consignments/{$consignment->id}/approve")
            ->assertStatus(200)
            ->assertJsonPath('account.status', 'READY');

        $this->assertEquals('APPROVED', $consignment->fresh()->status);
    }

    public function test_admin_crud_for_games_vouchers_and_settings(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        // Create game + item
        $gameRes = $this->actingAs($admin)->postJson('/api/admin/games', [
            'code' => 'AOV',
            'name' => 'Arena of Valor',
            'publisher' => 'Garena',
            'category' => 'moba',
            'icon' => 'fa-gamepad',
        ]);
        $gameRes->assertStatus(201);
        $slug = $gameRes->json('game.id');

        $this->actingAs($admin)->postJson("/api/admin/games/{$slug}/items", [
            'name' => '100 Vouchers',
            'price' => 25000,
        ])->assertStatus(201);

        // Create voucher and test it
        $this->actingAs($admin)->postJson('/api/admin/vouchers', [
            'code' => 'PROMO20',
            'type' => 'percent',
            'value' => 20,
            'min_amount' => 10000,
            'active' => true,
        ])->assertStatus(201);

        $this->assertTrue(Voucher::where('code', 'PROMO20')->exists());

        // Toggle maintenance mode and verify checkout blocks
        $this->actingAs($admin)->putJson('/api/admin/settings', [
            'name' => 'REXAR STORE',
            'maintenance' => true,
        ])->assertStatus(200);

        $mlbb = Game::where('slug', 'mlbb')->firstOrFail();
        $item = $mlbb->items()->firstOrFail();
        $pay = PaymentMethod::where('active', true)->firstOrFail();

        $this->postJson('/api/orders/topup', [
            'game_slug' => 'mlbb',
            'item_id' => $item->id,
            'user_id' => '12345678',
            'zone_id' => '2001',
            'phone' => '081234567890',
            'payment_id' => $pay->id,
        ])->assertStatus(503);
    }

    public function test_topup_checkout_verifies_nickname_on_server_and_rejects_invalid_id(): void
    {
        $game = Game::where('slug', 'mlbb')->firstOrFail();
        $item = $game->items()->firstOrFail();
        $payment = PaymentMethod::where('slug', 'qris')->firstOrFail();

        Http::fake([
            'https://api.isan.eu.org/nickname/ml*' => Http::sequence()
                ->push([
                    'success' => true,
                    'game' => 'Mobile Legends: Bang Bang',
                    'id' => 12345678,
                    'server' => 2001,
                    'name' => 'ServerVerifiedNick',
                ], 200)
                ->push(['success' => false, 'message' => 'Not found'], 404),
        ]);

        // Nickname dari client diabaikan; server memakai hasil verifikasi API.
        $res = $this->postJson('/api/orders/topup', [
            'game_slug' => 'mlbb',
            'item_id' => $item->id,
            'user_id' => '12345678',
            'zone_id' => '2001',
            'nickname' => 'NICK_PALSU_DARI_CLIENT',
            'phone' => '081234567890',
            'payment_id' => $payment->id,
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('order.target', '12345678 (2001) ServerVerifiedNick');
        $this->assertStringNotContainsString('NICK_PALSU_DARI_CLIENT', $res->getContent());

        // ID tidak ditemukan di API -> checkout ditolak dan tidak membuat order.
        $orderCountBefore = Order::count();
        $this->postJson('/api/orders/topup', [
            'game_slug' => 'mlbb',
            'item_id' => $item->id,
            'user_id' => '99999999',
            'zone_id' => '2001',
            'nickname' => 'NICK_PALSU_DARI_CLIENT',
            'phone' => '081234567890',
            'payment_id' => $payment->id,
        ])->assertStatus(422)->assertJsonPath('valid', false);

        $this->assertEquals($orderCountBefore, Order::count());
    }

    public function test_unsupported_game_topup_can_still_checkout_without_nickname_api(): void
    {
        Http::fake();

        $game = Game::where('slug', 'pubg')->firstOrFail();
        $item = $game->items()->firstOrFail();
        $payment = PaymentMethod::where('slug', 'qris')->firstOrFail();

        $this->postJson('/api/orders/topup', [
            'game_slug' => 'pubg',
            'item_id' => $item->id,
            'user_id' => '5123456789',
            'phone' => '081234567890',
            'payment_id' => $payment->id,
        ])->assertStatus(201)
            ->assertJsonPath('order.target', '5123456789 (Belum diverifikasi)');

        Http::assertNothingSent();
    }

    public function test_joki_password_is_encrypted_and_only_exposed_to_admin(): void
    {
        $joki = JokiItem::where('type', 'eceran')->firstOrFail();
        $payment = PaymentMethod::where('active', true)->firstOrFail();
        $plainPassword = 'RahasiaJoki123!';

        $res = $this->postJson('/api/orders/joki', [
            'joki_item_id' => $joki->id,
            'qty' => 3,
            'login_via' => 'Moonton',
            'game_account_id' => '12345678 (Pro)',
            'account_email' => 'player@gmail.com',
            'account_password' => $plainPassword,
            'heroes' => 'Fanny, Ling',
            'phone' => '081234567890',
            'payment_id' => $payment->id,
        ]);

        $res->assertStatus(201);
        $this->assertStringNotContainsString($plainPassword, $res->getContent());

        $order = Order::latest('id')->firstOrFail();

        // Tersimpan terenkripsi di kolom database, bukan plaintext.
        $rawValue = DB::table('orders')->where('id', $order->id)->value('account_password');
        $this->assertNotEmpty($rawValue);
        $this->assertStringNotContainsString($plainPassword, (string) $rawValue);
        $this->assertNotEquals($plainPassword, $rawValue);

        // Cast model mendekripsi password untuk kebutuhan internal/admin.
        $this->assertSame($plainPassword, $order->account_password);

        // Storefront (bootstrap & lookup) tidak pernah membocorkan password.
        $storefront = $this->getJson('/api/storefront/bootstrap');
        $this->assertStringNotContainsString($plainPassword, $storefront->getContent());

        $lookup = $this->getJson("/api/orders/{$order->order_code}");
        $lookup->assertStatus(200)->assertJsonMissingPath('order.accountPassword');
        $this->assertStringNotContainsString($plainPassword, $lookup->getContent());

        // Admin melihat password terdekripsi di bootstrap panel admin.
        $admin = User::where('username', 'admin')->firstOrFail();
        $adminBoot = $this->actingAs($admin)->getJson('/api/admin/bootstrap');
        $adminBoot->assertStatus(200);
        $adminOrders = collect($adminBoot->json('orders'));
        $adminOrder = $adminOrders->firstWhere('id', $order->order_code);
        $this->assertNotNull($adminOrder);
        $this->assertSame($plainPassword, $adminOrder['accountPassword']);
    }

    public function test_account_checkout_reserves_stock_and_releases_on_reject_or_expiry(): void
    {
        $account = GameAccount::where('code', '#RX-2074')->firstOrFail();
        $bca = PaymentMethod::where('slug', 'bca')->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        $payload = [
            'account_id' => $account->id,
            'buyer_name' => 'Pembeli Satu',
            'buyer_phone' => '081234567890',
            'buyer_email' => 'pembeli.satu@gmail.com',
            'payment_id' => $bca->id,
        ];

        // Checkout memakai metode pembayaran pilihan + biaya admin.
        $first = $this->postJson('/api/orders/account', $payload);
        $first->assertStatus(201)
            ->assertJsonPath('order.payment', 'BCA Virtual Account')
            ->assertJsonPath('order.fee', 1000)
            ->assertJsonPath('order.total', $account->price + 1000);
        $this->assertStringContainsString('1234567890', (string) $first->json('order.paymentAccount'));
        $this->assertEquals('RESERVED', $account->fresh()->status);

        // Pembeli lain tidak bisa checkout akun yang sama selama masih dipesan.
        $second = $this->postJson('/api/orders/account', array_merge($payload, [
            'buyer_name' => 'Pembeli Dua',
            'buyer_email' => 'pembeli.dua@gmail.com',
        ]));
        $second->assertStatus(422);
        $this->assertEquals(1, Order::where('game_account_id', $account->id)->count());

        // Admin menolak -> reservasi dilepas, akun kembali READY.
        $firstCode = $first->json('order.orderId');
        $this->actingAs($admin)
            ->postJson("/api/admin/orders/{$firstCode}/reject")
            ->assertStatus(200)
            ->assertJsonPath('order.status', 'DITOLAK');
        $this->assertEquals('READY', $account->fresh()->status);

        // Checkout ulang lalu lewat batas waktu 15 menit -> kedaluwarsa & stok dilepas.
        $recheckout = $this->postJson('/api/orders/account', $payload);
        $recheckout->assertStatus(201);
        $secondCode = $recheckout->json('order.orderId');
        $this->assertEquals('RESERVED', $account->fresh()->status);

        $this->travel(16)->minutes();

        $this->getJson("/api/orders/{$secondCode}")
            ->assertStatus(200)
            ->assertJsonPath('order.status', 'KEDALUWARSA');
        $this->assertEquals('READY', $account->fresh()->status);

        // Bukti tidak bisa dikirim & order kedaluwarsa tidak bisa di-approve.
        $this->postJson("/api/orders/{$secondCode}/proof", [
            'proof_code' => 'BCA-LATE-001',
        ])->assertStatus(422);

        $this->actingAs($admin)
            ->postJson("/api/admin/orders/{$secondCode}/approve")
            ->assertStatus(422);
        $this->assertEquals('KEDALUWARSA', Order::where('order_code', $secondCode)->firstOrFail()->status);

        // Checkout lagi setelah stok dilepas, lalu admin setujui -> akun SOLD.
        $this->travelBack();
        $third = $this->postJson('/api/orders/account', $payload);
        $third->assertStatus(201);
        $thirdCode = $third->json('order.orderId');

        $this->actingAs($admin)
            ->postJson("/api/admin/orders/{$thirdCode}/approve")
            ->assertStatus(200)
            ->assertJsonPath('order.status', 'SELESAI');
        $this->assertEquals('SOLD', $account->fresh()->status);
    }

    public function test_orders_expire_command_only_expires_unpaid_orders(): void
    {
        $game = Game::where('slug', 'mlbb')->firstOrFail();
        $item = $game->items()->firstOrFail();
        $payment = PaymentMethod::where('slug', 'qris')->firstOrFail();

        Http::fake([
            'https://api.isan.eu.org/nickname/ml*' => Http::response([
                'success' => true,
                'name' => 'Tester',
            ], 200),
        ]);

        $payload = [
            'game_slug' => 'mlbb',
            'item_id' => $item->id,
            'user_id' => '12345678',
            'zone_id' => '2001',
            'phone' => '081234567890',
            'payment_id' => $payment->id,
        ];

        $unpaidCode = $this->postJson('/api/orders/topup', $payload)->assertStatus(201)->json('order.orderId');
        $paidCode = $this->postJson('/api/orders/topup', $payload)->assertStatus(201)->json('order.orderId');

        $this->postJson("/api/orders/{$paidCode}/proof", [
            'proof_code' => 'QRIS-SUDDIB-001',
        ])->assertStatus(200);

        $this->travel(16)->minutes();
        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertEquals('KEDALUWARSA', Order::where('order_code', $unpaidCode)->firstOrFail()->status);
        // Order yang sudah mengirim bukti tetap menunggu verifikasi admin.
        $this->assertEquals('PENDING', Order::where('order_code', $paidCode)->firstOrFail()->status);
    }

    public function test_invoice_data_is_private_to_owner_or_session(): void
    {
        // Pengunjung baru tanpa sesi tidak melihat invoice terakhir siapa pun.
        $this->getJson('/api/storefront/bootstrap')
            ->assertStatus(200)
            ->assertJsonPath('defaultInvoice', null);

        $game = Game::where('slug', 'mlbb')->firstOrFail();
        $item = $game->items()->firstOrFail();
        $payment = PaymentMethod::where('slug', 'qris')->firstOrFail();

        Http::fake([
            'https://api.isan.eu.org/nickname/ml*' => Http::response([
                'success' => true,
                'name' => 'Tester',
            ], 200),
        ]);

        $created = $this->postJson('/api/orders/topup', [
            'game_slug' => 'mlbb',
            'item_id' => $item->id,
            'user_id' => '12345678',
            'zone_id' => '2001',
            'phone' => '081234567890',
            'payment_id' => $payment->id,
        ])->assertStatus(201);
        $code = $created->json('order.orderId');

        // Pembuat order di sesi yang sama melihat invoice-nya sebagai default.
        $sameSession = $this->getJson('/api/storefront/bootstrap');
        $sameSession->assertJsonPath('defaultInvoice.orderId', $code);

        // Kode order baru memakai suffix acak 6 karakter (tidak mudah ditebak).
        $this->assertMatchesRegularExpression('/^TRX-\d{8}-[A-Z2-9]{6}$/', $code);

        // Pengunjung lain (sesi dikosongkan) tidak mendapat default invoice.
        $this->flushSession();
        $this->getJson('/api/storefront/bootstrap')
            ->assertJsonPath('defaultInvoice', null);

        // Lookup publik tanpa sesi tidak membocorkan nama, telepon, atau email.
        $account = GameAccount::where('code', '#RX-2085')->firstOrFail();
        $member = User::where('username', 'desta')->firstOrFail();
        $accOrder = $this->actingAs($member)->postJson('/api/orders/account', [
            'account_id' => $account->id,
            'buyer_name' => 'Desta Erlangga',
            'buyer_phone' => '081234567890',
            'buyer_email' => 'desta.rahasia@gmail.com',
            'payment_id' => $payment->id,
        ])->assertStatus(201);
        $accCode = $accOrder->json('order.orderId');

        // Halaman invoice dengan kode asing tidak membawa default invoice sesi lain.
        auth()->logout();
        $this->flushSession();
        $page = $this->get("/invoice/{$code}");
        $page->assertStatus(200);
        $this->assertStringNotContainsString('"defaultInvoice":{', $page->getContent());

        $publicLookup = $this->getJson("/api/orders/{$accCode}");
        $publicLookup->assertStatus(200)
            ->assertJsonMissingPath('order.customer')
            ->assertJsonMissingPath('order.phone');
        $this->assertStringNotContainsString('desta.rahasia@gmail.com', $publicLookup->getContent());
        $this->assertStringNotContainsString('Desta Erlangga', $publicLookup->getContent());

        // Pemilik order (login) tetap melihat data lengkapnya.
        $this->actingAs($member)
            ->getJson("/api/orders/{$accCode}")
            ->assertStatus(200)
            ->assertJsonPath('order.customer', 'Desta Erlangga')
            ->assertJsonPath('order.phone', '081234567890');
        $this->assertStringContainsString('desta.rahasia@gmail.com', $this->actingAs($member)->getJson("/api/orders/{$accCode}")->getContent());

        // Member yang login mendapat invoice terakhir miliknya sendiri sebagai default.
        $this->actingAs($member)
            ->getJson('/api/storefront/bootstrap')
            ->assertJsonPath('defaultInvoice.orderId', $accCode);
    }

    public function test_maintenance_mode_blocks_consignments_and_orders(): void
    {
        StoreSetting::current()->update(['maintenance' => true]);

        $this->postJson('/api/consignments', [
            'game' => 'Mobile Legends',
            'title' => 'Akun Mythic Glory 300 Skin',
            'price' => 1100000,
            'phone' => '081234567890',
        ])->assertStatus(503);
    }

    public function test_storefront_admin_nav_menu_is_hidden_for_guest_and_member(): void
    {
        // Tamu tidak melihat menu Admin di navbar desktop maupun mobile.
        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('id="btn-admin-header"', false)
            ->assertDontSee('id="mob-admin"', false);

        // Member juga tidak melihat menu Admin.
        $member = User::where('username', 'desta')->firstOrFail();
        $this->actingAs($member)->get('/')
            ->assertStatus(200)
            ->assertDontSee('id="btn-admin-header"', false)
            ->assertDontSee('id="mob-admin"', false);

        // Admin/Owner tetap melihat shortcut menuju panel admin.
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)->get('/')
            ->assertStatus(200)
            ->assertSee('id="btn-admin-header"', false)
            ->assertSee('id="mob-admin"', false);
    }

    public function test_member_can_update_profile_with_unique_username(): void
    {
        // Guest tidak boleh mengubah profil.
        $this->putJson('/api/account/profile', ['name' => 'Guest'])->assertStatus(401);

        $member = User::where('username', 'desta')->firstOrFail();

        $res = $this->actingAs($member)->putJson('/api/account/profile', [
            'name' => 'Desta Update',
            'username' => 'desta_update',
            'email' => 'desta.update@gmail.com',
            'phone' => '6281234567890',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('user.name', 'Desta Update')
            ->assertJsonPath('user.username', 'desta_update')
            ->assertJsonPath('user.email', 'desta.update@gmail.com')
            ->assertJsonPath('user.phone', '081234567890');

        $fresh = $member->fresh();
        $this->assertSame('Desta Update', $fresh->name);
        $this->assertSame('desta_update', $fresh->username);
        $this->assertSame('081234567890', $fresh->phone);

        // Username yang sudah dipakai akun lain ditolak.
        $this->actingAs($fresh)->putJson('/api/account/profile', [
            'name' => 'Desta Update',
            'username' => 'admin',
            'email' => 'desta.update@gmail.com',
            'phone' => '081234567890',
        ])->assertStatus(422)->assertJsonValidationErrors('username');

        // Bootstrap storefront memakai data profil terbaru.
        $this->actingAs($fresh)->getJson('/api/storefront/bootstrap')
            ->assertJsonPath('currentUser.username', 'desta_update')
            ->assertJsonPath('currentUser.name', 'Desta Update');
    }

    public function test_member_can_change_password_with_current_password(): void
    {
        $member = User::where('username', 'desta')->firstOrFail();

        // Password saat ini salah -> ditolak.
        $this->actingAs($member)->putJson('/api/account/password', [
            'current_password' => 'salah123',
            'password' => 'baruSekali123',
            'password_confirmation' => 'baruSekali123',
        ])->assertStatus(422)->assertJsonPath('message', 'Password saat ini salah.');

        // Password saat ini benar -> berhasil.
        $this->actingAs($member)->putJson('/api/account/password', [
            'current_password' => '123456',
            'password' => 'baruSekali123',
            'password_confirmation' => 'baruSekali123',
        ])->assertStatus(200)->assertJsonPath('message', 'Password berhasil diganti.');

        $this->assertTrue(Hash::check('baruSekali123', $member->fresh()->password));

        // Login dengan password lama gagal, password baru berhasil.
        $this->postJson('/logout')->assertStatus(200);
        $this->postJson('/login', [
            'username' => 'desta',
            'password' => '123456',
        ])->assertStatus(422);
        $this->postJson('/login', [
            'username' => 'desta',
            'password' => 'baruSekali123',
        ])->assertStatus(200);
    }

    public function test_google_member_can_set_password_without_current_password(): void
    {
        $this->postJson('/auth/google-demo', [
            'name' => 'Google Member',
            'email' => 'google.member@gmail.com',
        ])->assertStatus(200);

        $user = User::where('email', 'google.member@gmail.com')->firstOrFail();
        $this->assertSame('google', $user->provider);

        $this->actingAs($user)->putJson('/api/account/password', [
            'password' => 'googlePass123',
            'password_confirmation' => 'googlePass123',
        ])->assertStatus(200);

        $this->assertTrue(Hash::check('googlePass123', $user->fresh()->password));
    }

    public function test_forgot_password_reset_flow_works_and_token_is_single_use(): void
    {
        // Akun tidak dikenal tetap mendapat respons generik tanpa tautan.
        $this->postJson('/forgot-password', ['identifier' => 'tidak_ada'])
            ->assertStatus(200)
            ->assertJsonMissingPath('reset_url');

        // Minta tautan reset untuk akun yang ada (mode lokal mengembalikan URL).
        $res = $this->postJson('/forgot-password', ['identifier' => 'desta'])
            ->assertStatus(200);
        $resetUrl = $res->json('reset_url');
        $this->assertNotEmpty($resetUrl);
        $this->assertStringContainsString('/reset-password/', $resetUrl);

        $path = (string) parse_url($resetUrl, PHP_URL_PATH);
        $token = basename($path);
        parse_str((string) parse_url($resetUrl, PHP_URL_QUERY), $query);
        $identifier = $query['user'] ?? 'desta';

        // Halaman reset dapat dibuka.
        $this->get("/reset-password/{$token}?user={$identifier}")
            ->assertStatus(200)
            ->assertSee('Atur Ulang Password');

        // Token salah ditolak.
        $this->postJson('/reset-password', [
            'token' => 'token_palsu',
            'identifier' => $identifier,
            'password' => 'ResetPassword123',
            'password_confirmation' => 'ResetPassword123',
        ])->assertStatus(422);

        // Token benar mengganti password.
        $this->postJson('/reset-password', [
            'token' => $token,
            'identifier' => $identifier,
            'password' => 'ResetPassword123',
            'password_confirmation' => 'ResetPassword123',
        ])->assertStatus(200)->assertJsonPath('redirect', route('login'));

        $member = User::where('username', 'desta')->firstOrFail();
        $this->assertTrue(Hash::check('ResetPassword123', $member->password));

        // Token tidak bisa dipakai dua kali.
        $this->postJson('/reset-password', [
            'token' => $token,
            'identifier' => $identifier,
            'password' => 'ResetLagi12345',
            'password_confirmation' => 'ResetLagi12345',
        ])->assertStatus(422);

        // Password lama tidak berlaku lagi, password baru bisa dipakai login.
        $this->postJson('/login', [
            'username' => 'desta',
            'password' => '123456',
        ])->assertStatus(422);
        $this->postJson('/login', [
            'username' => 'desta',
            'password' => 'ResetPassword123',
        ])->assertStatus(200);
    }

    private function enableMidtrans(): void
    {
        config([
            'services.midtrans.server_key' => 'SB-Mid-server-TESTKEY',
            'services.midtrans.client_key' => 'SB-Mid-client-TESTKEY',
            'services.midtrans.is_production' => false,
            'services.midtrans.snap_base_url' => 'https://app.sandbox.midtrans.com',
            'services.midtrans.api_base_url' => 'https://api.sandbox.midtrans.com',
        ]);
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function createMidtransTopup(): array
    {
        $game = Game::where('slug', 'mlbb')->firstOrFail();
        $item = $game->items()->where('name', '257 Diamonds')->firstOrFail();
        $payment = PaymentMethod::where('slug', 'qris')->firstOrFail();

        $res = $this->postJson('/api/orders/topup', [
            'game_slug' => 'mlbb',
            'item_id' => $item->id,
            'user_id' => '12345678',
            'zone_id' => '2001',
            'phone' => '081234567890',
            'payment_id' => $payment->id,
        ])->assertStatus(201);

        return [$res->json('order.orderId'), (int) $res->json('order.total')];
    }

    public function test_midtrans_checkout_creates_snap_transaction_and_hides_token_from_public_lookup(): void
    {
        $this->enableMidtrans();

        Http::fake([
            'https://api.isan.eu.org/nickname/ml*' => Http::response([
                'success' => true,
                'name' => 'Tester Midtrans',
            ], 200),
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-abc123',
            ], 201),
        ]);

        [$code, $total] = $this->createMidtransTopup();

        $this->getJson("/api/orders/{$code}")
            ->assertStatus(200)
            ->assertJsonPath('order.paymentGateway', 'midtrans')
            ->assertJsonPath('order.paymentStatus', 'PENDING')
            ->assertJsonPath('order.snapToken', 'snap-token-abc123')
            ->assertJsonPath('order.paymentUrl', 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-abc123');

        Http::assertSent(function ($request) use ($code, $total) {
            if ($request->url() !== 'https://app.sandbox.midtrans.com/snap/v1/transactions') {
                return false;
            }

            $data = $request->data();

            return ($data['transaction_details']['order_id'] ?? null) === $code
                && ($data['transaction_details']['gross_amount'] ?? null) === $total
                && ($data['enabled_payments'] ?? null) === ['other_qris']
                && ($data['expiry']['duration'] ?? null) === 15
                && ($data['callbacks']['finish'] ?? null) === route('invoice.show', ['orderCode' => $code]);
        });

        $order = Order::where('order_code', $code)->firstOrFail();
        $this->assertSame('midtrans', $order->payment_gateway);
        $this->assertSame('snap-token-abc123', $order->snap_token);

        // Konfigurasi Midtrans ikut dikirim ke storefront saat key terisi.
        $this->getJson('/api/storefront/bootstrap')
            ->assertStatus(200)
            ->assertJsonPath('midtrans.enabled', true)
            ->assertJsonPath('midtrans.clientKey', 'SB-Mid-client-TESTKEY');

        // Bukti transfer manual tidak boleh dipakai untuk order Midtrans.
        $this->postJson("/api/orders/{$code}/proof", ['proof_code' => 'MANUAL-1234'])
            ->assertStatus(422);

        // Lookup publik tanpa sesi tidak membocorkan Snap token maupun URL bayar.
        $this->flushSession();
        $this->getJson("/api/orders/{$code}")
            ->assertStatus(200)
            ->assertJsonPath('order.paymentGateway', 'midtrans')
            ->assertJsonPath('order.paymentStatus', 'PENDING')
            ->assertJsonMissingPath('order.snapToken')
            ->assertJsonMissingPath('order.paymentUrl');
    }

    public function test_midtrans_webhook_and_status_sync_update_order_state(): void
    {
        $this->enableMidtrans();

        Http::fake([
            'https://api.isan.eu.org/nickname/ml*' => Http::response([
                'success' => true,
                'name' => 'Tester Webhook',
            ], 200),
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-wh',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-wh',
            ], 201),
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'transaction_id' => 'txn-from-sync-001',
                'gross_amount' => '1.00',
            ], 200),
        ]);

        [$code, $total] = $this->createMidtransTopup();
        $gross = number_format($total, 2, '.', '');

        // Order Midtrans yang belum lunas tidak bisa disetujui/ditandai selesai paksa.
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)->postJson("/api/admin/orders/{$code}/approve")->assertStatus(422);
        $this->actingAs($admin)->patchJson("/api/admin/orders/{$code}/status", ['status' => 'SELESAI'])->assertStatus(422);
        $this->assertSame('PENDING', Order::where('order_code', $code)->firstOrFail()->status);

        $payload = function (string $status, string $orderId, string $grossAmount, string $statusCode = '200'): array {
            $data = [
                'order_id' => $orderId,
                'status_code' => $statusCode,
                'gross_amount' => $grossAmount,
                'transaction_status' => $status,
                'fraud_status' => 'accept',
                'transaction_id' => 'txn-webhook-001',
                'payment_type' => 'qris',
            ];
            $data['signature_key'] = hash(
                'sha512',
                $orderId . $statusCode . $grossAmount . 'SB-Mid-server-TESTKEY'
            );

            return $data;
        };

        // Signature salah ditolak.
        $bad = $payload('settlement', $code, $gross);
        $bad['signature_key'] = 'palsu';
        $this->postJson('/api/midtrans/notification', $bad)->assertStatus(403);
        $this->assertSame('PENDING', Order::where('order_code', $code)->firstOrFail()->status);

        // Nominal yang tidak sesuai ditolak.
        $wrongAmount = $payload('settlement', $code, number_format($total + 1000, 2, '.', ''));
        $this->postJson('/api/midtrans/notification', $wrongAmount)->assertStatus(422);

        // Settlement valid -> Top Up otomatis selesai dan tercatat lunas.
        $settle = $payload('settlement', $code, $gross);
        $this->postJson('/api/midtrans/notification', $settle)
            ->assertStatus(200)
            ->assertJsonPath('paymentStatus', 'PAID')
            ->assertJsonPath('orderStatus', 'SELESAI');

        $order = Order::where('order_code', $code)->firstOrFail();
        $this->assertSame('PAID', $order->payment_status);
        $this->assertSame('SELESAI', $order->status);
        $this->assertSame('txn-webhook-001', $order->payment_reference);
        $this->assertNotNull($order->paid_at);

        // Webhook ulang tetap idempoten dan tidak mengubah status kembali.
        $this->postJson('/api/midtrans/notification', $settle)
            ->assertStatus(200)
            ->assertJsonPath('orderStatus', 'SELESAI');
        $this->assertSame('SELESAI', Order::where('order_code', $code)->firstOrFail()->status);

        // Sinkronisasi status manual lewat endpoint toko -> Top Up juga otomatis SELESAI.
        [$syncCode] = $this->createMidtransTopup();
        $this->postJson("/api/orders/{$syncCode}/midtrans/sync")
            ->assertStatus(200)
            ->assertJsonPath('order.paymentStatus', 'PAID')
            ->assertJsonPath('order.status', 'SELESAI')
            ->assertJsonPath('order.paymentReference', 'txn-from-sync-001');
    }

    public function test_midtrans_account_reservation_is_released_on_expire_and_sold_when_late_payment_settles(): void
    {
        $this->enableMidtrans();

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-acc',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-acc',
            ], 201),
        ]);

        $account = GameAccount::where('status', 'READY')->orderBy('id')->firstOrFail();
        $payment = PaymentMethod::where('slug', 'bca')->firstOrFail();

        $res = $this->postJson('/api/orders/account', [
            'account_id' => $account->id,
            'buyer_name' => 'Budi Pembeli',
            'buyer_phone' => '081234567890',
            'buyer_email' => 'budi@example.com',
            'payment_id' => $payment->id,
        ])->assertStatus(201)
            ->assertJsonPath('order.paymentGateway', 'midtrans')
            ->assertJsonPath('order.snapToken', 'snap-acc');

        $code = $res->json('order.orderId');
        $gross = number_format((int) $res->json('order.total'), 2, '.', '');
        $this->assertSame('RESERVED', $account->fresh()->status);

        $expire = [
            'order_id' => $code,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'transaction_id' => 'txn-expire-1',
        ];
        $expire['signature_key'] = hash('sha512', $code . '200' . $gross . 'SB-Mid-server-TESTKEY');

        $this->postJson('/api/midtrans/notification', $expire)
            ->assertStatus(200)
            ->assertJsonPath('orderStatus', 'KEDALUWARSA');
        $this->assertSame('EXPIRED', Order::where('order_code', $code)->firstOrFail()->payment_status);
        $this->assertSame('READY', $account->fresh()->status);

        // Pembayaran terlambat masuk setelah order kedaluwarsa.
        $settle = [
            'order_id' => $code,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'txn-late-1',
        ];
        $settle['signature_key'] = hash('sha512', $code . '200' . $gross . 'SB-Mid-server-TESTKEY');

        $this->postJson('/api/midtrans/notification', $settle)
            ->assertStatus(200)
            ->assertJsonPath('paymentStatus', 'PAID')
            ->assertJsonPath('orderStatus', 'SELESAI');
        $this->assertSame('PAID', Order::where('order_code', $code)->firstOrFail()->payment_status);
        $this->assertSame('SOLD', $account->fresh()->status);
    }

    public function test_midtrans_joki_order_stays_diproses_until_admin_completes(): void
    {
        $this->enableMidtrans();

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-joki',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-joki',
            ], 201),
        ]);

        $joki = JokiItem::where('type', 'eceran')->firstOrFail();
        $payment = PaymentMethod::where('slug', 'qris')->firstOrFail();

        $res = $this->postJson('/api/orders/joki', [
            'joki_item_id' => $joki->id,
            'qty' => 2,
            'login_via' => 'Moonton',
            'game_account_id' => '12345678 (Pro)',
            'account_email' => 'player@gmail.com',
            'account_password' => 'secretpass',
            'heroes' => 'Fanny, Ling',
            'phone' => '081234567890',
            'payment_id' => $payment->id,
        ])->assertStatus(201)
            ->assertJsonPath('order.paymentGateway', 'midtrans')
            ->assertJsonPath('order.paymentStatus', 'PENDING');

        $code = $res->json('order.orderId');
        $gross = number_format((int) $res->json('order.total'), 2, '.', '');
        $settle = [
            'order_id' => $code,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'txn-joki-001',
        ];
        $settle['signature_key'] = hash('sha512', $code . '200' . $gross . 'SB-Mid-server-TESTKEY');

        // Jasa Joki tetap DIPROSES setelah pembayaran lunas.
        $this->postJson('/api/midtrans/notification', $settle)
            ->assertStatus(200)
            ->assertJsonPath('paymentStatus', 'PAID')
            ->assertJsonPath('orderStatus', 'DIPROSES');

        $order = Order::where('order_code', $code)->firstOrFail();
        $this->assertSame('PAID', $order->payment_status);
        $this->assertSame('DIPROSES', $order->status);

        // Admin yang menyelesaikan pengerjaan joki.
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)->postJson("/api/admin/orders/{$code}/approve")->assertStatus(200);
        $this->assertSame('SELESAI', $order->fresh()->status);
    }

    public function test_midtrans_snap_failure_rejects_order_and_releases_reserved_account(): void
    {
        $this->enableMidtrans();

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'status_code' => '401',
                'status_message' => 'Access denied due to unauthorized transaction',
                'error_messages' => ['Access denied'],
            ], 401),
        ]);

        $account = GameAccount::where('status', 'READY')->orderBy('id')->firstOrFail();
        $payment = PaymentMethod::where('slug', 'bca')->firstOrFail();

        $this->postJson('/api/orders/account', [
            'account_id' => $account->id,
            'buyer_name' => 'Budi Gagal',
            'buyer_phone' => '081234567890',
            'buyer_email' => 'budi@example.com',
            'payment_id' => $payment->id,
        ])->assertStatus(502);

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('DITOLAK', $order->status);
        $this->assertSame('FAILED', $order->payment_status);
        $this->assertNull($order->snap_token);
        $this->assertSame('READY', $account->fresh()->status);
    }

    public function test_without_midtrans_keys_orders_fall_back_to_manual_payment_flow(): void
    {
        Http::fake();

        $this->getJson('/api/storefront/bootstrap')
            ->assertStatus(200)
            ->assertJsonPath('midtrans.enabled', false);

        $account = GameAccount::where('status', 'READY')->orderBy('id')->firstOrFail();
        $payment = PaymentMethod::where('slug', 'bca')->firstOrFail();

        $this->postJson('/api/orders/account', [
            'account_id' => $account->id,
            'buyer_name' => 'Budi Manual',
            'buyer_phone' => '081234567890',
            'buyer_email' => 'budi@example.com',
            'payment_id' => $payment->id,
        ])->assertStatus(201)
            ->assertJsonPath('order.paymentGateway', null)
            ->assertJsonPath('order.snapToken', null);

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'midtrans'));
    }

    public function test_admin_can_upload_update_and_delete_marketplace_account_screenshots(): void
    {
        Storage::fake('public');
        $admin = User::where('username', 'admin')->firstOrFail();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $file = fn (string $name) => UploadedFile::fake()->createWithContent($name, $png);

        $res = $this->actingAs($admin)->post('/api/admin/accounts', [
            'game_code' => 'MLBB',
            'tier' => 'Immortal',
            'title' => '[MLBB] Sultan 400 Skin Screenshot Test',
            'hero' => 120,
            'skin' => 400,
            'wr' => '70.5%',
            'bind' => 'All Unbind No Minus',
            'price' => 1500000,
            'screenshots' => [
                'profil' => $file('profil.png'),
                'skin' => $file('skin.png'),
            ],
        ], ['Accept' => 'application/json']);

        $res->assertStatus(201)
            ->assertJsonCount(2, 'account.images')
            ->assertJsonPath('account.images.0.key', 'profil')
            ->assertJsonPath('account.images.1.key', 'skin')
            ->assertJsonPath('account.images.0.label', 'Screenshot Profil');

        $account = GameAccount::where('title', '[MLBB] Sultan 400 Skin Screenshot Test')->firstOrFail();
        $this->assertIsArray($account->images);
        $this->assertSame(['profil', 'skin'], array_keys($account->images));
        $profilPath = $account->images['profil'];
        $skinPath = $account->images['skin'];
        Storage::disk('public')->assertExists([$profilPath, $skinPath]);

        // Storefront bootstrap membawa screenshot untuk kartu & galeri modal JB Akun.
        $bootstrap = $this->getJson('/api/storefront/bootstrap')->assertStatus(200);
        $publicAcc = collect($bootstrap->json('accounts'))->firstWhere('id', $account->code);
        $this->assertNotNull($publicAcc);
        $this->assertSame(asset('storage/' . $profilPath), $publicAcc['images'][0]['url']);

        // Edit: hapus profil, ganti skin, tambah bind.
        $this->actingAs($admin)->post("/api/admin/accounts/{$account->id}", [
            'game_code' => 'MLBB',
            'tier' => 'Glory',
            'title' => '[MLBB] Sultan 400 Skin Updated',
            'hero' => 125,
            'skin' => 410,
            'wr' => '72%',
            'bind' => 'Monsep Aman',
            'price' => 1600000,
            'remove_screenshots' => ['profil'],
            'screenshots' => [
                'skin' => $file('skin-new.png'),
                'bind' => $file('bind.png'),
                'wr' => $file('wr.png'),
            ],
        ], ['Accept' => 'application/json'])
            ->assertStatus(200)
            ->assertJsonPath('account.title', '[MLBB] Sultan 400 Skin Updated')
            ->assertJsonPath('account.tier', 'Glory')
            ->assertJsonCount(3, 'account.images')
            ->assertJsonPath('account.images.0.key', 'skin')
            ->assertJsonPath('account.images.1.key', 'bind')
            ->assertJsonPath('account.images.2.key', 'wr')
            ->assertJsonPath('account.images.2.short', 'WR')
            ->assertJsonPath('account.images.2.label', 'Informasi Winrate (WR)');

        Storage::disk('public')->assertMissing($profilPath);
        Storage::disk('public')->assertMissing($skinPath);
        $fresh = $account->fresh();
        $this->assertArrayNotHasKey('profil', $fresh->images);
        $newSkin = $fresh->images['skin'];
        $bindPath = $fresh->images['bind'];
        $wrPath = $fresh->images['wr'];
        $this->assertNotSame($skinPath, $newSkin);
        Storage::disk('public')->assertExists([$newSkin, $bindPath, $wrPath]);

        // File non-gambar ditolak validasi.
        $this->actingAs($admin)->post('/api/admin/accounts', [
            'game_code' => 'MLBB',
            'tier' => 'Immortal',
            'title' => '[MLBB] Invalid Screenshot',
            'bind' => 'Monsep',
            'price' => 500000,
            'screenshots' => ['profil' => UploadedFile::fake()->create('nota.pdf', 50, 'application/pdf')],
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('screenshots.profil');

        // Hapus akun ikut membersihkan file screenshot.
        $this->actingAs($admin)->deleteJson("/api/admin/accounts/{$account->id}")->assertStatus(200);
        Storage::disk('public')->assertMissing([$newSkin, $bindPath, $wrPath]);
    }

    private function readXlsxResponse($response): Spreadsheet
    {
        $content = $response->streamedContent();
        $this->assertStringStartsWith('PK', $content, 'File Excel harus berupa arsip XLSX yang valid.');

        $path = tempnam(sys_get_temp_dir(), 'rexar-xlsx-');
        file_put_contents($path, $content);

        try {
            return IOFactory::load($path);
        } finally {
            @unlink($path);
        }
    }
}
