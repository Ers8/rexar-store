<?php

namespace Tests\Support;

use App\Models\ActivityLog;
use App\Models\Game;
use App\Models\GameAccount;
use App\Models\JokiItem;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RexarStoreTestSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['username' => 'owner'],
            [
                'name' => 'Owner REXAR',
                'email' => 'owner@rexarstore.id',
                'phone' => '081234567890',
                'role' => 'OWNER',
                'provider' => 'local',
                'password' => Hash::make('owner123'),
            ]
        );

        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin Reza',
                'email' => 'admin@rexarstore.id',
                'phone' => '081234567891',
                'role' => 'ADMIN',
                'provider' => 'local',
                'password' => Hash::make('admin123'),
            ]
        );

        $member = User::firstOrCreate(
            ['username' => 'desta'],
            [
                'name' => 'Desta Erlangga',
                'email' => 'desta@rexarstore.id',
                'phone' => '081234567890',
                'role' => 'MEMBER',
                'provider' => 'local',
                'password' => Hash::make('123456'),
            ]
        );

        StoreSetting::firstOrCreate(
            ['id' => 1],
            [
                'name' => 'REXAR STORE',
                'tagline' => 'Digital Gaming Store',
                'whatsapp' => '6281234567890',
                'email' => 'cs@rexarstore.id',
                'address' => 'Majalengka, Jawa Barat',
                'hours' => '08.00 – 23.00 WIB',
                'instagram' => 'https://instagram.com',
                'tiktok' => 'https://tiktok.com',
                'announcement' => 'Layanan Top Up Otomatis 24 Jam & Marketplace Akun Game Bergaransi Anti-HB',
                'maintenance' => false,
            ]
        );

        $games = [
            [
                'slug' => 'mlbb', 'code' => 'MLBB', 'name' => 'Mobile Legends: Bang Bang', 'publisher' => 'Moonton',
                'category' => 'moba', 'icon' => 'fa-crown', 'badge' => 'Populer', 'image' => 'assets/img/mobile-legend.jpg',
                'has_zone' => true, 'uid_label' => 'User ID', 'zone_label' => 'Zone ID',
                'uid_placeholder' => '12345678', 'zone_placeholder' => '2001',
                'description' => 'Masukkan User ID dan Zone ID Anda, pilih nominal diamond, lalu selesaikan pembayaran. Diamond masuk otomatis dalam 1–3 detik.',
                'guide' => 'Buka game Mobile Legends → ketuk avatar profil di pojok kiri atas. Contoh format: 12345678 (2001).',
                'sort_order' => 1,
                'items' => [
                    ['name' => '86 Diamonds', 'price' => 21300, 'type' => 'populer', 'badge' => null],
                    ['name' => '172 Diamonds', 'price' => 42600, 'type' => 'populer', 'badge' => null],
                    ['name' => '257 Diamonds', 'price' => 63800, 'type' => 'populer', 'badge' => 'Populer'],
                    ['name' => 'Weekly Diamond Pass', 'price' => 28500, 'type' => 'pass', 'badge' => 'Hemat'],
                    ['name' => '344 Diamonds', 'price' => 85000, 'type' => 'all', 'badge' => null],
                    ['name' => '429 Diamonds', 'price' => 106500, 'type' => 'all', 'badge' => null],
                    ['name' => '514 Diamonds', 'price' => 127800, 'type' => 'all', 'badge' => null],
                    ['name' => '706 Diamonds', 'price' => 171000, 'type' => 'populer', 'badge' => 'Terlaris'],
                    ['name' => 'Twilight Pass MLBB', 'price' => 145000, 'type' => 'pass', 'badge' => 'Pass'],
                ],
            ],
            [
                'slug' => 'ff', 'code' => 'FF', 'name' => 'Free Fire', 'publisher' => 'Garena',
                'category' => 'fps', 'icon' => 'fa-fire', 'badge' => 'Populer', 'image' => 'assets/img/free-fire.jpg',
                'has_zone' => false, 'uid_label' => 'Player ID', 'zone_label' => '',
                'uid_placeholder' => '2345678901', 'zone_placeholder' => '',
                'description' => 'Top up Diamond Free Fire resmi Garena. Cukup masukkan Player ID Anda tanpa perlu kata sandi.',
                'guide' => 'Buka game Free Fire → ketuk profil pojok kiri atas, salin angka ID di bawah nickname Anda.',
                'sort_order' => 2,
                'items' => [
                    ['name' => '70 Diamonds', 'price' => 9500, 'type' => 'populer', 'badge' => null],
                    ['name' => '140 Diamonds', 'price' => 19000, 'type' => 'populer', 'badge' => null],
                    ['name' => '355 Diamonds', 'price' => 47500, 'type' => 'populer', 'badge' => 'Populer'],
                    ['name' => 'Membership Mingguan', 'price' => 28000, 'type' => 'pass', 'badge' => 'Hemat'],
                    ['name' => '720 Diamonds', 'price' => 95000, 'type' => 'all', 'badge' => null],
                    ['name' => '1450 Diamonds', 'price' => 190000, 'type' => 'all', 'badge' => 'Terlaris'],
                ],
            ],
            [
                'slug' => 'pubg', 'code' => 'PUBG', 'name' => 'PUBG Mobile', 'publisher' => 'Level Infinite',
                'category' => 'fps', 'icon' => 'fa-crosshairs', 'badge' => null, 'image' => 'assets/img/pubg.jpg',
                'has_zone' => false, 'uid_label' => 'User ID', 'zone_label' => '',
                'uid_placeholder' => '5123456789', 'zone_placeholder' => '',
                'description' => 'Top up UC PUBG Mobile Region Indonesia legal 100%, proses instan masuk ke akun Anda.',
                'guide' => 'Buka PUBG Mobile → ketuk profil kanan atas, salin angka ID karakter.',
                'sort_order' => 3,
                'items' => [
                    ['name' => '60 UC', 'price' => 14500, 'type' => 'populer', 'badge' => null],
                    ['name' => '325 UC', 'price' => 73000, 'type' => 'populer', 'badge' => 'Populer'],
                    ['name' => '660 UC', 'price' => 145000, 'type' => 'populer', 'badge' => 'Terlaris'],
                    ['name' => '1800 UC', 'price' => 365000, 'type' => 'all', 'badge' => null],
                    ['name' => 'Royale Pass Pack', 'price' => 150000, 'type' => 'pass', 'badge' => 'Pass'],
                ],
            ],
            [
                'slug' => 'genshin', 'code' => 'GI', 'name' => 'Genshin Impact', 'publisher' => 'HoYoverse',
                'category' => 'rpg', 'icon' => 'fa-wand-sparkles', 'badge' => null, 'image' => 'assets/img/genshin-impact.jpg',
                'has_zone' => true, 'uid_label' => 'UID', 'zone_label' => 'Server',
                'uid_placeholder' => '812345678', 'zone_placeholder' => 'Asia',
                'description' => 'Top up Genesis Crystals & Blessing of the Welkin Moon resmi HoYoverse dengan proses cepat.',
                'guide' => 'Lihat UID di pojok kanan bawah layar game Genshin Impact Anda.',
                'sort_order' => 4,
                'items' => [
                    ['name' => '60 Genesis Crystals', 'price' => 14800, 'type' => 'all', 'badge' => null],
                    ['name' => '300 + 30 Crystals', 'price' => 73000, 'type' => 'populer', 'badge' => null],
                    ['name' => 'Blessing Welkin Moon', 'price' => 72000, 'type' => 'pass', 'badge' => 'Hemat'],
                    ['name' => '980 + 110 Crystals', 'price' => 229000, 'type' => 'populer', 'badge' => 'Populer'],
                    ['name' => '1980 + 260 Crystals', 'price' => 445000, 'type' => 'all', 'badge' => null],
                ],
            ],
            [
                'slug' => 'valorant', 'code' => 'VAL', 'name' => 'Valorant', 'publisher' => 'Riot Games',
                'category' => 'fps', 'icon' => 'fa-shield-halved', 'badge' => 'Populer', 'image' => 'assets/img/valorant.jpg',
                'has_zone' => false, 'uid_label' => 'Riot ID (Nama#Tag)', 'zone_label' => '',
                'uid_placeholder' => 'REXAR#ID01', 'zone_placeholder' => '',
                'description' => 'Top up Valorant Points (VP) server Indonesia resmi Riot Games.',
                'guide' => 'Masukkan Riot ID lengkap beserta tagar Anda. Contoh: REXAR#ID01.',
                'sort_order' => 5,
                'items' => [
                    ['name' => '475 VP', 'price' => 54000, 'type' => 'populer', 'badge' => null],
                    ['name' => '1000 VP', 'price' => 108000, 'type' => 'populer', 'badge' => 'Populer'],
                    ['name' => '2050 VP', 'price' => 215000, 'type' => 'all', 'badge' => null],
                    ['name' => '3650 VP', 'price' => 375000, 'type' => 'all', 'badge' => 'Terlaris'],
                ],
            ],
            [
                'slug' => 'hok', 'code' => 'HOK', 'name' => 'Honor of Kings', 'publisher' => 'TiMi Studio',
                'category' => 'moba', 'icon' => 'fa-chess-king', 'badge' => 'Baru', 'image' => null,
                'has_zone' => false, 'uid_label' => 'Player ID', 'zone_label' => '',
                'uid_placeholder' => '987654321', 'zone_placeholder' => '',
                'description' => 'Top up Tokens Honor of Kings murah dan cepat 24 jam.',
                'guide' => 'Buka profil Honor of Kings lalu salin nomor Player ID.',
                'sort_order' => 6,
                'items' => [
                    ['name' => '80 Tokens', 'price' => 15500, 'type' => 'populer', 'badge' => null],
                    ['name' => '240 Tokens', 'price' => 46000, 'type' => 'populer', 'badge' => 'Populer'],
                    ['name' => '800 Tokens', 'price' => 149000, 'type' => 'all', 'badge' => null],
                    ['name' => 'Weekly Card Plus', 'price' => 45000, 'type' => 'pass', 'badge' => 'Hemat'],
                ],
            ],
            [
                'slug' => 'codm', 'code' => 'CODM', 'name' => 'Call of Duty Mobile', 'publisher' => 'Garena',
                'category' => 'fps', 'icon' => 'fa-bullseye', 'badge' => null, 'image' => null,
                'has_zone' => false, 'uid_label' => 'OpenID', 'zone_label' => '',
                'uid_placeholder' => '112233445566', 'zone_placeholder' => '',
                'description' => 'Top up CP Call of Duty Mobile resmi Garena Indonesia.',
                'guide' => 'Buka Pengaturan > Lainnya di dalam game untuk menyalin OpenID Anda.',
                'sort_order' => 7,
                'items' => [
                    ['name' => '62 CP', 'price' => 9800, 'type' => 'all', 'badge' => null],
                    ['name' => '320 CP', 'price' => 49000, 'type' => 'populer', 'badge' => 'Populer'],
                    ['name' => '640 CP', 'price' => 98000, 'type' => 'all', 'badge' => null],
                ],
            ],
            [
                'slug' => 'roblox', 'code' => 'RBLX', 'name' => 'Roblox Gift Card', 'publisher' => 'Roblox Corp',
                'category' => 'rpg', 'icon' => 'fa-cubes', 'badge' => null, 'image' => null,
                'has_zone' => false, 'uid_label' => 'Username Roblox', 'zone_label' => '',
                'uid_placeholder' => 'RexarPlayer', 'zone_placeholder' => '',
                'description' => 'Voucher & Robux Roblox resmi dan aman tanpa login akun.',
                'guide' => 'Masukkan username akun Roblox Anda dengan benar.',
                'sort_order' => 8,
                'items' => [
                    ['name' => '400 Robux', 'price' => 75000, 'type' => 'populer', 'badge' => null],
                    ['name' => '800 Robux', 'price' => 149000, 'type' => 'populer', 'badge' => 'Populer'],
                    ['name' => '1700 Robux', 'price' => 315000, 'type' => 'all', 'badge' => null],
                ],
            ],
        ];

        foreach ($games as $gameData) {
            $items = $gameData['items'];
            unset($gameData['items']);
            $game = Game::firstOrCreate(['slug' => $gameData['slug']], $gameData);
            if ($game->items()->count() === 0) {
                $game->items()->createMany($items);
            }
        }

        if (JokiItem::count() === 0) {
            $jokiItems = [
                ['name' => 'Master / GM (Per Bintang)', 'price' => 4000, 'type' => 'eceran', 'badge' => null],
                ['name' => 'Joki Epic (Per Bintang)', 'price' => 6000, 'type' => 'eceran', 'badge' => 'Populer'],
                ['name' => 'Joki Legend (Per Bintang)', 'price' => 8000, 'type' => 'eceran', 'badge' => null],
                ['name' => 'Mythic Romawi (Per Bintang)', 'price' => 15000, 'type' => 'eceran', 'badge' => null],
                ['name' => 'Mythical Honor (25-49★)', 'price' => 20000, 'type' => 'eceran', 'badge' => null],
                ['name' => 'Mythical Glory (50+★)', 'price' => 30000, 'type' => 'eceran', 'badge' => 'Pro'],
                ['name' => 'Paket Epic V → Legend V', 'price' => 145000, 'type' => 'paket', 'badge' => 'Hemat'],
                ['name' => 'Paket Legend V → Mythic', 'price' => 195000, 'type' => 'paket', 'badge' => 'Terlaris'],
                ['name' => 'Paket Grading 10 Match', 'price' => 140000, 'type' => 'paket', 'badge' => 'Garansi 8W'],
            ];
            foreach ($jokiItems as $ji) {
                JokiItem::create($ji);
            }
        }

        if (GameAccount::count() === 0) {
            $accounts = [
                [
                    'code' => '#RX-2082', 'game' => 'Mobile Legends', 'game_code' => 'MLBB',
                    'title' => '[MLBB] SULTAN 428 SKIN | 3 COLLECTOR | KOF CHOU | ALL UNBIND',
                    'hero' => 124, 'skin' => 428, 'wr' => '68.4%', 'tier' => 'Immortal', 'tier_full' => 'Mythical Immortal 112★',
                    'bind' => 'Monsep (Moonton Sepaket) Email Pertama Siap Ganti',
                    'price' => 1850000, 'status' => 'RESERVED',
                ],
                [
                    'code' => '#RX-2085', 'game' => 'Mobile Legends', 'game_code' => 'MLBB',
                    'title' => '[MLBB] AKUN KOF SERIES | WINRATE 72% | ALL UNBIND',
                    'hero' => 110, 'skin' => 210, 'wr' => '72.1%', 'tier' => 'Mythic', 'tier_full' => 'Mythic 45 Stars',
                    'bind' => 'All Unbind Pihak Ketiga • Akun Pribadi',
                    'price' => 750000, 'status' => 'READY',
                ],
                [
                    'code' => '#RX-2090', 'game' => 'Free Fire', 'game_code' => 'FF',
                    'title' => '[FF] AKUN OLD S2 BUNDLE BANDIT | SG OPM | EMOTE LENGKAP',
                    'hero' => 45, 'skin' => 320, 'wr' => 'KD 4.8', 'tier' => 'Master', 'tier_full' => 'Rank Master',
                    'bind' => 'Login FB Diberikan Sepaket • No Minus',
                    'price' => 850000, 'status' => 'READY',
                ],
                [
                    'code' => '#RX-2077', 'game' => 'Mobile Legends', 'game_code' => 'MLBB',
                    'title' => '[MLBB] AKUN COLLECTOR NANA & CHOU IORI YAGAMI',
                    'hero' => 118, 'skin' => 310, 'wr' => '64.2%', 'tier' => 'Glory', 'tier_full' => 'Mythical Glory',
                    'bind' => 'Moonton Sepaket Email Kosong',
                    'price' => 1200000, 'status' => 'SOLD',
                ],
                [
                    'code' => '#RX-2074', 'game' => 'Mobile Legends', 'game_code' => 'MLBB',
                    'title' => '[MLBB] AKUN SMURF MYTHIC HERO LENGKAP + SKIN EPIC',
                    'hero' => 115, 'skin' => 140, 'wr' => '61.5%', 'tier' => 'Mythic', 'tier_full' => 'Mythic 20 Stars',
                    'bind' => 'All Unbind No Minus',
                    'price' => 320000, 'status' => 'READY',
                ],
                [
                    'code' => '#RX-2070', 'game' => 'PUBG Mobile', 'game_code' => 'PUBG',
                    'title' => '[PUBG] AKUN M4 GLACIER LV 4 KILL MESSAGE + BAPE SET',
                    'hero' => 10, 'skin' => 180, 'wr' => 'KD 5.2', 'tier' => 'Glory', 'tier_full' => 'Ace Dominator',
                    'bind' => 'Twitter Kosong (Google Play Only)',
                    'price' => 2100000, 'status' => 'SOLD',
                ],
            ];
            foreach ($accounts as $acc) {
                GameAccount::create($acc);
            }
        }

        if (PaymentMethod::count() === 0) {
            $payments = [
                ['slug' => 'qris', 'name' => 'QRIS Instan', 'type' => 'qris', 'sub' => 'BCA, GoPay, OVO, Dana, ShopeePay', 'icon' => 'fa-qrcode', 'fee' => 0, 'account' => 'REXAR STORE', 'active' => true],
                ['slug' => 'dana', 'name' => 'DANA E-Wallet', 'type' => 'ewallet', 'sub' => 'Bebas Biaya Admin', 'icon' => 'fa-wallet', 'fee' => 0, 'account' => '081234567890', 'active' => true],
                ['slug' => 'gopay', 'name' => 'GoPay / ShopeePay', 'type' => 'ewallet', 'sub' => 'Verifikasi Otomatis', 'icon' => 'fa-mobile-screen-button', 'fee' => 0, 'account' => '081234567890', 'active' => true],
                ['slug' => 'bca', 'name' => 'BCA Virtual Account', 'type' => 'bank', 'sub' => 'Biaya Layanan Rp 1.000', 'icon' => 'fa-building-columns', 'fee' => 1000, 'account' => '1234567890 a.n. REXAR STORE', 'active' => true],
                ['slug' => 'mandiri', 'name' => 'Mandiri Virtual Account', 'type' => 'bank', 'sub' => 'Biaya Layanan Rp 1.000', 'icon' => 'fa-building-columns', 'fee' => 1000, 'account' => '9876543210 a.n. REXAR STORE', 'active' => true],
                ['slug' => 'ovo', 'name' => 'OVO', 'type' => 'ewallet', 'sub' => 'E-Wallet OVO', 'icon' => 'fa-wallet', 'fee' => 0, 'account' => '081234567890', 'active' => false],
            ];
            foreach ($payments as $p) {
                PaymentMethod::create($p);
            }
        }

        if (Voucher::count() === 0) {
            $vouchers = [
                ['code' => 'REXAR2K', 'type' => 'nominal', 'value' => 2000, 'min_amount' => 10000, 'active' => true, 'used' => 18],
                ['code' => 'REXAR10', 'type' => 'percent', 'value' => 10, 'min_amount' => 50000, 'active' => true, 'used' => 24],
                ['code' => 'HEMAT5K', 'type' => 'nominal', 'value' => 5000, 'min_amount' => 30000, 'active' => true, 'used' => 11],
                ['code' => 'NEWBIE', 'type' => 'percent', 'value' => 5, 'min_amount' => 0, 'active' => false, 'used' => 0],
            ];
            foreach ($vouchers as $v) {
                Voucher::create($v);
            }
        }

        if (Order::count() === 0) {
            $now = now();
            $orders = [
                [
                    'order_code' => 'TRX-20261128-0042', 'user_id' => $member->id, 'service_type' => 'topup',
                    'customer' => 'Desta Erlangga', 'phone' => '081234567890',
                    'item' => 'MLBB: 257 Diamonds', 'target' => '12345678 (Zone 2001) REXAR_GamerPro',
                    'subtotal' => 63800, 'fee' => 0, 'discount' => 0, 'total' => 63800,
                    'payment_method' => 'QRIS Instan', 'proof_code' => 'DANA-9928172918', 'status' => 'PENDING',
                    'created_at' => $now->copy()->subHours(2), 'updated_at' => $now->copy()->subHours(2),
                ],
                [
                    'order_code' => 'TRX-ACC-2082', 'user_id' => null, 'service_type' => 'akun',
                    'customer' => 'Iqbal Viandra', 'phone' => '085712345678',
                    'item' => 'Sultan 428 Skin All Unbind (#RX-2082)', 'target' => 'Akun #RX-2082 (MLBB)',
                    'subtotal' => 1850000, 'fee' => 0, 'discount' => 0, 'total' => 1850000,
                    'payment_method' => 'BCA Virtual Account', 'proof_code' => 'BCA-77162810', 'status' => 'PENDING',
                    'created_at' => $now->copy()->subHours(4), 'updated_at' => $now->copy()->subHours(4),
                ],
                [
                    'order_code' => 'TRX-JOKI-1043', 'user_id' => null, 'service_type' => 'joki',
                    'customer' => 'Wahyu Kurnia', 'phone' => '089612345678',
                    'item' => 'Joki Epic (Per Bintang) x5★', 'target' => 'Moonton: wahyu@gmail.com | Req: Fanny, Ling',
                    'subtotal' => 30000, 'fee' => 0, 'discount' => 0, 'total' => 30000,
                    'payment_method' => 'GoPay / ShopeePay', 'proof_code' => 'GOPAY-8819203', 'status' => 'PENDING',
                    'created_at' => $now->copy()->subHours(6), 'updated_at' => $now->copy()->subHours(6),
                ],
                [
                    'order_code' => 'TRX-20261129-0051', 'user_id' => $member->id, 'service_type' => 'topup',
                    'customer' => 'Desta Erlangga', 'phone' => '081234567890',
                    'item' => 'MLBB: 172 Diamonds', 'target' => '12345678 (Zone 2001) REXAR_GamerPro',
                    'subtotal' => 42600, 'fee' => 0, 'discount' => 0, 'total' => 42600,
                    'payment_method' => 'QRIS Instan', 'proof_code' => 'QRIS-55210934', 'status' => 'SELESAI',
                    'created_at' => $now->copy()->subDays(1), 'updated_at' => $now->copy()->subDays(1),
                ],
                [
                    'order_code' => 'TRX-20261129-0052', 'user_id' => null, 'service_type' => 'topup',
                    'customer' => 'Rizky Pratama', 'phone' => '081377889900',
                    'item' => 'FF: 355 Diamonds', 'target' => '77889900 REXAR_GamerPro',
                    'subtotal' => 47500, 'fee' => 0, 'discount' => 0, 'total' => 47500,
                    'payment_method' => 'DANA E-Wallet', 'proof_code' => 'DANA-778120934', 'status' => 'SELESAI',
                    'created_at' => $now->copy()->subDays(2), 'updated_at' => $now->copy()->subDays(2),
                ],
                [
                    'order_code' => 'TRX-20261128-0044', 'user_id' => null, 'service_type' => 'topup',
                    'customer' => 'Nabila Putri', 'phone' => '085299887766',
                    'item' => 'HOK: 240 Tokens', 'target' => '44556677 REXAR_GamerPro',
                    'subtotal' => 46000, 'fee' => 0, 'discount' => 0, 'total' => 46000,
                    'payment_method' => 'GoPay / ShopeePay', 'proof_code' => 'GOPAY-120938477', 'status' => 'SELESAI',
                    'created_at' => $now->copy()->subDays(3), 'updated_at' => $now->copy()->subDays(3),
                ],
                [
                    'order_code' => 'TRX-JOKI-1051', 'user_id' => null, 'service_type' => 'joki',
                    'customer' => 'Wahyu Kurnia', 'phone' => '089612345678',
                    'item' => 'Paket Legend V → Mythic', 'target' => 'Moonton: wahyu@gmail.com | Req: Fanny',
                    'subtotal' => 195000, 'fee' => 0, 'discount' => 0, 'total' => 195000,
                    'payment_method' => 'BCA Virtual Account', 'proof_code' => 'BCA-55678120', 'status' => 'SELESAI',
                    'created_at' => $now->copy()->subDays(4), 'updated_at' => $now->copy()->subDays(4),
                ],
                [
                    'order_code' => 'TRX-20261126-0039', 'user_id' => null, 'service_type' => 'topup',
                    'customer' => 'Bagas Saputra', 'phone' => '087711223344',
                    'item' => 'GI: Blessing Welkin Moon', 'target' => '812345678 (Asia) REXAR_GamerPro',
                    'subtotal' => 72000, 'fee' => 0, 'discount' => 0, 'total' => 72000,
                    'payment_method' => 'QRIS Instan', 'proof_code' => 'QRIS-99018273', 'status' => 'SELESAI',
                    'created_at' => $now->copy()->subDays(5), 'updated_at' => $now->copy()->subDays(5),
                ],
                [
                    'order_code' => 'TRX-ACC-2077', 'user_id' => null, 'service_type' => 'akun',
                    'customer' => 'Iqbal Viandra', 'phone' => '085712345678',
                    'item' => '[MLBB] AKUN COLLECTOR NANA & CHOU IORI YAGAMI (#RX-2077)', 'target' => 'Akun #RX-2077 (MLBB)',
                    'subtotal' => 1200000, 'fee' => 0, 'discount' => 0, 'total' => 1200000,
                    'payment_method' => 'BCA Virtual Account', 'proof_code' => 'BCA-88201937', 'status' => 'SELESAI',
                    'created_at' => $now->copy()->subDays(6), 'updated_at' => $now->copy()->subDays(6),
                ],
                [
                    'order_code' => 'TRX-20261124-0033', 'user_id' => null, 'service_type' => 'topup',
                    'customer' => 'Sinta Maharani', 'phone' => '081255667788',
                    'item' => 'VAL: 1000 VP', 'target' => 'Sinta#ID01 REXAR_GamerPro',
                    'subtotal' => 108000, 'fee' => 0, 'discount' => 0, 'total' => 108000,
                    'payment_method' => 'DANA E-Wallet', 'proof_code' => 'DANA-10293847', 'status' => 'SELESAI',
                    'created_at' => $now->copy()->subDays(9), 'updated_at' => $now->copy()->subDays(9),
                ],
                [
                    'order_code' => 'TRX-JOKI-1047', 'user_id' => null, 'service_type' => 'joki',
                    'customer' => 'Fajar Nugroho', 'phone' => '089811223355',
                    'item' => 'Joki Epic (Per Bintang) x3★', 'target' => 'Moonton: fajar@gmail.com | Req: Ling',
                    'subtotal' => 18000, 'fee' => 0, 'discount' => 0, 'total' => 18000,
                    'payment_method' => 'GoPay / ShopeePay', 'proof_code' => 'GOPAY-66120938', 'status' => 'SELESAI',
                    'created_at' => $now->copy()->subDays(12), 'updated_at' => $now->copy()->subDays(12),
                ],
                [
                    'order_code' => 'TRX-20261122-0028', 'user_id' => null, 'service_type' => 'topup',
                    'customer' => 'Dwi Lestari', 'phone' => '081399887711',
                    'item' => 'PUBG: 660 UC', 'target' => '55123456 REXAR_GamerPro',
                    'subtotal' => 145000, 'fee' => 0, 'discount' => 0, 'total' => 145000,
                    'payment_method' => 'DANA E-Wallet', 'proof_code' => 'DANA-223344556', 'status' => 'SELESAI',
                    'created_at' => $now->copy()->subDays(15), 'updated_at' => $now->copy()->subDays(15),
                ],
                [
                    'order_code' => 'TRX-20261122-0029', 'user_id' => null, 'service_type' => 'topup',
                    'customer' => 'Andi Wijaya', 'phone' => '085277665544',
                    'item' => 'MLBB: 86 Diamonds', 'target' => '66778899 (Zone 2003) REXAR_GamerPro',
                    'subtotal' => 21300, 'fee' => 0, 'discount' => 0, 'total' => 21300,
                    'payment_method' => 'QRIS Instan', 'proof_code' => 'QRIS-33445566', 'status' => 'SELESAI',
                    'created_at' => $now->copy()->subDays(18), 'updated_at' => $now->copy()->subDays(18),
                ],
            ];
            foreach ($orders as $o) {
                Order::create($o);
            }
        }

        if (ActivityLog::count() === 0) {
            ActivityLog::record($owner->name, 'Inisialisasi Sistem Laravel', 'Database REXAR STORE berhasil disinkronkan.', 'success');
            ActivityLog::record($admin->name, 'Sinkronisasi Katalog', '8 game, 9 paket joki, dan 6 akun marketplace aktif.', 'info');
        }
    }
}
