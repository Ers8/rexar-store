# Model Board Scrum — REXAR STORE

Model (cetakan) Board Scrum proyek **REXAR STORE**. File ini adalah sumber
kebenaran board: isi kolom, kartu, prioritas, dan sprint di bawah ini
dipindahkan 1-1 ke **GitHub Projects** pada repo
[`Ers8/rexar-store`](https://github.com/Ers8/rexar-store)
(tab **Projects** → layout **Board**).

> Board ini bukan halaman aplikasi — board adalah artefak manajemen proyek
> Scrum yang menunjukkan alur pekerjaan tim.

## 1. Kolom Board

Alur kerja dari kiri ke kanan. Kartu tidak boleh melompati kolom
`Review / Testing` sebelum masuk `Done`.

| Kolom | Arti | Aturan masuk kolom |
|-------|------|--------------------|
| `Backlog` | Semua kebutuhan produk yang belum dikerjakan, sudah diurutkan prioritasnya oleh Product Owner | Kartu baru selalu dibuat di sini |
| `To Do` | Sprint Backlog: item yang dipilih pada Sprint Planning untuk sprint berjalan | Hanya item dari `Backlog` teratas; tidak melebihi kapasitas sprint |
| `In Progress` | Sedang dikerjakan Development Team | Maks. 2 kartu per orang (batasi *work in progress*) |
| `Review / Testing` | Selesai dikerjakan, menunggu pengujian & demo ke Product Owner | Wajib lolos Definition of Done (bagian 5) |
| `Done` | Sudah diterima Product Owner dan masuk Increment | Sudah di-commit, di-push, dan ter-deploy |

## 2. Field Kartu (GitHub Projects)

| Field | Isi | Nilai |
|-------|-----|-------|
| `Status` | Kolom board di atas | `Backlog`, `To Do`, `In Progress`, `Review / Testing`, `Done` |
| `Sprint` | Sprint tempat kartu dikerjakan | `Sprint 1`, `Sprint 2`, `Sprint 3`, `Sprint 4`, `Sprint 5`, `Sprint 6`, `Backlog` |
| `Priority` | Urutan Product Backlog | `High`, `Medium`, `Low` |
| `Estimasi` | Story point (ukuran effort, bukan jam) | 1, 2, 3, 5, 8, 13 |
| `Assignee` | Penanggung jawab kartu | Username GitHub anggota tim |

Label issue pendukung (buat sekali di tab **Issues → Labels**):
`sprint-1`, `sprint-2`, `sprint-3`, `sprint-4`, `sprint-5`, `sprint-6`, `enhancement`, `bug`,
`documentation`, `testing`.

## 3. Gambaran Board Saat Ini

Sprint 1–5 sudah selesai dikerjakan dan berada di `Done`. Sprint 6 (pembayaran
Midtrans, screenshot akun JB Akun, perbaikan Laporan Owner) selesai di kode
dan lolos pengujian otomatis, saat ini berada di `Review / Testing` menunggu
commit/push/deploy. Item masa depan tetap di `Backlog` sampai dipilih pada
Sprint Planning.

| Backlog | To Do | In Progress | Review / Testing | Done |
|---------|-------|-------------|------------------|------|
| PB-16 Notifikasi status pesanan via WhatsApp/email | — | — | SB6-01 Integrasi Midtrans Snap + webhook + fallback manual | SB1-01 Riset kebutuhan & wireframe |
| PB-17 Integrasi OAuth Google asli (ganti mode simulasi) | | | SB6-02 Screenshot akun JB Akun (4 slot: Profil, Skin, Bind, WR) | SB1-02 Setup UI Tailwind tema gelap/emas |
| PB-18 Upload gambar bukti bayar (mode manual) | | | SB6-03 Perbaikan Laporan Owner (filter periode, PDF, Excel, CSV) | SB2-01 Katalog top up 8 game |
| | | | | SB2-02 Form top up 4 langkah + Cek ID |
| | | | | SB2-03 Jasa joki rank MLBB |
| | | | | SB2-04 Marketplace akun + filter + titip jual |
| | | | | SB2-05 Invoice & cek transaksi |
| | | | | SB3-01 Autentikasi login/daftar + role |
| | | | | SB3-02 Panel admin (dashboard, verifikasi, pesanan) |
| | | | | SB3-03 Kelola produk top up & pengguna |
| | | | | SB4-01 Perbaikan link, redirect & favicon |
| | | | | SB4-02 Pengujian desktop/mobile + deploy |
| | | | | SB4-03 Dokumentasi README & Board Scrum |
| | | | | SB5-01 Migrasi backend Laravel 12 + database |
| | | | | SB5-02 Verifikasi nickname server-side (API ihsangan/valid) |
| | | | | SB5-03 Keamanan & stok: password joki terenkripsi, reservasi akun, auto-expire, privasi invoice, maintenance |
| | | | | SB5-04 Akun member: edit profil, ganti password, lupa/reset, riwayat transaksi |
| | | | | SB5-05 Metode bayar marketplace + filter Populer + pengujian otomatis |
| | | | | SB5-06 Sinkronisasi dokumentasi |

## 4. Daftar Kartu (Product Backlog → Sprint Backlog)

`PB` = Product Backlog (belum dijadwalkan), `SB1`–`SB5` = kartu yang sudah
masuk Sprint Backlog 1–5 (semua berstatus **Done**), `SB6-01`–`SB6-03` = kartu
Sprint 6 (berstatus **Review / Testing**).

### Sprint 1 — Fondasi

| ID | Kartu | Prioritas | Estimasi | Bukti hasil |
|----|-------|-----------|----------|-------------|
| SB1-01 | Riset kebutuhan top up, joki, marketplace & wireframe | High | 3 | `README.md` bagian Fitur |
| SB1-02 | Setup UI Tailwind, tema gelap aksen emas, halaman publik & auth | High | 5 | `resources/views/storefront.blade.php`, `resources/views/auth/` |

### Sprint 2 — Layanan pengguna

| ID | Kartu | Prioritas | Estimasi | Bukti hasil |
|----|-------|-----------|----------|-------------|
| SB2-01 | Katalog top up (MLBB, FF, PUBG, Genshin, Valorant, HOK, CODM, Roblox) + filter kategori | High | 8 | `storefront.blade.php`, `StorefrontController::bootstrap` |
| SB2-02 | Form top up 4 langkah: data akun, nominal, pembayaran, kontak & checkout + Cek ID | High | 8 | `storefront.blade.php`, `StorefrontController::createTopupOrder` |
| SB2-03 | Jasa joki rank MLBB: data login, paket eceran/paket, jumlah bintang | High | 5 | `storefront.blade.php`, `StorefrontController::createJokiOrder` |
| SB2-04 | Marketplace akun game: katalog akun, filter, detail akun, titip jual | Medium | 8 | `storefront.blade.php`, `StorefrontController::createAccountOrder`, `submitConsignment` |
| SB2-05 | Invoice pembayaran + cek transaksi berdasarkan kode pesanan | Medium | 3 | `storefront.blade.php`, `StorefrontController::findOrder` |

### Sprint 3 — Autentikasi & admin

| ID | Kartu | Prioritas | Estimasi | Bukti hasil |
|----|-------|-----------|----------|-------------|
| SB3-01 | Autentikasi masuk/daftar (+ simulasi Google), role `OWNER`/`ADMIN`/`MEMBER` | High | 5 | `AuthController`, `resources/views/auth/login.blade.php`, `register.blade.php`, middleware `EnsureRole` |
| SB3-02 | Panel admin: dashboard, verifikasi pembayaran, semua pesanan | High | 8 | `resources/views/admin/index.blade.php`, `AdminController` |
| SB3-03 | Admin: kelola produk top up, manajemen pengguna, pengaturan toko | Medium | 5 | `AdminController`, `resources/views/admin/index.blade.php` |

### Sprint 4 — Perbaikan & rilis

| ID | Kartu | Prioritas | Estimasi | Bukti hasil |
|----|-------|-----------|----------|-------------|
| SB4-01 | Perbaiki link kontak, redirect login, routing, favicon; cegah redirect loop MEMBER | High | 3 | `routes/web.php`, `bootstrap/app.php` |
| SB4-02 | Pengujian tampilan desktop & mobile, deploy | High | 3 | https://rexar-store-web.vercel.app |
| SB4-03 | Dokumentasi README (Scrum) & model Board Scrum ini | Medium | 2 | `README.md`, `docs/scrum-board.md` |

### Sprint 5 — Migrasi backend & hardening

| ID | Kartu | Prioritas | Estimasi | Bukti hasil |
|----|-------|-----------|----------|-------------|
| SB5-01 | Migrasi backend Laravel 12 + database (migrasi, model, seeder, API) — menggantikan `localStorage` (eks PB-13) | High | 13 | `app/`, `database/`, `routes/web.php` |
| SB5-02 | Verifikasi nickname server-side via API `ihsangan/valid` + validasi ulang saat checkout | High | 8 | `GameNicknameService`, `StorefrontController::verifyGameId`, `createTopupOrder` |
| SB5-03 | Keamanan & stok: password joki terenkripsi, reservasi akun `RESERVED`, auto-expire 15 menit (`orders:expire`), privasi invoice, maintenance blokir titip jual | High | 8 | `Order` cast `encrypted`, `OrderExpiryService`, `ExpireOrders`, `StorefrontController`, `AdminController` |
| SB5-04 | Akun member: edit profil, ganti password, lupa/reset password, riwayat transaksi (eks PB-15) | Medium | 5 | `AuthController`, `resources/views/auth/forgot-password.blade.php`, `reset-password.blade.php`, `storefront.blade.php` |
| SB5-05 | Metode bayar marketplace + biaya admin, filter Populer, dan pengujian otomatis PHPUnit | High | 5 | `StorefrontController::createAccountOrder`, `storefront.blade.php`, `tests/Feature/RexarStoreTest.php` (33 tes) |
| SB5-06 | Sinkronisasi dokumentasi & board Scrum dengan implementasi | Medium | 2 | `README.md`, `docs/scrum-board.md` |

### Sprint 6 — Midtrans & penyempurnaan fitur (Review / Testing)

| ID | Kartu | Prioritas | Estimasi | Bukti hasil |
|----|-------|-----------|----------|-------------|
| SB6-01 | Pembayaran Midtrans Snap untuk top up/joki/akun (eks PB-14): Snap token + popup bayar, halaman invoice status pembayaran, webhook `POST /api/midtrans/notification` dengan verifikasi signature SHA-512 & nominal (Top Up & Akun otomatis `SELESAI`/`SOLD` saat lunas, Jasa Joki tetap `DIPROSES`), sinkronisasi status manual, update panel admin (antrean mencakup order lunas yang perlu diproses + guard order belum lunas), fallback transfer manual bila key kosong | High | 8 | `MidtransService`, `StorefrontController`, `AdminController`, `resources/views/storefront.blade.php`, `resources/views/admin/index.blade.php`, migrasi `2026_12_26_000001_add_midtrans_payment_fields_to_orders.php`, 6 tes Midtrans di `tests/Feature/RexarStoreTest.php` |
| SB6-02 | Screenshot akun JB Akun: upload/ganti/hapus hingga 4 screenshot per listing dari panel admin (slot Profil, Skin, Bind, Informasi Winrate/WR; JPG/PNG/WebP maks 2 MB), tampil di kartu & galeri modal detail storefront, file dibersihkan saat akun dihapus | High | 5 | `GameAccount::SCREENSHOT_SLOTS` & `screenshots()`, `AdminController::storeAccount`/`updateAccount`/`destroyAccount`, `StorefrontController`, `resources/views/admin/index.blade.php`, `resources/views/storefront.blade.php`, migrasi `2026_12_27_000001_add_images_to_game_accounts_table.php`, tes `test_admin_can_upload_update_and_delete_marketplace_account_screenshots` |
| SB6-03 | Perbaikan Laporan Owner: omset berbasis tanggal lunas (`paid_at`, fallback `created_at`), filter periode tervalidasi (7/30/90/semua), tren "semua waktu" bucket bulanan sesuai rentang data, hitungan pending/diproses/ditolak/kedaluwarsa per periode, meta laporan, CSV delimiter koma dengan tanggal lunas + status pembayaran + baris total, **Ekspor Excel (.xlsx)** berbasis library PhpSpreadsheet (sheet `Ringkasan` berisi KPI, komposisi layanan, status, produk terlaris, metode pembayaran + sheet `Transaksi` berformat Rupiah, freeze header, auto-filter, dan baris total), dan Cetak PDF berbasis library html2pdf.js dengan layout laporan A4 landscape tema terang (fallback dialog cetak browser) | Medium | 3 | `OwnerReportExcel`, `AdminController::ownerReport`/`exportReportExcel`/`exportReportCsv`/`buildReportTrend`, route `/api/admin/report/export-excel`, `resources/views/admin/index.blade.php` (tombol Ekspor Excel/CSV, CDN html2pdf.js 0.10.1, `buildReportPdfHtml`, `exportReportPdf`, `exportReportExcel`), `composer.json` (`phpoffice/phpspreadsheet`), tes `test_owner_can_access_owner_report_and_export_excel_and_csv` & `test_owner_report_uses_payment_date_filters_period_and_exports_enriched_csv` |

Status kartu: **Review / Testing** — fitur selesai di kode dan `php artisan test`
lolos 33 tes (396 assertion); tinggal commit/push, isi key Midtrans, daftarkan
webhook, dan verifikasi di lingkungan deploy.

### Backlog masa depan (belum masuk sprint)

| ID | Kartu | Prioritas | Estimasi |
|----|-------|-----------|----------|
| PB-16 | Notifikasi status pesanan ke pengguna via WhatsApp/email | Low | 5 |
| PB-17 | Integrasi OAuth Google asli (ganti mode simulasi) | Medium | 8 |
| PB-18 | Upload gambar bukti bayar (mode manual) & QRIS dinamis | Medium | 5 |

## 5. Definition of Done (checklist setiap kartu)

Kartu hanya boleh pindah ke `Done` jika semua terpenuhi:

- [ ] Fitur berjalan di browser tanpa error JavaScript di console
- [ ] Link dan navigasi berfungsi dengan benar
- [ ] Sudah diuji di tampilan desktop dan mobile
- [ ] Pengujian otomatis (`php artisan test`) lolos
- [ ] Kode sudah di-commit dan di-push ke GitHub
- [ ] Perubahan sudah ter-deploy di Vercel

## 6. Template Kartu Baru

Salin template ini untuk setiap kartu baru di GitHub Projects
(**New item** → *Draft item*, atau buat Issue lalu tambahkan ke board):

```markdown
Judul: [SBx-xx] Nama fitur/perbaikan

Sebagai <peran pengguna>, saya ingin <kebutuhan>,
agar <manfaat>.

Sprint       : Sprint <n> / Backlog
Prioritas    : High | Medium | Low
Estimasi     : <1|2|3|5|8|13>
Assignee     : <username GitHub>

Acceptance criteria:
- [ ] <perilaku yang harus terpenuhi>
- [ ] Tidak ada error JavaScript di console
- [ ] Sudah diuji desktop & mobile
```

## 7. Cara Membuat Board Ini di GitHub Projects

1. Buka repo [`Ers8/rexar-store`](https://github.com/Ers8/rexar-store)
   → tab **Projects** → **New project** → template **Board**.
2. Beri nama project `Board Scrum — REXAR STORE`, lalu atur kolom
   (`Status` field) menjadi: `Backlog`, `To Do`, `In Progress`,
   `Review / Testing`, `Done` (hapus kolom bawaan yang tidak dipakai).
3. Tambahkan field pada bagian 2: `Sprint`, `Priority`, `Estimasi`.
4. Buat kartu dari daftar pada bagian 4:
   kartu `SB1`–`SB5` langsung di kolom `Done` dengan field `Sprint`-nya
   masing-masing; kartu `SB6-01`, `SB6-02`, dan `SB6-03` di kolom
   `Review / Testing` dengan field `Sprint 6`; kartu `PB-16`–`PB-18` di
   kolom `Backlog`.
   Pakai template bagian 6 agar isi kartu seragam.
5. Simpan URL project di `README.md` bila board GitHub Projects sudah dibuat.

## 8. Peran & Upacara (ringkas)

| Peran | Tanggung jawab di board |
|-------|-------------------------|
| Product Owner | Mengurutkan `Backlog`, menerima kartu di `Review / Testing` |
| Scrum Master | Menjaga kartu tidak menumpuk di `In Progress`, mencatat hambatan |
| Development Team | Memindahkan kartu `To Do` → `In Progress` → `Review / Testing` |

- **Sprint Planning** — memindahkan kartu dari `Backlog` ke `To Do`.
- **Daily Scrum** — sinkronisasi progres & hambatan (15 menit).
- **Sprint Review** — demo Increment (`Done`) kepada Product Owner.
- **Sprint Retrospective** — evaluasi proses, dicatat sebagai kartu perbaikan di `Backlog`.
