# REXAR STORE

Website top up game, jasa joki, dan marketplace akun game berbasis **Laravel 12**. Dibuat sebagai tugas/proyek pembelajaran RPL dengan metode **Scrum**, tampilan modern bertema gelap (dark mode), dan aksen warna emas.

> **Status:** Backend **Laravel 12** aktif penuh — database MySQL (konfigurasi `.env` lokal; `.env.example` default SQLite, pengujian otomatis memakai SQLite `:memory:`), autentikasi sesi & RBAC (`OWNER`, `ADMIN`, `MEMBER`), verifikasi nickname server-side, pembayaran **Midtrans Snap** (dengan fallback transfer manual bila key belum diisi), dan seluruh alur transaksi berjalan di database. Halaman lama `.html` hanya dipertahankan sebagai redirect kompatibilitas.

> **Board Scrum:** [Model Board Scrum REXAR STORE](docs/scrum-board.md) — kolom, field, kartu Sprint 1–6, dan template kartu untuk board GitHub Projects.

## Fitur

### Halaman Pengguna (`/`)
- **Katalog Top Up** — Mobile Legends, Free Fire, PUBG Mobile, Genshin Impact, Honor of Kings, Valorant, Call of Duty Mobile, dan Roblox.
  - **Cek ID / verifikasi nickname server-side** memakai API publik `ihsangan/valid` (`https://api.isan.eu.org/nickname`): MLBB (`/ml`), Free Fire (`/ff`), Genshin Impact (`/gi`), Valorant (`/valo`), dan CODM (`/codm`). PUBG, HOK, dan Roblox belum didukung penyedia sehingga nickname ditandai belum diverifikasi. Upstream yang belum tersedia (mis. endpoint `/gi`, `/valo`, `/codm` merespons 404) akan mengembalikan pesan error yang jelas.
  - Saat checkout top up, nickname **tidak dipercaya dari client** — backend memverifikasi ulang ID ke API untuk game yang didukung dan menolak checkout bila ID tidak valid.
  - Pilih nominal, terapkan kode voucher/promo (`REXAR2K`, `REXAR10`, `HEMAT5K`), pilih metode pembayaran, lalu checkout.
  - Filter nominal: Semua, Populer, Pass.
- **Jasa Joki Rank** — paket joki Mobile Legends eceran & paket, dengan pilihan jumlah bintang, request hero, dan catatan penjoki. **Password akun joki disimpan terenkripsi** (`encrypted` cast pada kolom `orders.account_password`), tidak pernah dikirim ke storefront/API publik, dan hanya dapat dilihat admin/owner di panel admin.
- **Marketplace Akun Game** - jual beli akun bergaransi dengan filter lengkap, galeri **screenshot akun** (profil, koleksi skin, status bind, informasi winrate/WR) yang diunggah admin, pilihan metode pembayaran + biaya admin, dan formulir **Titip Jual Akun**.
  - **Reservasi stok**: saat checkout, akun berstatus `READY` dikunci dalam transaksi database dan diubah menjadi `RESERVED`, sehingga pembeli lain tidak bisa checkout akun yang sama. Reservasi dilepas kembali ke `READY` bila order ditolak atau kedaluwarsa, dan berubah menjadi `SOLD` saat order disetujui admin.
- **Invoice & Cek Transaksi** — lacak pesanan berdasarkan kode invoice (`/invoice/{orderCode}`), kirim bukti referensi transfer manual (dengan cek duplikasi), dan riwayat transaksi pengguna yang sudah login.
  - **Pembayaran Midtrans Snap** — saat `MIDTRANS_SERVER_KEY` & `MIDTRANS_CLIENT_KEY` diisi, semua checkout (top up, joki, akun) otomatis membuat transaksi Snap sesuai metode pembayaran yang dipilih (QRIS, DANA, GoPay, ShopeePay, OVO, BCA VA, Mandiri e-channel). Invoice menampilkan tombol **Bayar Sekarang** (Snap popup), **Cek Status Pembayaran** (sinkronisasi status ke API Midtrans), dan status pembayaran (`PENDING`, `PAID`, `CHALLENGE`, `EXPIRED`, gagal/refund).
  - **Webhook Midtrans** di `POST /api/midtrans/notification` (tanpa CSRF) memverifikasi signature `SHA-512` + nominal, lalu memperbarui order secara idempoten: `settlement`/`capture` → `payment_status = PAID`, order **Top Up** dan **Marketplace Akun** otomatis `SELESAI` (akun ditandai `SOLD`), sedangkan **Jasa Joki** tetap `DIPROSES` sampai admin menyelesaikan pengerjaan; `expire` → `KEDALUWARSA` + stok akun dilepas; `deny`/`cancel`/`failure` → `DITOLAK`. Pembayaran yang terlambat masuk setelah kedaluwarsa tetap diproses (Top Up/Akun otomatis selesai, Akun ditandai `SOLD`).
  - **Fallback manual**: bila key Midtrans kosong, checkout tetap memakai alur lama (input nomor referensi bukti transfer) dan bukti manual ditolak untuk order yang dibayar via Midtrans.
  - **Privasi invoice**: data pelanggan (nama, telepon, target lengkap) dan Snap token hanya terlihat oleh pemilik order atau sesi yang membuat order; pengunjung lain hanya melihat versi tersamar/status pembayaran.
  - **Kedaluwarsa otomatis 15 menit**: pesanan `PENDING` tanpa bukti bayar ditandai `KEDALUWARSA` oleh scheduler (`php artisan schedule:work` / cron `schedule:run`) melalui command `php artisan orders:expire`; bukti telat dan approve order kedaluwarsa ditolak. Order Midtrans mendapat tenggang 2 menit agar webhook yang terlambat tidak bertabrakan dengan expiry lokal.
- **Autentikasi & Akun Member (`/login`, `/register`)** — masuk, daftar akun member baru, dan simulasi akun Google yang tersimpan ke database.
  - **Pengaturan akun** (ikon roda gigi di header): edit profil (nama, username, email, nomor WhatsApp) dan ganti password.
  - **Lupa password** (`/forgot-password`) dan **reset password** (`/reset-password/{token}`): token di-hash dan sekali pakai. Pada mode lokal/demo tautan reset ditampilkan di halaman; di produksi tautan dicatat di log aplikasi (tinggal dihubungkan ke SMTP).
- **Mode Maintenance** — tombol pengaturan di panel admin memblokir checkout top up, joki, akun, **dan** pengajuan titip jual (HTTP 503).

### Panel Admin (`/admin`)
- **Dashboard** — ringkasan KPI toko, antrean verifikasi, dan pesanan terbaru dari database.
- **Verifikasi Pembayaran** — audit bukti transfer dan status Midtrans (termasuk menampilkan password akun joki terdekripsi untuk order joki) serta setujui/tolak pesanan. Menyetujui pesanan akun otomatis mengubah status akun menjadi `SOLD`; menolak melepas reservasi `RESERVED` → `READY`. Order Midtrans menampilkan status pembayaran (`PAID`, `PENDING`, dll.) dan referensi transaksi Midtrans; order Jasa Joki yang sudah lunas tetap muncul di antrean sampai ditandai selesai, dan order Midtrans yang belum lunas tidak bisa diubah paksa ke `SELESAI`.
- **Semua Pesanan** — filter layanan/status (termasuk `KEDALUWARSA`) dan kelola status transaksi.
- **Produk Top Up & Manajemen Game** — tambah, ubah, dan hapus game maupun nominal top up.
- **Paket Jasa Joki** — tambah, ubah tarif, dan hapus paket joki.
- **Stok JB Akun & Titip Jual** — kelola stok akun marketplace (status `READY`/`RESERVED`/`SOLD`), unggah/ganti/hapus hingga 4 **screenshot akun** per listing (slot Profil, Koleksi Skin, Status Bind Utama, Informasi Winrate/WR; JPG/PNG/WebP maks 2 MB, disimpan di `storage/app/public/account-screenshots`), serta setujui/tolak pengajuan titip jual dari pengguna.
- **Metode Pembayaran, Voucher & Manajemen Pengguna** — CRUD lengkap dengan role `OWNER` / `ADMIN` / `MEMBER`.
- **Laporan Owner** — khusus role `OWNER` (ditegakkan oleh middleware backend): analitik omset, estimasi laba bersih, tren, komposisi layanan, produk terlaris, dan distribusi metode pembayaran dengan filter periode 7/30/90 hari atau semua waktu. Omset dihitung berdasarkan **tanggal lunas** (`paid_at`, fallback `created_at` untuk order lama), status belum selesai (pending/diproses/ditolak/kedaluwarsa) ikut terfilter per periode; tersedia **Cetak PDF** memakai library [html2pdf.js](https://github.com/eKoopmans/html2pdf.js) yang menyusun layout laporan A4 landscape tema terang (KPI, grafik tren, komposisi layanan, produk terlaris, metode pembayaran, transaksi terbaru), **Ekspor Excel (.xlsx)** memakai library [PhpSpreadsheet](https://phpspreadsheet.readthedocs.io/) dengan sheet **Ringkasan** (KPI, komposisi layanan, status pesanan, produk terlaris, metode pembayaran) dan **Transaksi** (tanggal order, tanggal lunas, status pembayaran, format Rupiah, freeze header, auto-filter, baris total), serta **CSV** (delimiter koma + BOM UTF-8) berisi data yang sama.
- **Pengaturan Toko & Log Aktivitas** — pengaturan info toko, mode maintenance, serta log aktivitas operator.

## Metodologi Pengembangan — Scrum

Proyek ini dikelola dengan kerangka kerja **Scrum** (siklus sprint 1–2 minggu). Detail kolom, kartu, prioritas, field, dan template kartu tersedia di [`docs/scrum-board.md`](docs/scrum-board.md).

### Peran Scrum

| Peran | Tanggung Jawab |
|-------|----------------|
| **Product Owner** | Menentukan prioritas Product Backlog dan kebutuhan pengguna |
| **Scrum Master** | Menjaga proses Scrum berjalan dan menghapus hambatan tim |
| **Development Team** | Mengerjakan fitur, perbaikan bug, dan pengujian |

### Artefak Scrum

- **Product Backlog** — daftar seluruh kebutuhan produk (top up, joki, marketplace, autentikasi, panel admin, dan lain-lain).
- **Sprint Backlog** — item backlog yang dipilih untuk dikerjakan pada sprint berjalan.
- **Increment** — hasil sprint yang sudah teruji dan siap digunakan.

### Board Scrum

Board Scrum mengikuti alur kolom:

`Backlog` → `To Do` → `In Progress` → `Review / Testing` → `Done`

Model board (kolom, kartu Sprint 1–6, field, dan template kartu) ada di [`docs/scrum-board.md`](docs/scrum-board.md) — file ini dipindahkan 1-1 ke **GitHub Projects** (tab **Projects** → layout **Board**).

### Rencana & Status Sprint

| Sprint | Fokus | Status |
|--------|-------|--------|
| Sprint 1 | Riset kebutuhan, wireframe, dan setup struktur UI + Tailwind | Selesai |
| Sprint 2 | Katalog top up, jasa joki, marketplace akun, dan invoice | Selesai |
| Sprint 3 | Autentikasi, panel admin, dan pengaturan toko | Selesai |
| Sprint 4 | Perbaikan link, pengujian, deploy, dan dokumentasi | Selesai |
| Sprint 5 | Migrasi backend Laravel 12 + database, keamanan stok & akun member | Selesai |
| Sprint 6 | Integrasi Midtrans Snap, screenshot akun JB Akun, dan perbaikan Laporan Owner (PDF/Excel/CSV) | Review / Testing |

### Upacara Scrum

- **Sprint Planning** — memilih item backlog untuk sprint berikutnya.
- **Daily Scrum** — sinkronisasi progres dan hambatan tim.
- **Sprint Review** — demonstrasi increment kepada Product Owner.
- **Sprint Retrospective** — evaluasi proses untuk sprint selanjutnya.

### Definition of Done

Sebuah item dianggap selesai jika:

- Fitur berjalan di browser tanpa error JavaScript.
- Link dan navigasi berfungsi dengan benar.
- Sudah diuji di tampilan desktop dan mobile.
- Pengujian otomatis (`php artisan test`) lolos.
- Kode sudah di-commit dan di-push ke GitHub.
- Perubahan sudah ter-deploy.

## Teknologi

- **Backend:** [Laravel 12](https://laravel.com/) (PHP 8.2+)
- **Database:** MySQL (`.env` lokal) / SQLite (default `.env.example` dan pengujian `:memory:`)
- **Frontend:** Laravel Blade + [Tailwind CSS](https://tailwindcss.com/) via CDN + JavaScript vanilla
- **Ikon & Font:** [Font Awesome 6](https://fontawesome.com/), Plus Jakarta Sans & JetBrains Mono
- **Pembayaran:** Midtrans Snap (snap.js + REST API + webhook SHA-512), fallback transfer manual
- **Laporan:** [PhpSpreadsheet](https://phpspreadsheet.readthedocs.io/) untuk ekspor laporan Excel `.xlsx` + [html2pdf.js](https://github.com/eKoopmans/html2pdf.js) untuk cetak PDF
- **Testing:** PHPUnit (`php artisan test`) — 33 tes fitur (396 assertion) mencakup auth/RBAC, laporan owner (filter periode, tanggal lunas, ekspor Excel/CSV), top up + verifikasi nickname, joki + enkripsi password, marketplace + reservasi stok, upload/edit/hapus screenshot akun marketplace, auto-expire, privasi invoice, maintenance, alur member/reset password, dan integrasi Midtrans (Snap token, webhook, auto-selesai top up/akun, joki tetap diproses, sinkronisasi status, kegagalan gateway, fallback manual).

## Struktur Proyek

```
rexar-store/
├── app/
│   ├── Console/Commands/    # orders:expire (auto-expire pesanan)
│   ├── Http/Controllers/    # AuthController, StorefrontController, AdminController
│   ├── Http/Middleware/     # EnsureRole (RBAC: OWNER, ADMIN, MEMBER)
│   ├── Models/              # User, Game, TopupItem, JokiItem, GameAccount, Order, Voucher, dll.
│   └── Services/            # GameNicknameService, MidtransService, OrderExpiryService, OwnerReportExcel
├── database/
│   ├── migrations/          # Skema tabel & relasi (termasuk reservasi/password joki & kolom pembayaran Midtrans)
│   └── factories/           # Factory model untuk pengujian
├── public/
│   ├── assets/img/          # Banner & gambar game
│   └── favicon.svg          # Ikon situs
├── resources/views/
│   ├── storefront.blade.php # Storefront utama (SPA-like vanilla JS)
│   ├── auth/                # login, register, forgot-password, reset-password
│   └── admin/index.blade.php# Panel admin & laporan owner
├── routes/
│   ├── web.php              # Route halaman & JSON API
│   └── console.php          # Scheduler orders:expire tiap menit
├── tests/                   # Pengujian otomatis (Feature/RexarStoreTest + fixture Tests/Support)
└── docs/scrum-board.md      # Model Board Scrum
```

## Cara Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
# Sesuaikan koneksi database di .env (SQLite default, atau aktifkan MySQL)
php artisan migrate
php artisan storage:link
php artisan serve
```

Lalu buka `http://127.0.0.1:8000` di browser.

Agar pesanan kedaluwarsa otomatis diproses, jalankan scheduler di terminal terpisah:

```bash
php artisan schedule:work
```

Di produksi, daftarkan cron: `* * * * * php artisan schedule:run >> /dev/null 2>&1`. Proses bisa juga dijalankan manual dengan `php artisan orders:expire`.

### Mengaktifkan Pembayaran Midtrans

1. Login ke [Midtrans Dashboard](https://dashboard.midtrans.com/) (mode **Sandbox** untuk uji coba) lalu buka **Settings → Access Keys**.
2. Isi `.env`:

   ```env
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxx
   MIDTRANS_IS_PRODUCTION=false
   ```

   Set `MIDTRANS_IS_PRODUCTION=true` beserta key Production saat siap rilis.
3. Daftarkan **Payment Notification URL** di dashboard Midtrans (Sandbox: **Settings → Payment → Notification URL**) ke `https://<domain-anda>/api/midtrans/notification`. Untuk pengujian lokal, gunakan tunnel publik (mis. ngrok/Cloudflare Tunnel) dan pastikan `APP_URL` publik. Tanpa webhook, tombol **Cek Status Pembayaran** di invoice tetap bisa menarik status langsung dari API Midtrans.
4. Jika key dikosongkan, toko otomatis memakai alur transfer manual (tanpa error) sehingga pengembangan lokal tetap bisa dijalankan tanpa akun Midtrans.

Untuk menjalankan pengujian otomatis (memakai SQLite in-memory dari `phpunit.xml`, tidak menyentuh database lokal):

```bash
php artisan test
```

## Akun Admin Pertama

Database hasil `php artisan migrate` belum berisi akun (repo ini tidak menyertakan seeder data demo). Buat akun **OWNER** pertama lewat Tinker:

```bash
php artisan tinker --execute="\App\Models\User::create(['name' => 'Owner REXAR', 'username' => 'owner', 'email' => 'owner@rexarstore.id', 'phone' => '081234567890', 'role' => 'OWNER', 'provider' => 'local', 'password' => 'owner123']);"
```

- Akun **MEMBER** bisa mendaftar sendiri lewat `/register`.
- Akun **ADMIN** dapat dibuat lewat panel admin (menu Manajemen Pengguna) setelah login sebagai OWNER, atau dengan perintah Tinker serupa memakai role `ADMIN`.
- Login sebagai **OWNER** atau **ADMIN** untuk membuka `/admin`. Menu **Laporan Owner** hanya dapat diakses oleh role **OWNER**; akun **MEMBER** tidak memiliki akses ke panel admin.

## Catatan Eksternal

- Verifikasi nickname membutuhkan koneksi internet ke `https://api.isan.eu.org/nickname`. Jika endpoint upstream belum tersedia atau gagal, permintaan verifikasi mengembalikan error yang informatif tanpa membuat pesanan.
- Pembayaran otomatis memakai **Midtrans Snap** (butuh key + webhook publik seperti dijelaskan di atas). Tanpa key, pembayaran jatuh ke mode transfer manual dengan bukti referensi teks (belum ada upload gambar bukti bayar). QRIS statis pada invoice manual hanya tampilan; QR dinamis ditangani halaman Midtrans saat gateway aktif.
- Pengiriman email reset password belum memakai SMTP; pada mode lokal tautan ditampilkan di halaman, pada produksi tercatat di `storage/logs/laravel.log`.
