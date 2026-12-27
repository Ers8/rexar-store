<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Admin Panel — REXAR STORE</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['"Plus Jakarta Sans"', 'sans-serif'],
            mono: ['"JetBrains Mono"', 'monospace'],
          },
          colors: {
            accent: { 400: '#fbbf24', 500: '#f59e0b', 600: '#d97706' },
            surface: {
              base: '#111214', card: '#18191c', inner: '#202226',
              hover: '#26282e', border: '#2c2e33', borderHover: '#3e4148'
            },
            adm: {
              base: '#0a0b0d', panel: '#0f1114', card: '#15181c',
              inner: '#1b1e23', line: '#25282e', muted: '#8b919b'
            }
          }
        }
      }
    }
  </script>
  <style>
    html { scroll-behavior: smooth; }
    body { background-color: #0a0b0d; color: #f4f4f5; font-family: 'Plus Jakarta Sans', sans-serif; }
    .adm-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
    .adm-scroll::-webkit-scrollbar-track { background: transparent; }
    .adm-scroll::-webkit-scrollbar-thumb { background: #2c3037; border-radius: 99px; }
    .adm-scroll::-webkit-scrollbar-thumb:hover { background: #3a3f48; }
    .adm-pending-btn {
      background-color: #15181c;
      border-color: #25282e;
      color: #a1a1aa;
    }
    .adm-pending-btn:hover {
      color: #ffffff;
      border-color: #3e4148;
    }
    .adm-pending-btn.is-active {
      background-color: rgba(239, 68, 68, 0.1);
      border-color: rgba(239, 68, 68, 0.3);
      color: #fca5a5;
    }
    .adm-pending-btn.is-active:hover {
      background-color: rgba(239, 68, 68, 0.2);
    }
    @media print {
      @page { size: A4 landscape; margin: 9mm; }
      html, body { background: #ffffff !important; color: #111827 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      aside, header, footer, #toast-shelf, #owner-report-controls, #owner-locked-notice, #admin-overlay { display: none !important; }
      .lg\:pl-\[260px\] { padding-left: 0 !important; }
      main { max-width: none !important; padding: 0 !important; }
      #adm-panel-report .bg-adm-card,
      #adm-panel-report .bg-adm-inner,
      #adm-panel-report .bg-adm-panel { background: #ffffff !important; border-color: #d1d5db !important; }
      #adm-panel-report .border-adm-line { border-color: #d1d5db !important; }
      #adm-panel-report .text-white,
      #adm-panel-report .text-zinc-100,
      #adm-panel-report .text-zinc-200,
      #adm-panel-report .text-zinc-300 { color: #111827 !important; }
      #adm-panel-report .text-zinc-400,
      #adm-panel-report .text-zinc-500 { color: #4b5563 !important; }
      #adm-panel-report .text-accent-400 { color: #b45309 !important; }
      #adm-panel-report .text-emerald-400 { color: #047857 !important; }
      #adm-panel-report .text-sky-400 { color: #0369a1 !important; }
      #adm-panel-report .text-purple-400 { color: #6d28d9 !important; }
      #adm-panel-report .bg-white\/5 { background: #e5e7eb !important; }
      #adm-panel-report .bg-accent-500 { background: #d97706 !important; }
      #adm-panel-report .bg-sky-500 { background: #0284c7 !important; }
      #adm-panel-report .bg-purple-500 { background: #7c3aed !important; }
      #adm-panel-report .bg-gradient-to-t { background-image: none !important; background-color: #d97706 !important; }
      #adm-panel-report .bg-accent-500\/10,
      #adm-panel-report .bg-emerald-500\/10,
      #adm-panel-report .bg-sky-500\/10,
      #adm-panel-report .bg-purple-500\/10 { background: #f3f4f6 !important; }
      #adm-panel-report .rounded-2xl { break-inside: avoid; box-shadow: none !important; }
    }
  </style>
</head>
<body class="min-h-screen bg-adm-base text-zinc-100 antialiased selection:bg-accent-500 selection:text-zinc-950">

  <div id="admin-overlay" onclick="toggleAdminSidebar(false)" class="fixed inset-0 z-40 bg-black/70 backdrop-blur-sm hidden lg:hidden"></div>

  <!-- SIDEBAR -->
  <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 w-[260px] bg-adm-panel border-r border-adm-line flex flex-col -translate-x-full lg:translate-x-0 transition-transform duration-200">
    <div class="h-16 px-4 flex items-center gap-3 border-b border-adm-line flex-shrink-0">
      <div class="w-9 h-9 rounded-xl bg-accent-500 text-zinc-950 flex items-center justify-center font-extrabold text-sm shadow-lg shadow-accent-500/20">R</div>
      <div class="leading-none">
        <div class="text-sm font-extrabold tracking-tight text-white">REXAR<span class="text-accent-500">ADMIN</span></div>
        <div class="text-[9px] text-zinc-500 mt-1 uppercase tracking-[0.18em] font-semibold">Control Panel</div>
      </div>
      <button onclick="toggleAdminSidebar(false)" class="ml-auto lg:hidden w-8 h-8 rounded-lg text-zinc-500 hover:text-white hover:bg-white/5 flex items-center justify-center">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <nav class="flex-1 overflow-y-auto adm-scroll px-3 py-4 space-y-6 text-xs">
      <div class="space-y-1">
        <div class="px-3 pb-2 text-[10px] uppercase tracking-wider font-bold text-zinc-600">Utama</div>
        <button onclick="switchAdminSub('dashboard')" id="adm-nav-dashboard" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs bg-accent-500/10 border-accent-500/30 text-accent-400 font-bold">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-gauge-high w-4 text-center"></i>Dashboard</span>
        </button>
      </div>

      <div class="space-y-1">
        <div class="px-3 pb-2 text-[10px] uppercase tracking-wider font-bold text-zinc-600">Transaksi</div>
        <button onclick="switchAdminSub('verify')" id="adm-nav-verify" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-shield-halved w-4 text-center"></i>Verifikasi Bayar</span>
          <span id="admin-pending-badge" class="hidden bg-red-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded">0</span>
        </button>
        <button onclick="switchAdminSub('orders')" id="adm-nav-orders" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-list-check w-4 text-center"></i>Semua Pesanan</span>
          <span id="admin-all-orders-count" class="text-[10px] text-zinc-500 font-mono">0</span>
        </button>
      </div>

      <div class="space-y-1">
        <div class="px-3 pb-2 text-[10px] uppercase tracking-wider font-bold text-zinc-600">Katalog &amp; Stok</div>
        <button onclick="switchAdminSub('topup')" id="adm-nav-topup" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-bolt w-4 text-center"></i>Produk Top Up</span>
          <span id="admin-game-count" class="text-[10px] text-zinc-500 font-mono">0</span>
        </button>
        <button onclick="switchAdminSub('joki')" id="adm-nav-joki" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-trophy w-4 text-center"></i>Paket Jasa Joki</span>
          <span id="admin-joki-count" class="text-[10px] text-zinc-500 font-mono">0</span>
        </button>
        <button onclick="switchAdminSub('accounts')" id="adm-nav-accounts" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-gamepad w-4 text-center"></i>Stok JB Akun</span>
          <span id="admin-acc-count" class="text-[10px] text-zinc-500 font-mono">0</span>
        </button>
        <button onclick="switchAdminSub('games')" id="adm-nav-games" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-layer-group w-4 text-center"></i>Manajemen Game</span>
          <span id="admin-games-count" class="text-[10px] text-zinc-500 font-mono">0</span>
        </button>
      </div>

      <div class="space-y-1">
        <div class="px-3 pb-2 text-[10px] uppercase tracking-wider font-bold text-zinc-600">Manajemen</div>
        <button onclick="switchAdminSub('payments')" id="adm-nav-payments" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-credit-card w-4 text-center"></i>Metode Pembayaran</span>
          <span id="admin-pay-count" class="text-[10px] text-zinc-500 font-mono">0</span>
        </button>
        <button onclick="switchAdminSub('vouchers')" id="adm-nav-vouchers" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-ticket w-4 text-center"></i>Voucher &amp; Promo</span>
          <span id="admin-voucher-count" class="text-[10px] text-zinc-500 font-mono">0</span>
        </button>
        <button onclick="switchAdminSub('users')" id="adm-nav-users" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-users-gear w-4 text-center"></i>Manajemen Pengguna</span>
          <span id="admin-user-count" class="text-[10px] text-zinc-500 font-mono">0</span>
        </button>
      </div>

      <div class="space-y-1">
        <div class="px-3 pb-2 text-[10px] uppercase tracking-wider font-bold text-zinc-600">Analitik</div>
        <button onclick="switchAdminSub('report')" id="adm-nav-report" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-chart-line w-4 text-center"></i>Laporan Owner</span>
          <i class="fa-solid fa-lock text-[10px] text-zinc-500" id="adm-report-lock-ico"></i>
        </button>
      </div>

      <div class="space-y-1">
        <div class="px-3 pb-2 text-[10px] uppercase tracking-wider font-bold text-zinc-600">Sistem</div>
        <button onclick="switchAdminSub('settings')" id="adm-nav-settings" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-gear w-4 text-center"></i>Pengaturan Toko</span>
        </button>
        <button onclick="switchAdminSub('logs')" id="adm-nav-logs" class="w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium">
          <span class="flex items-center gap-2.5"><i class="fa-solid fa-clock-rotate-left w-4 text-center"></i>Log Aktivitas</span>
          <span id="admin-log-count" class="text-[10px] text-zinc-500 font-mono">0</span>
        </button>
      </div>
    </nav>

    <div class="p-3 border-t border-adm-line flex-shrink-0">
      <div class="rounded-xl bg-adm-card border border-adm-line p-3 flex items-center gap-3">
        <div id="admin-avatar" class="w-9 h-9 rounded-full bg-accent-500/15 border border-accent-500/30 text-accent-400 font-bold text-[11px] flex items-center justify-center flex-shrink-0">AR</div>
        <div class="min-w-0 flex-1">
          <div id="admin-sidebar-name" class="text-xs font-bold text-white truncate">Admin</div>
          <span id="admin-sidebar-role" class="inline-block mt-1 text-[9px] font-bold px-1.5 py-0.5 rounded bg-accent-500/10 text-accent-400 border border-accent-500/20">ADMIN</span>
        </div>
        <button onclick="logoutAdmin()" title="Keluar" class="text-zinc-500 hover:text-red-400 transition-colors">
          <i class="fa-solid fa-right-from-bracket"></i>
        </button>
      </div>
      <a href="{{ route('home') }}" class="mt-2 w-full px-3 py-2 rounded-lg bg-adm-card border border-adm-line hover:border-accent-500/40 text-zinc-400 hover:text-white text-[11px] font-semibold flex items-center justify-center gap-2 transition-colors">
        <i class="fa-solid fa-store text-[10px]"></i> Buka Storefront
      </a>
    </div>
  </aside>

  <!-- MAIN AREA -->
  <div class="lg:pl-[260px] flex flex-col min-h-screen">
    <header class="sticky top-0 z-30 bg-adm-panel/90 backdrop-blur border-b border-adm-line">
      <div class="h-16 px-4 sm:px-6 flex items-center gap-3">
        <button onclick="toggleAdminSidebar(true)" class="lg:hidden w-9 h-9 rounded-lg bg-adm-card border border-adm-line text-zinc-400 hover:text-white flex items-center justify-center flex-shrink-0">
          <i class="fa-solid fa-bars"></i>
        </button>

        <div class="min-w-0">
          <h1 id="adm-page-title" class="text-sm sm:text-base font-bold text-white truncate leading-tight">Dashboard</h1>
          <p id="adm-page-subtitle" class="text-[11px] text-zinc-500 truncate hidden sm:block mt-0.5">Ringkasan operasional toko hari ini</p>
        </div>

        <div class="ml-auto flex items-center gap-2">
          <button id="admin-pending-top-btn" onclick="switchAdminSub('verify')" class="adm-pending-btn hidden md:flex items-center gap-2 px-3 py-1.5 rounded-lg border text-[11px] font-semibold transition-colors">
            <i class="fa-solid fa-clock text-[10px]"></i> Pending
            <span id="admin-pending-badge-top" class="hidden bg-red-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded">0</span>
          </button>

          <span id="topbar-role-badge" class="px-2.5 py-1 rounded-lg bg-adm-card border border-adm-line text-[11px] font-bold text-accent-400">ADMIN</span>

          <a href="{{ route('home') }}" class="hidden sm:flex px-3 py-1.5 rounded-lg bg-adm-card border border-adm-line hover:border-accent-500/40 text-zinc-300 hover:text-white font-semibold text-[11px] items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-store text-[10px]"></i>
            <span class="hidden md:inline">Lihat Toko</span>
          </a>

          <button onclick="logoutAdmin()" class="w-9 h-9 rounded-lg bg-adm-card border border-adm-line hover:border-red-500/40 text-zinc-400 hover:text-red-400 flex items-center justify-center transition-colors" title="Keluar">
            <i class="fa-solid fa-right-from-bracket"></i>
          </button>
        </div>
      </div>
    </header>

    <main class="flex-1 w-full max-w-[1500px] mx-auto px-4 sm:px-6 py-5 sm:py-6">

      <!-- PANEL: DASHBOARD -->
      <div id="adm-panel-dashboard" class="space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
          <div class="min-w-0">
            <p id="dash-date" class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 font-mono">-</p>
            <h2 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight mt-1">
              Halo, <span id="admin-operator-name">Admin</span>
            </h2>
            <p class="text-xs text-zinc-400 mt-1.5">
              Masuk sebagai <span id="admin-operator-role" class="text-accent-400 font-bold">ADMIN</span>
              <span class="text-zinc-600 mx-1.5">•</span>
              <span id="dash-pending-cta" class="text-white font-semibold">0</span> pesanan menunggu tindak lanjut.
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
            <button onclick="switchAdminSub('verify')" class="px-4 py-2.5 rounded-xl bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs flex items-center gap-2 transition-colors">
              <i class="fa-solid fa-shield-halved"></i> Verifikasi Pembayaran
            </button>
            <button onclick="switchAdminSub('orders')" class="px-4 py-2.5 rounded-xl bg-adm-card hover:bg-adm-inner border border-adm-line text-zinc-200 font-semibold text-xs flex items-center gap-2 transition-colors">
              <i class="fa-solid fa-list-check"></i> Semua Pesanan
            </button>
          </div>
        </div>

        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
          <div class="rounded-2xl bg-adm-card border border-adm-line p-4">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] text-zinc-500 font-medium">Total Pesanan</span>
              <i class="fa-solid fa-receipt text-[11px] text-zinc-600"></i>
            </div>
            <strong id="kpi-orders" class="text-2xl font-bold text-white font-mono mt-2 block">0</strong>
            <span class="text-[10px] text-zinc-600">Seluruh transaksi masuk</span>
          </div>
          <div class="rounded-2xl bg-adm-card border border-adm-line p-4">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] text-zinc-500 font-medium">Perlu Tindakan</span>
              <i class="fa-solid fa-clock text-[11px] text-amber-400/80"></i>
            </div>
            <strong id="kpi-pending" class="text-2xl font-bold text-amber-400 font-mono mt-2 block">0</strong>
            <span class="text-[10px] text-zinc-600">Menunggu verifikasi / diproses</span>
          </div>
          <div class="rounded-2xl bg-adm-card border border-adm-line p-4">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] text-zinc-500 font-medium">Stok Akun Ready</span>
              <i class="fa-solid fa-gamepad text-[11px] text-emerald-400/80"></i>
            </div>
            <strong id="kpi-accounts" class="text-2xl font-bold text-emerald-400 font-mono mt-2 block">0</strong>
            <span class="text-[10px] text-zinc-600">Listing siap dijual</span>
          </div>
          <div class="rounded-2xl bg-adm-card border border-adm-line p-4">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] text-zinc-500 font-medium">Katalog Top Up</span>
              <i class="fa-solid fa-bolt text-[11px] text-accent-400/80"></i>
            </div>
            <strong id="kpi-services" class="text-2xl font-bold text-accent-400 font-mono mt-2 block">0</strong>
            <span class="text-[10px] text-zinc-600">Game terdaftar</span>
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-3 items-stretch">
          <div class="xl:col-span-5 rounded-2xl bg-adm-card border border-adm-line flex flex-col overflow-hidden">
            <div class="px-4 py-3 border-b border-adm-line flex items-center justify-between gap-2">
              <div>
                <h3 class="text-xs font-bold text-white flex items-center gap-2">
                  Antrean Tindak Lanjut
                  <span id="dash-pending-total" class="hidden text-[10px] font-bold font-mono text-amber-400 bg-amber-500/10 border border-amber-500/25 px-1.5 py-0.5 rounded">0</span>
                </h3>
                <p class="text-[10px] text-zinc-500 mt-0.5">Menunggu audit atau siap diproses</p>
              </div>
              <button onclick="switchAdminSub('verify')" class="text-[11px] font-semibold text-accent-400 hover:text-accent-300 whitespace-nowrap">Lihat semua</button>
            </div>
            <div id="dash-pending-list" class="divide-y divide-adm-line adm-scroll max-h-[360px] overflow-y-auto flex-1 flex flex-col"></div>
          </div>

          <div class="xl:col-span-7 rounded-2xl bg-adm-card border border-adm-line flex flex-col overflow-hidden">
            <div class="px-4 py-3 border-b border-adm-line flex items-center justify-between gap-2">
              <div>
                <h3 class="text-xs font-bold text-white">Pesanan Terbaru</h3>
                <p class="text-[10px] text-zinc-500 mt-0.5">5 transaksi terakhir dari seluruh layanan</p>
              </div>
              <button onclick="switchAdminSub('orders')" class="text-[11px] font-semibold text-accent-400 hover:text-accent-300 whitespace-nowrap">Kelola</button>
            </div>
            <div id="dash-recent-orders" class="divide-y divide-adm-line flex-1"></div>
          </div>
        </div>

        <div class="rounded-2xl bg-adm-card border border-adm-line overflow-hidden">
          <div class="px-4 py-3 border-b border-adm-line flex items-center justify-between gap-2">
            <div>
              <h3 class="text-xs font-bold text-white">Ringkasan Keuangan</h3>
              <p class="text-[10px] text-zinc-500 mt-0.5">Akumulasi transaksi berstatus selesai</p>
            </div>
            <button onclick="switchAdminSub('report')" class="text-[11px] font-semibold text-accent-400 hover:text-accent-300 whitespace-nowrap">Laporan Owner <i class="fa-solid fa-arrow-right text-[9px] ml-0.5"></i></button>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-adm-line">
            <div class="p-4">
              <span class="text-[11px] text-zinc-500 block">Omset Transaksi Selesai</span>
              <strong id="dash-revenue" class="text-xl font-bold font-mono text-white mt-1 block">Rp 0</strong>
              <span id="dash-done-count" class="text-[10px] text-zinc-500">0 transaksi selesai</span>
            </div>
            <div class="p-4">
              <span class="text-[11px] text-zinc-500 block">Estimasi Laba Bersih (~18%)</span>
              <strong id="dash-profit" class="text-xl font-bold font-mono text-emerald-400 mt-1 block">Rp 0</strong>
              <span class="text-[10px] text-zinc-500">Rekapitulasi otomatis</span>
            </div>
            <div class="p-4">
              <span class="text-[11px] text-zinc-500 block">Akun Terjual</span>
              <strong id="dash-sold" class="text-xl font-bold font-mono text-accent-400 mt-1 block">0</strong>
              <span class="text-[10px] text-zinc-500">Dari total listing marketplace</span>
            </div>
          </div>
        </div>
      </div>

      <!-- PANEL: VERIFIKASI BAYAR -->
      <div id="adm-panel-verify" class="hidden space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="rounded-2xl bg-adm-card border border-adm-line p-4"><span class="text-[11px] text-zinc-500 block">Antrean Aktif</span><strong id="verify-count" class="text-xl font-bold font-mono text-red-400 mt-1 block">0</strong><span class="text-[10px] text-zinc-500">Menunggu audit / diproses</span></div>
          <div class="rounded-2xl bg-adm-card border border-adm-line p-4"><span class="text-[11px] text-zinc-500 block">Total Nominal Antrean</span><strong id="verify-total" class="text-xl font-bold font-mono text-white mt-1 block">Rp 0</strong><span class="text-[10px] text-zinc-500">Belum selesai diproses</span></div>
          <div class="rounded-2xl bg-adm-card border border-adm-line p-4"><span class="text-[11px] text-zinc-500 block">Metode Terbanyak</span><strong id="verify-top-method" class="text-sm font-bold text-accent-400 mt-1.5 block">-</strong><span class="text-[10px] text-zinc-500">Dari antrean aktif</span></div>
        </div>

        <div class="rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-adm-line pb-3">
            <div><h3 class="text-sm font-bold text-white">Antrean Pembayaran &amp; Pesanan</h3><p class="text-[11px] text-zinc-500 mt-0.5">Klik Audit untuk memverifikasi pembayaran atau menandai pesanan yang sudah dibayar sebagai selesai</p></div>
            <input type="text" id="adm-verif-search" oninput="ADM.page.verify=1; renderAdminOrders()" placeholder="Cari kode / nama / layanan..." class="bg-adm-inner border border-adm-line rounded-lg px-3 py-1.5 text-xs text-white w-full sm:w-60 focus:outline-none focus:border-accent-500">
          </div>

          <div class="overflow-x-auto adm-scroll">
            <table class="w-full min-w-[860px] text-left text-xs border-collapse">
              <thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2.5 px-3 font-semibold">Kode</th><th class="py-2.5 px-3 font-semibold">Pelanggan</th><th class="py-2.5 px-3 font-semibold">Layanan &amp; Item</th><th class="py-2.5 px-3 font-semibold">Total</th><th class="py-2.5 px-3 font-semibold">Metode</th><th class="py-2.5 px-3 font-semibold">Bukti</th><th class="py-2.5 px-3 font-semibold text-right">Aksi</th></tr></thead>
              <tbody id="adm-verif-tbody" class="divide-y divide-adm-line"></tbody>
            </table>
          </div>
          <div id="adm-verify-pager" class="flex items-center justify-between pt-2 border-t border-adm-line text-xs text-zinc-400"></div>
        </div>
      </div>

      <!-- PANEL: SEMUA PESANAN -->
      <div id="adm-panel-orders" class="hidden rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-adm-line pb-3">
          <div><h3 class="text-sm font-bold text-white">Daftar Semua Pesanan</h3><p class="text-[11px] text-zinc-500 mt-0.5">Filter dan ubah status transaksi pelanggan</p></div>
          <div class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" id="adm-order-search" oninput="ADM.page.orders=1; renderAllOrdersTable()" placeholder="Cari kode / pelanggan..." class="bg-adm-inner border border-adm-line rounded-lg px-3 py-1.5 text-white w-44 focus:outline-none focus:border-accent-500">
            <select id="adm-order-cat" onchange="ADM.page.orders=1; renderAllOrdersTable()" class="bg-adm-inner border border-adm-line rounded-lg px-2.5 py-1.5 text-white">
              <option value="all">Semua Layanan</option><option value="topup">Top Up</option><option value="joki">Jasa Joki</option><option value="akun">JB Akun</option>
            </select>
            <select id="adm-order-filter" onchange="ADM.page.orders=1; renderAllOrdersTable()" class="bg-adm-inner border border-adm-line rounded-lg px-2.5 py-1.5 text-white">
              <option value="all">Semua Status</option><option value="PENDING">PENDING</option><option value="DIPROSES">DIPROSES</option><option value="SELESAI">SELESAI</option><option value="DITOLAK">DITOLAK</option><option value="KEDALUWARSA">KEDALUWARSA</option>
            </select>
          </div>
        </div>
        <div class="overflow-x-auto adm-scroll">
          <table class="w-full min-w-[720px] text-left text-xs border-collapse">
            <thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2.5 px-3 font-semibold">Kode</th><th class="py-2.5 px-3 font-semibold">Pelanggan</th><th class="py-2.5 px-3 font-semibold">Layanan &amp; Item</th><th class="py-2.5 px-3 font-semibold">Tujuan</th><th class="py-2.5 px-3 font-semibold">Total</th><th class="py-2.5 px-3 font-semibold">Status</th></tr></thead>
            <tbody id="adm-all-orders-tbody" class="divide-y divide-adm-line"></tbody>
          </table>
        </div>
        <div id="adm-orders-pager" class="flex items-center justify-between pt-2 border-t border-adm-line text-xs text-zinc-400"></div>
      </div>

      <!-- PANEL: PRODUK TOP UP -->
      <div id="adm-panel-topup" class="hidden rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-adm-line pb-3">
          <div><h3 class="text-sm font-bold text-white">Kelola Produk Top Up Game</h3><p class="text-[11px] text-zinc-500 mt-0.5">Perubahan harga langsung tersimpan di database</p></div>
          <div class="flex flex-wrap items-center gap-2 text-xs">
            <select id="adm-game-select" onchange="ADM.page.topup=1; renderAdminTopupItems()" class="bg-adm-inner border border-adm-line rounded-lg px-3 py-1.5 text-white"></select>
            <input type="text" id="adm-tu-search" oninput="ADM.page.topup=1; renderAdminTopupItems()" placeholder="Cari nominal..." class="bg-adm-inner border border-adm-line rounded-lg px-3 py-1.5 text-white w-36 focus:outline-none focus:border-accent-500">
          </div>
        </div>
        <div class="overflow-x-auto adm-scroll">
          <table class="w-full min-w-[560px] text-left text-xs border-collapse">
            <thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2.5 px-3 font-semibold">Nama Item</th><th class="py-2.5 px-3 font-semibold">Kategori</th><th class="py-2.5 px-3 font-semibold">Harga Jual</th><th class="py-2.5 px-3 font-semibold text-right">Aksi</th></tr></thead>
            <tbody id="adm-topup-tbody" class="divide-y divide-adm-line"></tbody>
          </table>
        </div>
        <div id="adm-topup-pager" class="flex items-center justify-between pt-2 border-t border-adm-line text-xs text-zinc-400"></div>
        <div class="pt-3 border-t border-adm-line flex flex-wrap gap-2 text-xs">
          <input type="text" id="adm-new-tu-name" placeholder="Nama Item Baru (mis. 1000 Diamonds)" class="flex-1 min-w-[180px] bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500">
          <input type="number" id="adm-new-tu-price" placeholder="Harga (Rp)" class="w-32 bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono focus:outline-none focus:border-accent-500">
          <button onclick="adminAddTopupItem()" class="px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold transition-colors">+ Tambah Item</button>
        </div>
      </div>

      <!-- PANEL: PAKET JASA JOKI -->
      <div id="adm-panel-joki" class="hidden rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-adm-line pb-3">
          <div><h3 class="text-sm font-bold text-white">Kelola Layanan &amp; Paket Jasa Joki</h3><p class="text-[11px] text-zinc-500 mt-0.5">Sinkron otomatis dengan halaman Jasa Joki pelanggan</p></div>
          <input type="text" id="adm-jk-search" oninput="ADM.page.joki=1; renderAdminJokiItems()" placeholder="Cari paket joki..." class="bg-adm-inner border border-adm-line rounded-lg px-3 py-1.5 text-xs text-white w-44 focus:outline-none focus:border-accent-500">
        </div>
        <div class="overflow-x-auto adm-scroll">
          <table class="w-full min-w-[560px] text-left text-xs border-collapse">
            <thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2.5 px-3 font-semibold">Nama Layanan / Paket</th><th class="py-2.5 px-3 font-semibold">Tipe</th><th class="py-2.5 px-3 font-semibold">Tarif</th><th class="py-2.5 px-3 font-semibold text-right">Aksi</th></tr></thead>
            <tbody id="adm-joki-tbody" class="divide-y divide-adm-line"></tbody>
          </table>
        </div>
        <div id="adm-joki-pager" class="flex items-center justify-between pt-2 border-t border-adm-line text-xs text-zinc-400"></div>
        <div class="pt-3 border-t border-adm-line flex flex-wrap gap-2 text-xs">
          <input type="text" id="adm-new-jk-name" placeholder="Nama Paket Joki Baru" class="flex-1 min-w-[180px] bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500">
          <input type="number" id="adm-new-jk-price" placeholder="Tarif (Rp)" class="w-32 bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono focus:outline-none focus:border-accent-500">
          <button onclick="adminAddJokiItem()" class="px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold transition-colors">+ Tambah Paket</button>
        </div>
      </div>

      <!-- PANEL: STOK JB AKUN + CONSIGNMENTS -->
      <div id="adm-panel-accounts" class="hidden space-y-4">
        <div class="rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-adm-line pb-3">
            <div><h3 class="text-sm font-bold text-white">Manajemen Stok JB Akun</h3><p class="text-[11px] text-zinc-500 mt-0.5">Kelola listing akun yang tampil di marketplace</p></div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <input type="text" id="adm-acc-search" oninput="ADM.page.accounts=1; renderAdminAccountsTable()" placeholder="Cari kode/judul..." class="bg-adm-inner border border-adm-line rounded-lg px-3 py-1.5 text-white w-40 focus:outline-none focus:border-accent-500">
              <select id="adm-acc-status-filter" onchange="ADM.page.accounts=1; renderAdminAccountsTable()" class="bg-adm-inner border border-adm-line rounded-lg px-2.5 py-1.5 text-white">
                <option value="all">Semua Status</option><option value="READY">READY</option><option value="RESERVED">RESERVED</option><option value="SOLD">SOLD</option>
              </select>
              <button onclick="openModalAddAccount()" class="px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold transition-colors">+ Tambah Akun</button>
            </div>
          </div>
          <div class="overflow-x-auto adm-scroll">
            <table class="w-full min-w-[820px] text-left text-xs border-collapse">
              <thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2.5 px-3 font-semibold">Kode</th><th class="py-2.5 px-3 font-semibold">Game</th><th class="py-2.5 px-3 font-semibold">Judul Akun</th><th class="py-2.5 px-3 font-semibold">Spek</th><th class="py-2.5 px-3 font-semibold">Harga</th><th class="py-2.5 px-3 font-semibold">Status</th><th class="py-2.5 px-3 font-semibold text-right">Aksi</th></tr></thead>
              <tbody id="adm-accounts-tbody" class="divide-y divide-adm-line"></tbody>
            </table>
          </div>
          <div id="adm-accounts-pager" class="flex items-center justify-between pt-2 border-t border-adm-line text-xs text-zinc-400"></div>
        </div>

        <div class="rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
          <div class="border-b border-adm-line pb-3">
            <h3 class="text-sm font-bold text-white">Pengajuan Titip Jual Akun</h3>
            <p class="text-[11px] text-zinc-500 mt-0.5">Pengajuan dari pelanggan marketplace — setujui untuk langsung posting ke katalog</p>
          </div>
          <div class="overflow-x-auto adm-scroll">
            <table class="w-full min-w-[680px] text-left text-xs border-collapse">
              <thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2.5 px-3 font-semibold">Game</th><th class="py-2.5 px-3 font-semibold">Judul Akun</th><th class="py-2.5 px-3 font-semibold">Harga</th><th class="py-2.5 px-3 font-semibold">WhatsApp</th><th class="py-2.5 px-3 font-semibold">Status</th><th class="py-2.5 px-3 font-semibold text-right">Aksi</th></tr></thead>
              <tbody id="adm-consignments-tbody" class="divide-y divide-adm-line"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- PANEL: LAPORAN OWNER -->
      <div id="adm-panel-report" class="hidden space-y-4">
        <div class="rounded-2xl bg-adm-card border border-adm-line p-5">
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
              <h3 class="text-base font-bold text-white">Rekapitulasi Laporan Penjualan <span class="text-accent-400">(Khusus Owner)</span></h3>
              <p class="text-xs text-zinc-500 mt-0.5">Dihitung otomatis dari transaksi Top Up, Jasa Joki, dan JB Akun berstatus selesai berdasarkan tanggal lunas (fallback tanggal order).</p>
              <p id="rep-meta" class="text-[10px] text-zinc-500 mt-1"></p>
            </div>
            <div id="owner-report-controls" class="flex flex-wrap items-center gap-2">
              <label class="flex items-center gap-2 bg-adm-inner border border-adm-line rounded-lg px-2.5 py-1.5">
                <i class="fa-regular fa-calendar text-[11px] text-zinc-500"></i>
                <select id="rep-period" onchange="renderOwnerReport()" class="bg-transparent text-xs text-white focus:outline-none">
                  <option value="7">7 Hari Terakhir</option><option value="30" selected>30 Hari Terakhir</option><option value="90">90 Hari Terakhir</option><option value="all">Semua Waktu</option>
                </select>
              </label>
              <div id="owner-export-btns" class="flex items-center gap-2">
                <button id="rep-pdf-btn" onclick="exportReportPdf()" class="px-3.5 py-2 rounded-lg bg-red-600 hover:bg-red-500 disabled:opacity-60 disabled:cursor-wait text-white font-bold text-xs flex items-center gap-1.5 transition-colors"><i class="fa-solid fa-file-pdf"></i> Cetak PDF</button>
                <button id="rep-excel-btn" onclick="exportReportExcel()" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs flex items-center gap-1.5 transition-colors"><i class="fa-solid fa-file-excel"></i> Ekspor Excel</button>
                <button onclick="exportReportCSV()" class="px-3 py-2 rounded-lg border border-adm-line bg-adm-inner hover:bg-surface-hover text-zinc-300 hover:text-white font-bold text-xs flex items-center gap-1.5 transition-colors" title="Unduh CSV (kompatibel Excel)"><i class="fa-solid fa-file-csv"></i> CSV</button>
              </div>
            </div>
          </div>
        </div>

        <div id="owner-report-content" class="hidden space-y-4">
          <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
            <div class="rounded-2xl bg-adm-card border border-adm-line p-4"><div class="flex items-center justify-between"><span class="text-[11px] text-zinc-500">Total Omset</span><span class="w-7 h-7 rounded-lg bg-emerald-500/10 border border-emerald-500/25 text-emerald-400 flex items-center justify-center"><i class="fa-solid fa-wallet text-[10px]"></i></span></div><strong id="rep-total-revenue" class="text-lg font-bold font-mono text-white mt-2 block">Rp 0</strong><span id="rep-total-count" class="text-[10px] text-zinc-500">0 transaksi selesai</span></div>
            <div class="rounded-2xl bg-adm-card border border-adm-line p-4"><div class="flex items-center justify-between"><span class="text-[11px] text-zinc-500">Estimasi Laba Bersih</span><span class="w-7 h-7 rounded-lg bg-accent-500/10 border border-accent-500/25 text-accent-400 flex items-center justify-center"><i class="fa-solid fa-chart-line text-[10px]"></i></span></div><strong id="rep-total-profit" class="text-lg font-bold font-mono text-emerald-400 mt-2 block">Rp 0</strong><span id="rep-profit-note" class="text-[10px] text-emerald-500">Estimasi 18% dari omset</span></div>
            <div class="rounded-2xl bg-adm-card border border-adm-line p-4"><div class="flex items-center justify-between"><span class="text-[11px] text-zinc-500">Rata-rata / Transaksi</span><span class="w-7 h-7 rounded-lg bg-sky-500/10 border border-sky-500/25 text-sky-400 flex items-center justify-center"><i class="fa-solid fa-receipt text-[10px]"></i></span></div><strong id="rep-avg-order" class="text-lg font-bold font-mono text-white mt-2 block">Rp 0</strong><span id="rep-avg-note" class="text-[10px] text-zinc-500">Dari 0 transaksi</span></div>
            <div class="rounded-2xl bg-adm-card border border-adm-line p-4"><div class="flex items-center justify-between"><span class="text-[11px] text-zinc-500">Hari Terbaik</span><span class="w-7 h-7 rounded-lg bg-purple-500/10 border border-purple-500/25 text-purple-400 flex items-center justify-center"><i class="fa-solid fa-trophy text-[10px]"></i></span></div><strong id="rep-best-day" class="text-sm font-bold text-white mt-2.5 block">-</strong><span id="rep-best-day-value" class="text-[10px] text-zinc-500">Belum ada transaksi</span></div>
          </div>

          <div class="grid grid-cols-1 xl:grid-cols-3 gap-3">
            <div class="xl:col-span-2 rounded-2xl bg-adm-card border border-adm-line p-5">
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-adm-line pb-3">
                <div><h3 class="text-sm font-bold text-white">Tren Omset</h3><p id="rep-period-label" class="text-[11px] text-zinc-500 mt-0.5">30 hari terakhir</p></div>
                <div class="text-right"><span class="text-[10px] text-zinc-500 block">Total periode</span><strong id="rep-trend-total" class="text-sm font-bold font-mono text-accent-400">Rp 0</strong></div>
              </div>
              <div id="rep-trend-chart" class="flex items-end gap-1 sm:gap-1.5 h-44 mt-4"></div>
            </div>
            <div class="rounded-2xl bg-adm-card border border-adm-line p-5">
              <div class="border-b border-adm-line pb-3"><h3 class="text-sm font-bold text-white">Komposisi Layanan</h3><p class="text-[11px] text-zinc-500 mt-0.5">Kontribusi omset per layanan</p></div>
              <div id="rep-service-composition" class="space-y-4 mt-4"></div>
            </div>
          </div>

          <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
            <div class="rounded-2xl bg-adm-card border border-adm-line p-5 space-y-3">
              <div class="flex items-center justify-between border-b border-adm-line pb-3"><div><h3 class="text-sm font-bold text-white">Produk Terlaris</h3><p class="text-[11px] text-zinc-500 mt-0.5">5 produk dengan omset tertinggi</p></div><i class="fa-solid fa-fire text-amber-400 text-sm"></i></div>
              <div class="overflow-x-auto adm-scroll"><table class="w-full min-w-[420px] text-left text-xs border-collapse"><thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2 px-3 font-semibold">Produk</th><th class="py-2 px-3 font-semibold">Terjual</th><th class="py-2 px-3 font-semibold text-right">Omset</th></tr></thead><tbody id="rep-top-products" class="divide-y divide-adm-line"></tbody></table></div>
            </div>
            <div class="rounded-2xl bg-adm-card border border-adm-line p-5 space-y-3">
              <div class="flex items-center justify-between border-b border-adm-line pb-3"><div><h3 class="text-sm font-bold text-white">Metode Pembayaran</h3><p class="text-[11px] text-zinc-500 mt-0.5">Distribusi transaksi selesai</p></div><i class="fa-solid fa-credit-card text-sky-400 text-sm"></i></div>
              <div class="overflow-x-auto adm-scroll"><table class="w-full min-w-[420px] text-left text-xs border-collapse"><thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2 px-3 font-semibold">Metode</th><th class="py-2 px-3 font-semibold">Transaksi</th><th class="py-2 px-3 font-semibold text-right">Nominal</th></tr></thead><tbody id="rep-payment-table" class="divide-y divide-adm-line"></tbody></table></div>
            </div>
          </div>

          <div class="rounded-2xl bg-adm-card border border-adm-line p-5 space-y-3">
            <div class="flex items-center justify-between border-b border-adm-line pb-3"><div><h3 class="text-sm font-bold text-white">Transaksi Selesai Terbaru</h3><p id="rep-status-note" class="text-[11px] text-zinc-500 mt-0.5">0 pending • 0 diproses • 0 ditolak • 0 kedaluwarsa</p></div><button onclick="switchAdminSub('orders')" class="text-[11px] text-accent-400 hover:underline">Lihat semua pesanan <i class="fa-solid fa-arrow-right text-[9px] ml-1"></i></button></div>
            <div class="overflow-x-auto adm-scroll"><table class="w-full min-w-[780px] text-left text-xs border-collapse"><thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2 px-3 font-semibold">Kode</th><th class="py-2 px-3 font-semibold">Pelanggan</th><th class="py-2 px-3 font-semibold">Item</th><th class="py-2 px-3 font-semibold">Metode</th><th class="py-2 px-3 font-semibold text-right">Total</th><th class="py-2 px-3 font-semibold text-right">Tanggal</th></tr></thead><tbody id="rep-recent-orders" class="divide-y divide-adm-line"></tbody></table></div>
          </div>
        </div>

        <div id="owner-locked-notice" class="hidden p-4 rounded-xl bg-adm-inner border border-adm-line text-xs text-zinc-400 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div class="flex items-center gap-2.5">
            <i class="fa-solid fa-lock text-accent-500 text-sm"></i>
            <span>Menu rekapitulasi omset dan ekspor laporan hanya dapat dibuka oleh akun dengan peran <strong class="text-white">OWNER (Pemilik Toko)</strong>. Silakan logout dan masuk menggunakan akun <code class="text-accent-400">owner / owner123</code>.</span>
          </div>
          <button onclick="logoutAdmin()" class="px-3.5 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs whitespace-nowrap transition-colors">Login sebagai Owner</button>
        </div>
      </div>

      <!-- PANEL: MANAJEMEN GAME -->
      <div id="adm-panel-games" class="hidden rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-adm-line pb-3">
          <div><h3 class="text-sm font-bold text-white">Manajemen Game</h3><p class="text-[11px] text-zinc-500 mt-0.5">Tambah, ubah, dan hapus game pada katalog top up</p></div>
          <button onclick="openGameModal()" class="px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs transition-colors"><i class="fa-solid fa-plus mr-1"></i> Tambah Game</button>
        </div>
        <div class="overflow-x-auto adm-scroll"><table class="w-full min-w-[720px] text-left text-xs border-collapse"><thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2.5 px-3 font-semibold">Kode</th><th class="py-2.5 px-3 font-semibold">Nama Game</th><th class="py-2.5 px-3 font-semibold">Publisher</th><th class="py-2.5 px-3 font-semibold">Kategori</th><th class="py-2.5 px-3 font-semibold">Jumlah Item</th><th class="py-2.5 px-3 font-semibold text-right">Aksi</th></tr></thead><tbody id="adm-games-tbody" class="divide-y divide-adm-line"></tbody></table></div>
      </div>

      <!-- PANEL: METODE PEMBAYARAN -->
      <div id="adm-panel-payments" class="hidden rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-adm-line pb-3">
          <div><h3 class="text-sm font-bold text-white">Metode Pembayaran</h3><p class="text-[11px] text-zinc-500 mt-0.5">Kelola channel pembayaran, biaya admin, dan nomor rekening</p></div>
          <button onclick="openPaymentModal()" class="px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs transition-colors"><i class="fa-solid fa-plus mr-1"></i> Tambah Metode</button>
        </div>
        <div class="overflow-x-auto adm-scroll"><table class="w-full min-w-[760px] text-left text-xs border-collapse"><thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2.5 px-3 font-semibold">Nama</th><th class="py-2.5 px-3 font-semibold">Tipe</th><th class="py-2.5 px-3 font-semibold">Biaya Admin</th><th class="py-2.5 px-3 font-semibold">Nomor / Rekening</th><th class="py-2.5 px-3 font-semibold">Status</th><th class="py-2.5 px-3 font-semibold text-right">Aksi</th></tr></thead><tbody id="adm-payments-tbody" class="divide-y divide-adm-line"></tbody></table></div>
      </div>

      <!-- PANEL: VOUCHER & PROMO -->
      <div id="adm-panel-vouchers" class="hidden rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-adm-line pb-3">
          <div><h3 class="text-sm font-bold text-white">Voucher &amp; Promo</h3><p class="text-[11px] text-zinc-500 mt-0.5">Buat kode diskon untuk pelanggan saat checkout</p></div>
          <button onclick="openVoucherModal()" class="px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs transition-colors"><i class="fa-solid fa-plus mr-1"></i> Buat Voucher</button>
        </div>
        <div class="overflow-x-auto adm-scroll"><table class="w-full min-w-[720px] text-left text-xs border-collapse"><thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2.5 px-3 font-semibold">Kode</th><th class="py-2.5 px-3 font-semibold">Tipe Diskon</th><th class="py-2.5 px-3 font-semibold">Nilai</th><th class="py-2.5 px-3 font-semibold">Min. Transaksi</th><th class="py-2.5 px-3 font-semibold">Pemakaian</th><th class="py-2.5 px-3 font-semibold">Status</th><th class="py-2.5 px-3 font-semibold text-right">Aksi</th></tr></thead><tbody id="adm-vouchers-tbody" class="divide-y divide-adm-line"></tbody></table></div>
      </div>

      <!-- PANEL: MANAJEMEN PENGGUNA -->
      <div id="adm-panel-users" class="hidden rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-adm-line pb-3">
          <div><h3 class="text-sm font-bold text-white">Manajemen Pengguna</h3><p class="text-[11px] text-zinc-500 mt-0.5">Kelola akun pelanggan, admin, dan owner</p></div>
          <div class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" id="adm-user-search" oninput="renderUsers()" placeholder="Cari nama / username..." class="bg-adm-inner border border-adm-line rounded-lg px-3 py-1.5 text-white w-48 focus:outline-none focus:border-accent-500">
            <button onclick="openUserModal()" class="px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold transition-colors"><i class="fa-solid fa-plus mr-1"></i> Tambah Pengguna</button>
          </div>
        </div>
        <div class="overflow-x-auto adm-scroll"><table class="w-full min-w-[720px] text-left text-xs border-collapse"><thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2.5 px-3 font-semibold">Nama</th><th class="py-2.5 px-3 font-semibold">Username</th><th class="py-2.5 px-3 font-semibold">Role</th><th class="py-2.5 px-3 font-semibold">Provider</th><th class="py-2.5 px-3 font-semibold text-right">Aksi</th></tr></thead><tbody id="adm-users-tbody" class="divide-y divide-adm-line"></tbody></table></div>
      </div>

      <!-- PANEL: PENGATURAN TOKO -->
      <div id="adm-panel-settings" class="hidden rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
        <div class="border-b border-adm-line pb-3"><h3 class="text-sm font-bold text-white">Pengaturan Toko</h3><p class="text-[11px] text-zinc-500 mt-0.5">Informasi ini dipakai untuk identitas toko dan kontak layanan pelanggan</p></div>
        <form onsubmit="saveStoreSettings(event)" class="space-y-4 text-xs">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div><label class="text-zinc-400 block mb-1">Nama Toko</label><input type="text" id="set-store-name" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500"></div>
            <div><label class="text-zinc-400 block mb-1">Tagline</label><input type="text" id="set-store-tagline" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500"></div>
            <div><label class="text-zinc-400 block mb-1">Nomor WhatsApp CS</label><input type="text" id="set-store-wa" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono focus:outline-none focus:border-accent-500"></div>
            <div><label class="text-zinc-400 block mb-1">Email CS</label><input type="email" id="set-store-email" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500"></div>
            <div><label class="text-zinc-400 block mb-1">Alamat</label><input type="text" id="set-store-address" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500"></div>
            <div><label class="text-zinc-400 block mb-1">Jam Operasional</label><input type="text" id="set-store-hours" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500"></div>
            <div><label class="text-zinc-400 block mb-1">URL Instagram</label><input type="url" id="set-store-instagram" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500"></div>
            <div><label class="text-zinc-400 block mb-1">URL TikTok</label><input type="url" id="set-store-tiktok" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500"></div>
          </div>
          <div><label class="text-zinc-400 block mb-1">Teks Pengumuman / Banner Toko</label><textarea id="set-store-announcement" rows="2" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500 resize-none"></textarea></div>
          <label class="flex items-center gap-2.5 p-3 rounded-xl bg-adm-inner border border-adm-line cursor-pointer">
            <input type="checkbox" id="set-store-maintenance" class="accent-amber-500 w-4 h-4">
            <span><span class="block font-semibold text-white">Mode Maintenance</span><span class="block text-[11px] text-zinc-500">Nonaktifkan checkout sementara pada storefront</span></span>
          </label>
          <div class="flex items-center gap-2 pt-1">
            <button type="submit" class="px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold transition-colors"><i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Pengaturan</button>
            <button type="button" onclick="loadStoreSettingsForm()" class="px-4 py-2 rounded-lg bg-adm-inner border border-adm-line hover:border-accent-500/40 text-zinc-300 font-semibold transition-colors">Reset Form</button>
          </div>
        </form>
      </div>

      <!-- PANEL: LOG AKTIVITAS -->
      <div id="adm-panel-logs" class="hidden rounded-2xl bg-adm-card border border-adm-line p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-adm-line pb-3">
          <div><h3 class="text-sm font-bold text-white">Log Aktivitas Admin</h3><p class="text-[11px] text-zinc-500 mt-0.5">Riwayat tindakan operator pada panel admin</p></div>
          <div class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" id="adm-log-search" oninput="renderLogs()" placeholder="Cari aktivitas..." class="bg-adm-inner border border-adm-line rounded-lg px-3 py-1.5 text-white w-44 focus:outline-none focus:border-accent-500">
            <button onclick="clearActivityLogs()" class="px-3 py-1.5 rounded-lg bg-adm-inner border border-adm-line hover:border-red-500/40 text-zinc-300 hover:text-red-400 font-semibold transition-colors"><i class="fa-solid fa-trash-can mr-1"></i> Bersihkan</button>
          </div>
        </div>
        <div class="overflow-x-auto adm-scroll"><table class="w-full min-w-[720px] text-left text-xs border-collapse"><thead><tr class="bg-adm-inner text-zinc-400 border-b border-adm-line"><th class="py-2.5 px-3 font-semibold">Waktu</th><th class="py-2.5 px-3 font-semibold">Aktor</th><th class="py-2.5 px-3 font-semibold">Aksi</th><th class="py-2.5 px-3 font-semibold">Detail</th></tr></thead><tbody id="adm-logs-tbody" class="divide-y divide-adm-line"></tbody></table></div>
      </div>

    </main>

    <footer class="border-t border-adm-line px-4 sm:px-6 py-4 text-[10px] text-zinc-600 flex flex-col sm:flex-row items-center justify-between gap-2">
      <span>&copy; 2026 REXAR STORE — Admin Control Panel</span>
      <span class="font-mono">Laravel 12 Backend • Database Terhubung</span>
    </footer>
  </div>

  <!-- MODAL: TAMBAH / EDIT AKUN JB -->
  <div id="modal-add-account" class="fixed inset-0 z-[60] bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-adm-card border border-adm-line rounded-2xl max-w-2xl w-full p-6 space-y-4 relative my-8">
      <div class="flex items-center justify-between border-b border-adm-line pb-3">
        <h3 id="modal-add-account-title" class="text-sm font-bold text-white">Tambah Stok Akun Baru ke Marketplace</h3>
        <button onclick="closeModalAddAccount()" class="w-8 h-8 rounded-lg text-zinc-400 hover:text-white hover:bg-white/5 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <form onsubmit="saveNewAccountFromModal(event)" class="space-y-3 text-xs">
        <input type="hidden" id="add-acc-edit-id">
        <div class="grid grid-cols-2 gap-3">
          <div><label class="text-zinc-400 block mb-1">Game</label><select id="add-acc-game" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"><option value="MLBB">Mobile Legends</option><option value="FF">Free Fire</option><option value="PUBG">PUBG Mobile</option></select></div>
          <div><label class="text-zinc-400 block mb-1">Tier / Rank</label><select id="add-acc-tier" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"><option value="Immortal">Mythical Immortal</option><option value="Glory">Mythical Glory</option><option value="Mythic">Mythic</option><option value="Master">Master (FF)</option></select></div>
        </div>
        <div><label class="text-zinc-400 block mb-1">Judul Listing Akun</label><input type="text" id="add-acc-title" required placeholder="[MLBB] Sultan 350 Skin | KOF Chou | WR 68%" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500"></div>
        <div class="grid grid-cols-3 gap-2">
          <div><label class="text-zinc-400 block mb-1">Total Hero</label><input type="number" id="add-acc-hero" value="120" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono"></div>
          <div><label class="text-zinc-400 block mb-1">Total Skin</label><input type="number" id="add-acc-skin" value="250" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono"></div>
          <div><label class="text-zinc-400 block mb-1">Winrate</label><input type="text" id="add-acc-wr" value="65.4%" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono"></div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div><label class="text-zinc-400 block mb-1">Status Bind</label><select id="add-acc-bind" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"><option value="Monsep (Moonton Sepaket) Email Siap Ganti">Monsep (Moonton Sepaket)</option><option value="All Unbind 3rd Party Bersih">All Unbind (No Minus)</option></select></div>
          <div><label class="text-zinc-400 block mb-1">Harga Jual (Rp)</label><input type="number" id="add-acc-price" value="950000" required class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono"></div>
        </div>
        <div class="pt-3 border-t border-adm-line">
          <div class="flex items-center justify-between gap-2">
            <div>
              <span class="text-zinc-200 font-semibold block">Screenshot Akun</span>
              <span class="text-[10px] text-zinc-500">Opsional • JPG/PNG/WebP maks 2 MB per gambar, tampil di galeri detail JB Akun</span>
            </div>
            <span id="add-acc-shot-count" class="text-[10px] font-mono text-zinc-500 whitespace-nowrap">0/4 terisi</span>
          </div>
          <div id="add-acc-slots" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mt-2.5"></div>
        </div>
        <button type="submit" id="add-acc-submit" class="w-full py-2.5 rounded-lg bg-accent-500 hover:bg-accent-400 disabled:opacity-50 text-zinc-950 font-bold text-xs mt-2 transition-colors">Simpan &amp; Posting ke Marketplace</button>
      </form>
    </div>
  </div>

  <!-- MODAL: AUDIT PEMBAYARAN -->
  <div id="modal-audit" class="fixed inset-0 z-[60] bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-adm-card border border-adm-line rounded-2xl max-w-2xl w-full p-6 space-y-4 my-8">
      <div class="flex items-center justify-between border-b border-adm-line pb-3 gap-3">
        <div class="min-w-0"><h3 class="text-base font-bold text-white">Detail Audit Pembayaran</h3><span id="audit-code" class="text-xs font-mono text-accent-400">-</span></div>
        <div class="flex items-center gap-2 flex-shrink-0"><span id="audit-status" class="bg-accent-500/20 text-accent-400 text-xs font-bold px-2.5 py-0.5 rounded border border-accent-500/30">PENDING</span><button onclick="closeAuditModal()" class="w-8 h-8 rounded-lg text-zinc-400 hover:text-white hover:bg-white/5 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button></div>
      </div>
      <div class="bg-adm-inner border border-emerald-500/30 rounded-xl p-3.5 space-y-2 text-xs">
        <span class="font-bold text-emerald-400 block">Validasi Mutasi &amp; ID Transaksi:</span>
        <div class="flex items-start gap-2 text-zinc-300"><i class="fa-solid fa-check text-emerald-400 mt-0.5"></i><div><span>ID Referensi: <strong id="audit-proof-code" class="text-white font-mono">-</strong></span></div></div>
        <div class="flex items-start gap-2 text-zinc-300"><i class="fa-solid fa-check text-emerald-400 mt-0.5"></i><div><span>Nominal Transfer: <strong id="audit-amount-check" class="text-accent-400 font-mono">-</strong></span></div></div>
      </div>
      <div class="grid grid-cols-2 gap-3 text-xs bg-adm-inner p-3.5 rounded-xl border border-adm-line">
        <div><span class="text-zinc-500 block">Pelanggan:</span><span id="audit-cust" class="font-bold text-white">-</span></div>
        <div><span class="text-zinc-500 block">Layanan / Produk:</span><span id="audit-item" class="font-bold text-white">-</span></div>
        <div class="col-span-2 sm:col-span-1"><span class="text-zinc-500 block">Data Tujuan / Login:</span><span id="audit-dest" class="font-mono text-zinc-200 break-words">-</span></div>
        <div><span class="text-zinc-500 block">Metode Pembayaran:</span><span id="audit-pay" class="font-bold text-white">-</span><span id="audit-payment-status" class="block text-[10px] font-mono text-accent-400 mt-0.5"></span></div>
        <div id="audit-cred-wrap" class="hidden col-span-2"><span class="text-zinc-500 block">Password Akun Joki (terenkripsi):</span><span id="audit-password" class="font-mono font-bold text-amber-400 break-all">-</span></div>
      </div>
      <div class="grid grid-cols-2 gap-3 pt-1">
        <button id="audit-approve-btn" onclick="adminApproveOrder()" class="py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs flex items-center justify-center gap-1.5 transition-colors"><i class="fa-solid fa-check"></i> Setujui &amp; Proses</button>
        <button onclick="adminRejectOrder()" class="py-2.5 rounded-lg bg-red-600 hover:bg-red-500 text-white font-bold text-xs flex items-center justify-center gap-1.5 transition-colors"><i class="fa-solid fa-xmark"></i> Tolak Pembayaran</button>
      </div>
    </div>
  </div>

  <!-- MODAL: GAME -->
  <div id="modal-game" class="fixed inset-0 z-[60] bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-adm-card border border-adm-line rounded-2xl max-w-md w-full p-6 space-y-4 my-8">
      <div class="flex items-center justify-between border-b border-adm-line pb-3"><h3 id="modal-game-title" class="text-sm font-bold text-white">Tambah Game</h3><button onclick="closeGameModal()" class="w-8 h-8 rounded-lg text-zinc-400 hover:text-white hover:bg-white/5 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button></div>
      <form onsubmit="saveGameFromModal(event)" class="space-y-3 text-xs">
        <input type="hidden" id="game-edit-id">
        <div class="grid grid-cols-2 gap-3">
          <div><label class="text-zinc-400 block mb-1">Kode Game</label><input type="text" id="game-code" required placeholder="MLBB" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono uppercase"></div>
          <div><label class="text-zinc-400 block mb-1">Kategori</label><select id="game-category" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"><option value="moba">MOBA</option><option value="fps">Battle Royale &amp; FPS</option><option value="rpg">RPG &amp; Lainnya</option></select></div>
        </div>
        <div><label class="text-zinc-400 block mb-1">Nama Game</label><input type="text" id="game-name" required placeholder="Mobile Legends: Bang Bang" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"></div>
        <div class="grid grid-cols-2 gap-3">
          <div><label class="text-zinc-400 block mb-1">Publisher</label><input type="text" id="game-publisher" placeholder="Moonton" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"></div>
          <div><label class="text-zinc-400 block mb-1">Ikon</label><select id="game-icon" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"><option value="fa-gamepad">Gamepad</option><option value="fa-crown">Crown</option><option value="fa-fire">Fire</option><option value="fa-crosshairs">Crosshairs</option><option value="fa-wand-sparkles">Magic</option><option value="fa-shield-halved">Shield</option><option value="fa-chess-king">Chess King</option><option value="fa-bullseye">Bullseye</option><option value="fa-cubes">Cubes</option></select></div>
        </div>
        <div class="grid grid-cols-2 gap-2 pt-1"><button type="button" onclick="closeGameModal()" class="py-2.5 rounded-lg bg-adm-inner border border-adm-line text-zinc-300 font-semibold">Batal</button><button type="submit" class="py-2.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold">Simpan Game</button></div>
      </form>
    </div>
  </div>

  <!-- MODAL: METODE PEMBAYARAN -->
  <div id="modal-payment" class="fixed inset-0 z-[60] bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-adm-card border border-adm-line rounded-2xl max-w-md w-full p-6 space-y-4 my-8">
      <div class="flex items-center justify-between border-b border-adm-line pb-3"><h3 id="modal-payment-title" class="text-sm font-bold text-white">Tambah Metode Pembayaran</h3><button onclick="closePaymentModal()" class="w-8 h-8 rounded-lg text-zinc-400 hover:text-white hover:bg-white/5 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button></div>
      <form onsubmit="savePaymentFromModal(event)" class="space-y-3 text-xs">
        <input type="hidden" id="pay-edit-id">
        <div><label class="text-zinc-400 block mb-1">Nama Metode</label><input type="text" id="pay-name" required placeholder="DANA E-Wallet" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"></div>
        <div class="grid grid-cols-2 gap-3">
          <div><label class="text-zinc-400 block mb-1">Tipe</label><select id="pay-type" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"><option value="qris">QRIS</option><option value="ewallet">E-Wallet</option><option value="bank">Transfer Bank</option></select></div>
          <div><label class="text-zinc-400 block mb-1">Biaya Admin (Rp)</label><input type="number" id="pay-fee" value="0" min="0" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono"></div>
        </div>
        <div><label class="text-zinc-400 block mb-1">Nomor / Rekening Tujuan</label><input type="text" id="pay-account" placeholder="081234567890" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"></div>
        <label class="flex items-center gap-2.5 p-2.5 rounded-lg bg-adm-inner border border-adm-line cursor-pointer"><input type="checkbox" id="pay-active" checked class="accent-amber-500 w-4 h-4"><span class="font-semibold text-white">Aktifkan metode ini</span></label>
        <div class="grid grid-cols-2 gap-2 pt-1"><button type="button" onclick="closePaymentModal()" class="py-2.5 rounded-lg bg-adm-inner border border-adm-line text-zinc-300 font-semibold">Batal</button><button type="submit" class="py-2.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold">Simpan Metode</button></div>
      </form>
    </div>
  </div>

  <!-- MODAL: VOUCHER -->
  <div id="modal-voucher" class="fixed inset-0 z-[60] bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-adm-card border border-adm-line rounded-2xl max-w-md w-full p-6 space-y-4 my-8">
      <div class="flex items-center justify-between border-b border-adm-line pb-3"><h3 id="modal-voucher-title" class="text-sm font-bold text-white">Buat Voucher</h3><button onclick="closeVoucherModal()" class="w-8 h-8 rounded-lg text-zinc-400 hover:text-white hover:bg-white/5 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button></div>
      <form onsubmit="saveVoucherFromModal(event)" class="space-y-3 text-xs">
        <input type="hidden" id="voucher-edit-code">
        <div><label class="text-zinc-400 block mb-1">Kode Voucher</label><input type="text" id="voucher-code" required placeholder="REXAR10" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono uppercase"></div>
        <div class="grid grid-cols-2 gap-3">
          <div><label class="text-zinc-400 block mb-1">Tipe Diskon</label><select id="voucher-type" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"><option value="percent">Persen (%)</option><option value="nominal">Nominal (Rp)</option></select></div>
          <div><label class="text-zinc-400 block mb-1">Nilai Diskon</label><input type="number" id="voucher-value" required value="10" min="1" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono"></div>
        </div>
        <div><label class="text-zinc-400 block mb-1">Minimal Transaksi (Rp)</label><input type="number" id="voucher-min" value="0" min="0" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono"></div>
        <label class="flex items-center gap-2.5 p-2.5 rounded-lg bg-adm-inner border border-adm-line cursor-pointer"><input type="checkbox" id="voucher-active" checked class="accent-amber-500 w-4 h-4"><span class="font-semibold text-white">Aktifkan voucher ini</span></label>
        <div class="grid grid-cols-2 gap-2 pt-1"><button type="button" onclick="closeVoucherModal()" class="py-2.5 rounded-lg bg-adm-inner border border-adm-line text-zinc-300 font-semibold">Batal</button><button type="submit" class="py-2.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold">Simpan Voucher</button></div>
      </form>
    </div>
  </div>

  <!-- MODAL: PENGGUNA -->
  <div id="modal-user" class="fixed inset-0 z-[60] bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-adm-card border border-adm-line rounded-2xl max-w-md w-full p-6 space-y-4 my-8">
      <div class="flex items-center justify-between border-b border-adm-line pb-3"><h3 id="modal-user-title" class="text-sm font-bold text-white">Tambah Pengguna</h3><button onclick="closeUserModal()" class="w-8 h-8 rounded-lg text-zinc-400 hover:text-white hover:bg-white/5 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button></div>
      <form onsubmit="saveUserFromModal(event)" class="space-y-3 text-xs">
        <input type="hidden" id="user-edit-id">
        <div><label class="text-zinc-400 block mb-1">Nama Lengkap</label><input type="text" id="user-name" required placeholder="Nama pengguna" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"></div>
        <div class="grid grid-cols-2 gap-3">
          <div><label class="text-zinc-400 block mb-1">Username</label><input type="text" id="user-username" required placeholder="username" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"></div>
          <div><label class="text-zinc-400 block mb-1">Role</label><select id="user-role" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white"><option value="MEMBER">Member</option><option value="ADMIN">Admin</option><option value="OWNER">Owner</option></select></div>
        </div>
        <div><label class="text-zinc-400 block mb-1">Password <span class="text-zinc-600">(kosongkan jika tidak diubah)</span></label><input type="text" id="user-password" placeholder="••••••" class="w-full bg-adm-inner border border-adm-line rounded-lg px-3 py-2 text-white font-mono"></div>
        <div class="grid grid-cols-2 gap-2 pt-1"><button type="button" onclick="closeUserModal()" class="py-2.5 rounded-lg bg-adm-inner border border-adm-line text-zinc-300 font-semibold">Batal</button><button type="submit" class="py-2.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold">Simpan Pengguna</button></div>
      </form>
    </div>
  </div>

  <div id="toast-shelf" class="fixed bottom-5 right-5 z-[70] flex flex-col gap-2 pointer-events-none"></div>

  <script>
    const BOOTSTRAP = @json($initialAdminData);
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const ADM = {
      ...BOOTSTRAP,
      selectedAudit: null,
      currentTab: 'dashboard',
      page: { verify: 1, orders: 1, topup: 1, joki: 1, accounts: 1 },
      perPage: 5
    };

    const ADMIN_TAB_META = {
      dashboard: ['Dashboard', 'Ringkasan operasional toko hari ini'],
      verify: ['Verifikasi Pembayaran', 'Audit bukti transfer, tindak lanjuti pembayaran Midtrans, dan selesaikan pesanan'],
      orders: ['Semua Pesanan', 'Kelola status seluruh transaksi pelanggan'],
      topup: ['Produk Top Up', 'Atur katalog game dan harga nominal'],
      joki: ['Paket Jasa Joki', 'Atur tarif layanan joki rank'],
      accounts: ['Stok JB Akun', 'Kelola listing akun marketplace'],
      games: ['Manajemen Game', 'Tambah, ubah, dan hapus game pada katalog'],
      payments: ['Metode Pembayaran', 'Kelola channel pembayaran dan rekening'],
      vouchers: ['Voucher & Promo', 'Atur kode diskon untuk pelanggan'],
      users: ['Manajemen Pengguna', 'Kelola akun member, admin, dan owner'],
      report: ['Laporan Owner', 'Rekapitulasi omset dan laba toko'],
      settings: ['Pengaturan Toko', 'Identitas toko dan kontak layanan pelanggan'],
      logs: ['Log Aktivitas', 'Riwayat tindakan operator pada panel admin']
    };

    const ADM_NAV_BASE = 'w-full px-3 py-2.5 rounded-lg flex items-center justify-between gap-2 border text-left transition-colors text-xs';
    const ADM_NAV_ON = ' bg-accent-500/10 border-accent-500/30 text-accent-400 font-bold';
    const ADM_NAV_OFF = ' border-transparent text-zinc-400 hover:text-white hover:bg-white/5 font-medium';

    function esc(v) {
      return String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    async function apiFetch(url, options = {}) {
      const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;
      const headers = {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': CSRF_TOKEN,
        ...(options.body && !isFormData ? { 'Content-Type': 'application/json' } : {}),
        ...(options.headers || {})
      };
      const res = await fetch(url, { ...options, headers });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        const msg = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Terjadi kesalahan server.');
        throw new Error(msg);
      }
      return data;
    }

    async function refreshAdminData() {
      const fresh = await apiFetch('/api/admin/bootstrap');
      Object.assign(ADM, fresh);
      renderAdminAll();
    }

    function applyAdminRBAC() {
      if (!ADM.currentUser) return;
      const isOwner = ADM.currentUser.role === 'OWNER';
      const initials = ADM.currentUser.name.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase();

      document.getElementById('admin-operator-name').innerText = ADM.currentUser.name;
      document.getElementById('admin-operator-role').innerText = ADM.currentUser.role;
      document.getElementById('admin-sidebar-name').innerText = ADM.currentUser.name;
      document.getElementById('admin-sidebar-role').innerText = ADM.currentUser.role;
      document.getElementById('topbar-role-badge').innerText = ADM.currentUser.role;
      document.getElementById('admin-avatar').innerText = initials;

      document.getElementById('adm-report-lock-ico').classList.toggle('hidden', isOwner);
      document.getElementById('owner-report-controls').classList.toggle('hidden', !isOwner);
      document.getElementById('owner-export-btns').classList.toggle('hidden', !isOwner);
      document.getElementById('owner-report-content').classList.toggle('hidden', !isOwner);
      document.getElementById('owner-locked-notice').classList.toggle('hidden', isOwner);
    }

    async function logoutAdmin() {
      try {
        await apiFetch('/logout', { method: 'POST' });
      } catch (e) {}
      window.location.href = @json(route('login'));
    }

    function toggleAdminSidebar(open) {
      const sb = document.getElementById('admin-sidebar');
      const ov = document.getElementById('admin-overlay');
      const isOpen = typeof open === 'boolean' ? open : sb.classList.contains('-translate-x-full');
      sb.classList.toggle('-translate-x-full', !isOpen);
      ov.classList.toggle('hidden', !isOpen);
    }

    function switchAdminSub(tab) {
      if (!ADMIN_TAB_META[tab]) tab = 'dashboard';
      ADM.currentTab = tab;
      Object.keys(ADMIN_TAB_META).forEach(t => {
        const panel = document.getElementById(`adm-panel-${t}`);
        const nav = document.getElementById(`adm-nav-${t}`);
        if (panel) panel.classList.toggle('hidden', t !== tab);
        if (nav) nav.className = ADM_NAV_BASE + (t === tab ? ADM_NAV_ON : ADM_NAV_OFF);
      });
      const meta = ADMIN_TAB_META[tab];
      document.getElementById('adm-page-title').innerText = meta[0];
      document.getElementById('adm-page-subtitle').innerText = meta[1];
      if (window.innerWidth < 1024) toggleAdminSidebar(false);
      window.scrollTo({ top: 0, behavior: 'smooth' });

      if (tab === 'dashboard') renderDashboard();
      if (tab === 'verify') renderAdminOrders();
      if (tab === 'orders') renderAllOrdersTable();
      if (tab === 'topup') { populateAdminGameSelect(); renderAdminTopupItems(); }
      if (tab === 'joki') renderAdminJokiItems();
      if (tab === 'accounts') { renderAdminAccountsTable(); renderConsignmentsTable(); }
      if (tab === 'games') renderGames();
      if (tab === 'payments') renderPayments();
      if (tab === 'vouchers') renderVouchers();
      if (tab === 'users') renderUsers();
      if (tab === 'report') renderOwnerReport();
      if (tab === 'settings') loadStoreSettingsForm();
      if (tab === 'logs') renderLogs();
    }

    function renderPager(containerId, totalItems, currentPage, onPageFnName) {
      const el = document.getElementById(containerId);
      if (!el) return;
      const totalPages = Math.max(1, Math.ceil(totalItems / ADM.perPage));
      const start = totalItems === 0 ? 0 : ((currentPage - 1) * ADM.perPage) + 1;
      const end = Math.min(totalItems, currentPage * ADM.perPage);
      el.innerHTML = `
        <span class="text-[11px] text-zinc-500">Menampilkan ${start}–${end} dari ${totalItems} data</span>
        <div class="flex items-center gap-1.5">
          <button onclick="${onPageFnName}(${currentPage - 1})" ${currentPage <= 1 ? 'disabled' : ''} class="px-2.5 py-1 rounded bg-adm-inner border border-adm-line ${currentPage <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:border-accent-500 text-white'}">Prev</button>
          <span class="px-2 font-mono text-white">${currentPage} / ${totalPages}</span>
          <button onclick="${onPageFnName}(${currentPage + 1})" ${currentPage >= totalPages ? 'disabled' : ''} class="px-2.5 py-1 rounded bg-adm-inner border border-adm-line ${currentPage >= totalPages ? 'opacity-40 cursor-not-allowed' : 'hover:border-accent-500 text-white'}">Next</button>
        </div>
      `;
    }
    function setVerifyPage(p) { ADM.page.verify = Math.max(1, p); renderAdminOrders(); }
    function setOrdersPage(p) { ADM.page.orders = Math.max(1, p); renderAllOrdersTable(); }
    function setTopupPage(p) { ADM.page.topup = Math.max(1, p); renderAdminTopupItems(); }
    function setJokiPage(p) { ADM.page.joki = Math.max(1, p); renderAdminJokiItems(); }
    function setAccountsPage(p) { ADM.page.accounts = Math.max(1, p); renderAdminAccountsTable(); }

    function needsAdminAction(o) {
      return o.status === 'PENDING' || o.status === 'DIPROSES';
    }

    function statusPill(status) {
      const map = {
        PENDING: 'bg-amber-500/15 text-amber-400 border-amber-500/30',
        DIPROSES: 'bg-sky-500/15 text-sky-400 border-sky-500/30',
        SELESAI: 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
        DITOLAK: 'bg-red-500/15 text-red-400 border-red-500/30',
        KEDALUWARSA: 'bg-zinc-600/20 text-zinc-300 border-zinc-500/40'
      };
      return `<span class="text-[9px] font-bold px-1.5 py-0.5 rounded border ${map[status] || 'bg-white/5 text-zinc-400 border-white/10'}">${esc(status)}</span>`;
    }

    function paymentStatusPill(status) {
      const map = {
        PENDING: ['bg-amber-500/15 text-amber-400 border-amber-500/30', 'PENDING'],
        PAID: ['bg-emerald-500/15 text-emerald-400 border-emerald-500/30', 'PAID'],
        CHALLENGE: ['bg-sky-500/15 text-sky-400 border-sky-500/30', 'DIVERIFIKASI'],
        FAILED: ['bg-red-500/15 text-red-400 border-red-500/30', 'GAGAL'],
        CANCELLED: ['bg-red-500/15 text-red-400 border-red-500/30', 'DIBATALKAN'],
        EXPIRED: ['bg-zinc-600/20 text-zinc-300 border-zinc-500/40', 'KEDALUWARSA'],
        REFUNDED: ['bg-zinc-600/20 text-zinc-300 border-zinc-500/40', 'REFUND'],
        CHARGEBACK: ['bg-red-500/15 text-red-400 border-red-500/30', 'CHARGEBACK']
      };
      const [cls, label] = map[status] || ['bg-white/5 text-zinc-400 border-white/10', status || '-'];
      return `<span class="text-[9px] font-bold px-1.5 py-0.5 rounded border ${cls}">${esc(label)}</span>`;
    }

    function paymentProofPill(o) {
      if (o.paymentGateway === 'midtrans') return paymentStatusPill(o.paymentStatus || 'PENDING');
      return o.proofCode
        ? '<span class="text-[10px] font-bold px-2 py-0.5 rounded border bg-emerald-500/15 text-emerald-400 border-emerald-500/30">TERSEDIA</span>'
        : '<span class="text-[10px] font-bold px-2 py-0.5 rounded border bg-red-500/15 text-red-400 border-red-500/30">BELUM ADA</span>';
    }

    function updateAdminKPIs() {
      const pending = ADM.orders.filter(needsAdminAction).length;
      const readyAcc = ADM.accounts.filter(a => a.status === 'READY').length;
      document.getElementById('kpi-orders').innerText = ADM.orders.length;
      document.getElementById('kpi-pending').innerText = pending;
      document.getElementById('kpi-accounts').innerText = readyAcc;
      document.getElementById('kpi-services').innerText = ADM.gamesCatalog.length;
      const pendingBadge = document.getElementById('admin-pending-badge');
      const pendingBadgeTop = document.getElementById('admin-pending-badge-top');
      const pendingTopBtn = document.getElementById('admin-pending-top-btn');
      const dashPendingTotal = document.getElementById('dash-pending-total');
      if (pendingBadge) {
        pendingBadge.innerText = pending;
        pendingBadge.classList.toggle('hidden', pending === 0);
      }
      if (pendingBadgeTop) {
        pendingBadgeTop.innerText = pending;
        pendingBadgeTop.classList.toggle('hidden', pending === 0);
      }
      if (pendingTopBtn) pendingTopBtn.classList.toggle('is-active', pending > 0);
      if (dashPendingTotal) {
        dashPendingTotal.innerText = pending;
        dashPendingTotal.classList.toggle('hidden', pending === 0);
      }
      document.getElementById('admin-all-orders-count').innerText = ADM.orders.length;
      document.getElementById('admin-game-count').innerText = ADM.gamesCatalog.length;
      document.getElementById('admin-joki-count').innerText = ADM.jokiItems.length;
      document.getElementById('admin-acc-count').innerText = ADM.accounts.length;
      document.getElementById('admin-games-count').innerText = ADM.gamesCatalog.length;
      document.getElementById('admin-pay-count').innerText = ADM.payments.length;
      document.getElementById('admin-voucher-count').innerText = ADM.vouchers.filter(v => v.active).length;
      document.getElementById('admin-user-count').innerText = ADM.users.length;
      document.getElementById('admin-log-count').innerText = ADM.logs.length;
      const cta = document.getElementById('dash-pending-cta');
      if (cta) cta.innerText = pending;
    }

    function renderDashboard() {
      const pending = ADM.orders.filter(needsAdminAction);
      const done = ADM.orders.filter(o => o.status === 'SELESAI');
      const revenue = done.reduce((sum, o) => sum + o.total, 0);
      const sold = ADM.accounts.filter(a => a.status === 'SOLD').length;

      document.getElementById('dash-date').innerText = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
      document.getElementById('dash-revenue').innerText = `Rp ${revenue.toLocaleString('id-ID')}`;
      document.getElementById('dash-profit').innerText = `Rp ${Math.round(revenue * 0.18).toLocaleString('id-ID')}`;
      document.getElementById('dash-done-count').innerText = `${done.length} transaksi selesai`;
      document.getElementById('dash-sold').innerText = sold;

      const pendingList = document.getElementById('dash-pending-list');
      pendingList.innerHTML = pending.length === 0
        ? `<div class="flex-1 flex flex-col items-center justify-center px-4 py-10 text-center text-zinc-500 text-xs"><i class="fa-solid fa-circle-check text-emerald-500 text-lg mb-2"></i>Tidak ada antrean tindak lanjut. Semua bersih!</div>`
        : pending.slice(0, 4).map(o => `
            <button onclick="openAuditFromDashboard('${esc(o.id)}')" class="w-full px-4 py-3 flex items-center gap-3 hover:bg-white/[0.03] text-left transition-colors">
              <span class="min-w-0 flex-1">
                <span class="flex items-center gap-2 flex-wrap">
                  <span class="font-mono text-[11px] font-bold text-accent-400">${esc(o.id)}</span>
                  ${statusPill(o.status)}
                </span>
                <span class="block text-[11px] text-zinc-300 truncate mt-1.5">${esc(o.customer)} — ${esc(o.item)}</span>
                <span class="block text-[10px] text-zinc-500 mt-0.5">${esc(o.payment)}</span>
              </span>
              <span class="text-right flex-shrink-0">
                <span class="block font-mono text-[11px] font-bold text-white whitespace-nowrap">Rp ${o.total.toLocaleString('id-ID')}</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-zinc-600 mt-1.5 block"></i>
              </span>
            </button>
          `).join('');

      const recent = document.getElementById('dash-recent-orders');
      recent.innerHTML = ADM.orders.length === 0
        ? '<div class="px-4 py-10 text-center text-zinc-500 text-xs">Belum ada transaksi masuk.</div>'
        : ADM.orders.slice(0, 5).map(o => `
            <div class="px-4 py-3 flex items-center gap-3">
              <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2"><span class="font-mono text-[11px] font-bold text-accent-400">${esc(o.id)}</span>${statusPill(o.status)}</div>
                <div class="text-[11px] text-zinc-300 truncate mt-1">${esc(o.customer)} — ${esc(o.item)}</div>
                <div class="text-[10px] text-zinc-500 truncate mt-0.5">${esc(o.target)}</div>
              </div>
              <div class="text-right flex-shrink-0">
                <div class="font-mono text-[11px] font-bold text-white">Rp ${o.total.toLocaleString('id-ID')}</div>
                <div class="text-[10px] text-zinc-500 mt-0.5">${esc(o.payment)}</div>
              </div>
            </div>
          `).join('');
    }

    function openAuditFromDashboard(id) { switchAdminSub('verify'); selectAudit(id); }

    function renderAdminOrders() {
      const tbody = document.getElementById('adm-verif-tbody');
      const q = (document.getElementById('adm-verif-search').value || '').toLowerCase();
      const pending = ADM.orders.filter(o => needsAdminAction(o) && (!q || o.id.toLowerCase().includes(q) || o.customer.toLowerCase().includes(q) || o.item.toLowerCase().includes(q)));
      updateAdminKPIs();

      document.getElementById('verify-count').textContent = pending.length;
      document.getElementById('verify-total').textContent = `Rp ${pending.reduce((sum, o) => sum + o.total, 0).toLocaleString('id-ID')}`;
      const mc = {};
      pending.forEach(o => { mc[o.payment] = (mc[o.payment] || 0) + 1; });
      const top = Object.entries(mc).sort((a, b) => b[1] - a[1])[0];
      document.getElementById('verify-top-method').textContent = top ? `${top[0]} (${top[1]})` : '-';

      const totalPages = Math.max(1, Math.ceil(pending.length / ADM.perPage));
      if (ADM.page.verify > totalPages) ADM.page.verify = totalPages;
      const rows = pending.slice((ADM.page.verify - 1) * ADM.perPage, ADM.page.verify * ADM.perPage);

      tbody.innerHTML = rows.length === 0
        ? '<tr><td colspan="7" class="py-10 text-center text-zinc-500"><i class="fa-solid fa-circle-check text-emerald-500 text-lg mb-2 block"></i>Tidak ada antrean pembayaran atau pesanan aktif.</td></tr>'
        : rows.map(o => `
          <tr class="hover:bg-white/[0.03] transition-colors">
            <td class="py-2.5 px-3 font-mono font-bold text-accent-400 whitespace-nowrap"><div>${esc(o.id)}</div><div class="mt-1">${statusPill(o.status)}</div></td>
            <td class="py-2.5 px-3 text-white">${esc(o.customer)}<div class="text-[10px] text-zinc-500 font-mono">${esc(o.phone)}</div></td>
            <td class="py-2.5 px-3 text-zinc-200 max-w-[240px] truncate" title="${esc(o.item)}">${esc(o.item)}</td>
            <td class="py-2.5 px-3 font-mono font-bold text-accent-400 whitespace-nowrap">Rp ${o.total.toLocaleString('id-ID')}</td>
            <td class="py-2.5 px-3 text-zinc-400 text-[11px] whitespace-nowrap">${esc(o.payment)}${o.paymentGateway === 'midtrans' ? '<div class="text-[9px] text-accent-400 font-bold mt-0.5">MIDTRANS</div>' : ''}</td>
            <td class="py-2.5 px-3 whitespace-nowrap">${paymentProofPill(o)}</td>
            <td class="py-2.5 px-3 text-right"><button onclick="selectAudit('${esc(o.id)}')" class="px-3 py-1 rounded-lg bg-accent-500/10 border border-accent-500/30 hover:bg-accent-500/20 text-accent-400 font-bold text-[11px] transition-colors"><i class="fa-solid fa-magnifying-glass mr-1 text-[10px]"></i>Audit</button></td>
          </tr>
        `).join('');
      renderPager('adm-verify-pager', pending.length, ADM.page.verify, 'setVerifyPage');
    }

    function selectAudit(id) {
      const o = ADM.orders.find(x => x.id === id);
      if (!o) return;
      ADM.selectedAudit = o;
      document.getElementById('audit-code').textContent = o.id;
      document.getElementById('audit-status').textContent = o.status;
      document.getElementById('audit-cust').textContent = `${o.customer} (${o.phone})`;
      document.getElementById('audit-item').textContent = o.item;
      document.getElementById('audit-dest').textContent = o.target;
      const isMidtrans = o.paymentGateway === 'midtrans';
      document.getElementById('audit-pay').textContent = o.payment;
      document.getElementById('audit-payment-status').textContent = isMidtrans
        ? `Midtrans • ${o.paymentStatus || 'PENDING'}${o.paymentReference ? ` • Ref: ${o.paymentReference}` : ''}`
        : 'Verifikasi manual (bukti transfer)';
      document.getElementById('audit-proof-code').textContent = o.proofCode || o.paymentReference || (isMidtrans ? 'MENUNGGU_PEMBAYARAN_MIDTRANS' : 'MENUNGGU_BUKTI_PELANGGAN');
      document.getElementById('audit-amount-check').textContent = `Rp ${o.total.toLocaleString('id-ID')}`;
      const approveBtn = document.getElementById('audit-approve-btn');
      if (approveBtn) {
        const unpaidMidtrans = isMidtrans && o.paymentStatus !== 'PAID';
        approveBtn.disabled = unpaidMidtrans;
        approveBtn.classList.toggle('opacity-50', unpaidMidtrans);
        approveBtn.classList.toggle('cursor-not-allowed', unpaidMidtrans);
        approveBtn.innerHTML = o.status === 'DIPROSES'
          ? '<i class="fa-solid fa-check"></i> Tandai Selesai'
          : (unpaidMidtrans ? '<i class="fa-solid fa-lock"></i> Menunggu Pembayaran' : '<i class="fa-solid fa-check"></i> Setujui &amp; Proses');
      }
      const credWrap = document.getElementById('audit-cred-wrap');
      const credEl = document.getElementById('audit-password');
      if (o.accountPassword) {
        credEl.textContent = o.accountPassword;
        credWrap.classList.remove('hidden');
      } else {
        credEl.textContent = '-';
        credWrap.classList.add('hidden');
      }
      document.getElementById('modal-audit').classList.remove('hidden');
    }
    function closeAuditModal() { document.getElementById('modal-audit').classList.add('hidden'); ADM.selectedAudit = null; }

    async function adminApproveOrder() {
      if (!ADM.selectedAudit) return;
      try {
        const res = await apiFetch(`/api/admin/orders/${encodeURIComponent(ADM.selectedAudit.id)}/approve`, { method: 'POST' });
        closeAuditModal();
        showToast(res.message, 'success');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function adminRejectOrder() {
      if (!ADM.selectedAudit) return;
      try {
        const res = await apiFetch(`/api/admin/orders/${encodeURIComponent(ADM.selectedAudit.id)}/reject`, { method: 'POST' });
        closeAuditModal();
        showToast(res.message, 'error');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    function renderAllOrdersTable() {
      const tbody = document.getElementById('adm-all-orders-tbody');
      const filter = document.getElementById('adm-order-filter').value;
      const cat = document.getElementById('adm-order-cat').value;
      const q = (document.getElementById('adm-order-search').value || '').toLowerCase();

      const filtered = ADM.orders.filter(o => {
        if (filter !== 'all' && o.status !== filter) return false;
        if (cat !== 'all' && o.serviceType !== cat) return false;
        if (q && !o.id.toLowerCase().includes(q) && !o.customer.toLowerCase().includes(q) && !o.item.toLowerCase().includes(q)) return false;
        return true;
      });

      const totalPages = Math.max(1, Math.ceil(filtered.length / ADM.perPage));
      if (ADM.page.orders > totalPages) ADM.page.orders = totalPages;
      const rows = filtered.slice((ADM.page.orders - 1) * ADM.perPage, ADM.page.orders * ADM.perPage);

      tbody.innerHTML = rows.length === 0
        ? '<tr><td colspan="6" class="py-10 text-center text-zinc-500">Tidak ada pesanan yang cocok.</td></tr>'
        : rows.map(o => `
          <tr class="hover:bg-white/[0.03] transition-colors">
            <td class="py-2.5 px-3 font-mono font-bold text-accent-400">${esc(o.id)}</td>
            <td class="py-2.5 px-3 text-white">${esc(o.customer)}<div class="text-[10px] text-zinc-500">${esc(o.phone)}</div></td>
            <td class="py-2.5 px-3 font-medium text-zinc-200">${esc(o.item)}</td>
            <td class="py-2.5 px-3 font-mono text-[11px] text-zinc-400 max-w-xs">
              <div class="truncate">${esc(o.target)}</div>
              ${o.accountPassword ? `<div class="text-[10px] text-amber-400 font-mono mt-0.5">PW: ${esc(o.accountPassword)}</div>` : ''}
            </td>
            <td class="py-2.5 px-3 font-mono font-bold text-accent-400">Rp ${o.total.toLocaleString('id-ID')}${o.paymentGateway === 'midtrans' ? `<div class="mt-0.5">${paymentStatusPill(o.paymentStatus || 'PENDING')}</div>` : ''}</td>
            <td class="py-2.5 px-3">
              <select onchange="updateOrderStatus('${esc(o.id)}', this.value)" class="bg-adm-inner border border-adm-line rounded px-2 py-1 text-[11px] text-white focus:outline-none focus:border-accent-500">
                <option value="PENDING" ${o.status==='PENDING'?'selected':''}>PENDING</option>
                <option value="DIPROSES" ${o.status==='DIPROSES'?'selected':''}>DIPROSES</option>
                <option value="SELESAI" ${o.status==='SELESAI'?'selected':''}>SELESAI</option>
                <option value="DITOLAK" ${o.status==='DITOLAK'?'selected':''}>DITOLAK</option>
                <option value="KEDALUWARSA" ${o.status==='KEDALUWARSA'?'selected':''} disabled>KEDALUWARSA</option>
              </select>
            </td>
          </tr>
        `).join('');
      renderPager('adm-orders-pager', filtered.length, ADM.page.orders, 'setOrdersPage');
    }

    async function updateOrderStatus(orderId, newStatus) {
      try {
        const res = await apiFetch(`/api/admin/orders/${encodeURIComponent(orderId)}/status`, {
          method: 'PATCH',
          body: JSON.stringify({ status: newStatus })
        });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); await refreshAdminData(); }
    }

    function populateAdminGameSelect() {
      const sel = document.getElementById('adm-game-select');
      if (!sel) return;
      const current = sel.value;
      sel.innerHTML = ADM.gamesCatalog.map(g => `<option value="${esc(g.id)}">${esc(g.name)} (${esc(g.code)})</option>`).join('');
      if (ADM.gamesCatalog.some(g => g.id === current)) sel.value = current;
    }

    function renderAdminTopupItems() {
      const sel = document.getElementById('adm-game-select');
      const tbody = document.getElementById('adm-topup-tbody');
      const game = ADM.gamesCatalog.find(g => g.id === sel.value) || ADM.gamesCatalog[0];
      if (!game) { tbody.innerHTML = '<tr><td colspan="4" class="py-10 text-center text-zinc-500">Belum ada game.</td></tr>'; return; }
      const q = (document.getElementById('adm-tu-search').value || '').toLowerCase();
      const filtered = (game.items || []).filter(x => !q || x.name.toLowerCase().includes(q));
      const totalPages = Math.max(1, Math.ceil(filtered.length / ADM.perPage));
      if (ADM.page.topup > totalPages) ADM.page.topup = totalPages;
      const rows = filtered.slice((ADM.page.topup - 1) * ADM.perPage, ADM.page.topup * ADM.perPage);

      tbody.innerHTML = rows.length === 0
        ? '<tr><td colspan="4" class="py-10 text-center text-zinc-500">Item tidak ditemukan.</td></tr>'
        : rows.map(item => `
          <tr class="hover:bg-white/[0.03] transition-colors">
            <td class="py-2.5 px-3 font-bold text-white">${esc(item.name)}</td>
            <td class="py-2.5 px-3 text-zinc-400 uppercase text-[10px]">${esc(item.type)}</td>
            <td class="py-2.5 px-3 font-mono font-bold text-accent-400">Rp ${item.price.toLocaleString('id-ID')}</td>
            <td class="py-2.5 px-3 text-right space-x-2">
              <button onclick="editTopupItemPrice(${item.id}, '${esc(item.name)}', ${item.price})" class="px-2.5 py-1 rounded bg-adm-inner border border-adm-line hover:border-accent-500 text-zinc-300 text-[11px] transition-colors">Ubah Harga</button>
              <button onclick="deleteTopupItem(${item.id}, '${esc(item.name)}')" class="text-[11px] text-red-400 hover:underline">Hapus</button>
            </td>
          </tr>
        `).join('');
      renderPager('adm-topup-pager', filtered.length, ADM.page.topup, 'setTopupPage');
    }

    async function editTopupItemPrice(itemId, name, currentPrice) {
      const val = prompt(`Ubah harga untuk ${name}:`, currentPrice);
      if (val && !isNaN(parseInt(val, 10))) {
        try {
          const res = await apiFetch(`/api/admin/topup-items/${itemId}`, {
            method: 'PUT',
            body: JSON.stringify({ price: parseInt(val, 10) })
          });
          showToast(res.message, 'success');
          await refreshAdminData();
        } catch (err) { showToast(err.message, 'error'); }
      }
    }

    async function deleteTopupItem(itemId, name) {
      if (!confirm(`Hapus item ${name}?`)) return;
      try {
        const res = await apiFetch(`/api/admin/topup-items/${itemId}`, { method: 'DELETE' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function adminAddTopupItem() {
      const sel = document.getElementById('adm-game-select');
      const name = document.getElementById('adm-new-tu-name').value.trim();
      const price = parseInt(document.getElementById('adm-new-tu-price').value, 10);
      if (!name || !price) { showToast('Isi nama item dan harga!', 'error'); return; }
      try {
        const res = await apiFetch(`/api/admin/games/${encodeURIComponent(sel.value)}/items`, {
          method: 'POST',
          body: JSON.stringify({ name, price, type: 'all' })
        });
        document.getElementById('adm-new-tu-name').value = '';
        document.getElementById('adm-new-tu-price').value = '';
        showToast(res.message, 'success');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    function renderAdminJokiItems() {
      const tbody = document.getElementById('adm-joki-tbody');
      const q = (document.getElementById('adm-jk-search').value || '').toLowerCase();
      const filtered = ADM.jokiItems.filter(x => !q || x.name.toLowerCase().includes(q));
      const totalPages = Math.max(1, Math.ceil(filtered.length / ADM.perPage));
      if (ADM.page.joki > totalPages) ADM.page.joki = totalPages;
      const rows = filtered.slice((ADM.page.joki - 1) * ADM.perPage, ADM.page.joki * ADM.perPage);

      tbody.innerHTML = rows.length === 0
        ? '<tr><td colspan="4" class="py-10 text-center text-zinc-500">Paket tidak ditemukan.</td></tr>'
        : rows.map(item => `
          <tr class="hover:bg-white/[0.03] transition-colors">
            <td class="py-2.5 px-3 font-bold text-white">${esc(item.name)}</td>
            <td class="py-2.5 px-3 text-zinc-400 text-[11px]">${item.type === 'eceran' ? 'Per Bintang' : 'Paket'}</td>
            <td class="py-2.5 px-3 font-mono font-bold text-accent-400">Rp ${item.price.toLocaleString('id-ID')}</td>
            <td class="py-2.5 px-3 text-right space-x-2">
              <button onclick="editJokiItemPrice(${item.id}, '${esc(item.name)}', ${item.price})" class="px-2.5 py-1 rounded bg-adm-inner border border-adm-line hover:border-accent-500 text-zinc-300 text-[11px] transition-colors">Ubah Tarif</button>
              <button onclick="deleteJokiItem(${item.id}, '${esc(item.name)}')" class="text-[11px] text-red-400 hover:underline">Hapus</button>
            </td>
          </tr>
        `).join('');
      renderPager('adm-joki-pager', filtered.length, ADM.page.joki, 'setJokiPage');
    }

    async function editJokiItemPrice(id, name, currentPrice) {
      const val = prompt(`Ubah tarif untuk ${name}:`, currentPrice);
      if (val && !isNaN(parseInt(val, 10))) {
        try {
          const res = await apiFetch(`/api/admin/joki-items/${id}`, {
            method: 'PUT',
            body: JSON.stringify({ price: parseInt(val, 10) })
          });
          showToast(res.message, 'success');
          await refreshAdminData();
        } catch (err) { showToast(err.message, 'error'); }
      }
    }

    async function deleteJokiItem(id, name) {
      if (!confirm(`Hapus paket joki ${name}?`)) return;
      try {
        const res = await apiFetch(`/api/admin/joki-items/${id}`, { method: 'DELETE' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function adminAddJokiItem() {
      const name = document.getElementById('adm-new-jk-name').value.trim();
      const price = parseInt(document.getElementById('adm-new-jk-price').value, 10);
      if (!name || !price) { showToast('Isi nama paket joki dan tarif!', 'error'); return; }
      try {
        const res = await apiFetch('/api/admin/joki-items', {
          method: 'POST',
          body: JSON.stringify({ name, price, type: 'paket' })
        });
        document.getElementById('adm-new-jk-name').value = '';
        document.getElementById('adm-new-jk-price').value = '';
        showToast(res.message, 'success');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    function renderAdminAccountsTable() {
      const tbody = document.getElementById('adm-accounts-tbody');
      const q = (document.getElementById('adm-acc-search').value || '').toLowerCase();
      const st = document.getElementById('adm-acc-status-filter').value;
      const filtered = ADM.accounts.filter(a => (st === 'all' || a.status === st) && (!q || a.id.toLowerCase().includes(q) || a.title.toLowerCase().includes(q)));

      const totalPages = Math.max(1, Math.ceil(filtered.length / ADM.perPage));
      if (ADM.page.accounts > totalPages) ADM.page.accounts = totalPages;
      const rows = filtered.slice((ADM.page.accounts - 1) * ADM.perPage, ADM.page.accounts * ADM.perPage);

      tbody.innerHTML = rows.length === 0
        ? '<tr><td colspan="7" class="py-10 text-center text-zinc-500">Akun tidak ditemukan.</td></tr>'
        : rows.map(a => `
          <tr class="hover:bg-white/[0.03] transition-colors">
            <td class="py-2.5 px-3 font-mono font-bold text-accent-400">${esc(a.id)}</td>
            <td class="py-2.5 px-3 text-white">${esc(a.game)}</td>
            <td class="py-2.5 px-3">
              <div class="flex items-center gap-2.5">
                ${a.images && a.images.length
                  ? `<img src="${esc(a.images[0].url)}" alt="" class="w-10 h-8 rounded-lg object-cover border border-adm-line bg-adm-inner flex-shrink-0">`
                  : `<span class="w-10 h-8 rounded-lg bg-adm-inner border border-adm-line flex items-center justify-center text-zinc-600 flex-shrink-0"><i class="fa-regular fa-image text-[10px]"></i></span>`}
                <div class="min-w-0">
                  <div class="text-zinc-200 max-w-[200px] truncate">${esc(a.title)}</div>
                  <div class="text-[10px] ${a.images && a.images.length ? 'text-emerald-400/80' : 'text-zinc-600'}">${a.images ? a.images.length : 0}/4 screenshot</div>
                </div>
              </div>
            </td>
            <td class="py-2.5 px-3 text-zinc-400 text-[11px] whitespace-nowrap">${a.hero}H / ${a.skin}S • ${esc(a.tier)}</td>
            <td class="py-2.5 px-3 font-mono font-bold text-accent-400 whitespace-nowrap">Rp ${a.price.toLocaleString('id-ID')}</td>
            <td class="py-2.5 px-3"><span class="text-[10px] font-bold px-2 py-0.5 rounded ${a.status==='READY' ? 'bg-emerald-600 text-white' : (a.status==='RESERVED' ? 'bg-amber-500 text-zinc-950' : 'bg-zinc-700 text-zinc-300')}">${esc(a.status)}</span></td>
            <td class="py-2.5 px-3 text-right space-x-2 whitespace-nowrap">
              <button onclick="openModalEditAccount(${a.dbId})" class="text-[11px] text-sky-400 hover:underline">Edit</button>
              <button onclick="toggleAccountStatusAdmin(${a.dbId})" class="text-[11px] text-accent-400 hover:underline">${a.status==='READY' ? 'Sold' : 'Ready'}</button>
              <button onclick="deleteAccountAdmin(${a.dbId}, '${esc(a.id)}')" class="text-[11px] text-red-400 hover:underline">Hapus</button>
            </td>
          </tr>
        `).join('');
      renderPager('adm-accounts-pager', filtered.length, ADM.page.accounts, 'setAccountsPage');
    }

    function renderConsignmentsTable() {
      const tbody = document.getElementById('adm-consignments-tbody');
      if (!tbody) return;
      const list = ADM.consignments || [];
      tbody.innerHTML = list.length === 0
        ? '<tr><td colspan="6" class="py-8 text-center text-zinc-500">Belum ada pengajuan titip jual akun.</td></tr>'
        : list.map(c => `
          <tr class="hover:bg-white/[0.03] transition-colors">
            <td class="py-2.5 px-3 text-white font-semibold">${esc(c.game)}</td>
            <td class="py-2.5 px-3 text-zinc-200 max-w-[240px] truncate">${esc(c.title)}</td>
            <td class="py-2.5 px-3 font-mono text-accent-400">Rp ${Number(c.price).toLocaleString('id-ID')}</td>
            <td class="py-2.5 px-3 font-mono text-zinc-400">${esc(c.phone)}</td>
            <td class="py-2.5 px-3">${statusPill(c.status)}</td>
            <td class="py-2.5 px-3 text-right space-x-2 whitespace-nowrap">
              ${c.status === 'PENDING'
                ? `<button onclick="approveConsignment(${c.id})" class="text-[11px] text-emerald-400 hover:underline font-semibold">Setujui &amp; Posting</button>
                   <button onclick="rejectConsignment(${c.id})" class="text-[11px] text-red-400 hover:underline">Tolak</button>`
                : '<span class="text-[11px] text-zinc-500">Diproses</span>'}
            </td>
          </tr>
        `).join('');
    }

    async function approveConsignment(id) {
      try {
        const res = await apiFetch(`/api/admin/consignments/${id}/approve`, { method: 'POST' });
        showToast(res.message, 'success');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function rejectConsignment(id) {
      try {
        const res = await apiFetch(`/api/admin/consignments/${id}/reject`, { method: 'POST' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function toggleAccountStatusAdmin(dbId) {
      try {
        const res = await apiFetch(`/api/admin/accounts/${dbId}/toggle`, { method: 'PATCH' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function deleteAccountAdmin(dbId, code) {
      if (!confirm(`Hapus akun ${code} dari katalog marketplace?`)) return;
      try {
        const res = await apiFetch(`/api/admin/accounts/${dbId}`, { method: 'DELETE' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    const ACCOUNT_SHOT_SLOTS = [
      { key: 'profil', label: 'Screenshot Profil' },
      { key: 'skin', label: 'Koleksi Skin' },
      { key: 'bind', label: 'Status Bind Utama' },
      { key: 'wr', label: 'Winrate (WR)' }
    ];
    const ACCOUNT_MODAL = { editId: null, images: {}, removed: [] };

    function cleanupAccountModalImages() {
      Object.values(ACCOUNT_MODAL.images).forEach(img => {
        if (img && img.isNew && img.url && img.url.startsWith('blob:')) URL.revokeObjectURL(img.url);
      });
      ACCOUNT_MODAL.images = {};
      ACCOUNT_MODAL.removed = [];
    }

    function ensureSelectOption(select, value, label) {
      if (!select) return;
      if (!Array.from(select.options).some(o => o.value === value)) {
        const opt = document.createElement('option');
        opt.value = value;
        opt.textContent = label || value;
        select.appendChild(opt);
      }
      select.value = value;
    }

    function renderAccountShotSlots() {
      const wrap = document.getElementById('add-acc-slots');
      if (!wrap) return;
      const count = Object.keys(ACCOUNT_MODAL.images).length;
      const countEl = document.getElementById('add-acc-shot-count');
      if (countEl) countEl.innerText = `${count}/4 terisi`;
      wrap.innerHTML = ACCOUNT_SHOT_SLOTS.map((slot, idx) => {
        const img = ACCOUNT_MODAL.images[slot.key];
        return `
          <div class="rounded-xl border border-adm-line bg-adm-inner p-2 space-y-1.5">
            <div class="h-24 rounded-lg overflow-hidden bg-adm-card border border-adm-line relative flex items-center justify-center">
              ${img
                ? `<img src="${esc(img.url)}" alt="${esc(slot.label)}" class="absolute inset-0 w-full h-full object-contain bg-black/40">
                   <button type="button" onclick="removeAccountScreenshot('${slot.key}')" title="Hapus screenshot" class="absolute top-1.5 right-1.5 w-6 h-6 rounded-lg bg-black/70 hover:bg-red-600 text-white text-[10px] flex items-center justify-center border border-white/10"><i class="fa-solid fa-xmark"></i></button>
                   ${img.isNew ? '<span class="absolute top-1.5 left-1.5 text-[8px] font-bold px-1.5 py-0.5 rounded bg-accent-500 text-zinc-950">BARU</span>' : ''}`
                : `<div class="text-center text-zinc-600"><i class="fa-regular fa-image text-lg block mb-1"></i><span class="text-[9px]">Belum ada gambar</span></div>`}
            </div>
            <div class="text-[10px] font-semibold text-zinc-300 truncate">${idx + 1}. ${esc(slot.label)}</div>
            <label class="block cursor-pointer">
              <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="pickAccountScreenshot('${slot.key}', this)">
              <span class="block text-center text-[10px] font-semibold px-2 py-1 rounded-lg bg-adm-card border border-adm-line hover:border-accent-500/50 text-accent-400 transition-colors">${img ? 'Ganti Gambar' : 'Pilih Gambar'}</span>
            </label>
          </div>
        `;
      }).join('');
    }

    function pickAccountScreenshot(key, input) {
      const file = input.files && input.files[0];
      input.value = '';
      if (!file) return;
      const allowed = ['image/jpeg', 'image/png', 'image/webp'];
      if (!allowed.includes(file.type)) {
        showToast('Format screenshot harus JPG, PNG, atau WebP.', 'error');
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        showToast('Ukuran screenshot maksimal 2 MB.', 'error');
        return;
      }
      const prev = ACCOUNT_MODAL.images[key];
      if (prev && prev.isNew && prev.url) URL.revokeObjectURL(prev.url);
      ACCOUNT_MODAL.removed = ACCOUNT_MODAL.removed.filter(k => k !== key);
      ACCOUNT_MODAL.images[key] = { url: URL.createObjectURL(file), file, isNew: true };
      renderAccountShotSlots();
    }

    function removeAccountScreenshot(key) {
      const entry = ACCOUNT_MODAL.images[key];
      if (!entry) return;
      if (entry.existing) ACCOUNT_MODAL.removed.push(key);
      if (entry.isNew && entry.url) URL.revokeObjectURL(entry.url);
      delete ACCOUNT_MODAL.images[key];
      renderAccountShotSlots();
    }

    function openModalAddAccount() {
      cleanupAccountModalImages();
      ACCOUNT_MODAL.editId = null;
      document.getElementById('modal-add-account-title').innerText = 'Tambah Stok Akun Baru ke Marketplace';
      document.getElementById('add-acc-edit-id').value = '';
      document.getElementById('add-acc-submit').innerText = 'Simpan & Posting ke Marketplace';
      document.getElementById('add-acc-game').value = 'MLBB';
      document.getElementById('add-acc-tier').value = 'Immortal';
      document.getElementById('add-acc-bind').selectedIndex = 0;
      document.getElementById('add-acc-title').value = '';
      document.getElementById('add-acc-hero').value = 120;
      document.getElementById('add-acc-skin').value = 250;
      document.getElementById('add-acc-wr').value = '65.4%';
      document.getElementById('add-acc-price').value = 950000;
      renderAccountShotSlots();
      document.getElementById('modal-add-account').classList.remove('hidden');
    }

    function openModalEditAccount(dbId) {
      const a = ADM.accounts.find(x => x.dbId === dbId);
      if (!a) return;
      cleanupAccountModalImages();
      ACCOUNT_MODAL.editId = a.dbId;
      document.getElementById('modal-add-account-title').innerText = `Edit Stok Akun ${a.id}`;
      document.getElementById('add-acc-edit-id').value = a.dbId;
      document.getElementById('add-acc-submit').innerText = 'Simpan Perubahan';
      ensureSelectOption(document.getElementById('add-acc-game'), a.gameCode, a.game || a.gameCode);
      ensureSelectOption(document.getElementById('add-acc-tier'), a.tier, a.tierFull || a.tier);
      ensureSelectOption(document.getElementById('add-acc-bind'), a.bind, a.bind);
      document.getElementById('add-acc-title').value = a.title;
      document.getElementById('add-acc-hero').value = a.hero;
      document.getElementById('add-acc-skin').value = a.skin;
      document.getElementById('add-acc-wr').value = a.wr;
      document.getElementById('add-acc-price').value = a.price;
      (a.images || []).forEach(img => {
        ACCOUNT_MODAL.images[img.key] = { url: img.url, existing: true };
      });
      renderAccountShotSlots();
      document.getElementById('modal-add-account').classList.remove('hidden');
    }

    function closeModalAddAccount() {
      document.getElementById('modal-add-account').classList.add('hidden');
      cleanupAccountModalImages();
    }

    async function saveNewAccountFromModal(e) {
      e.preventDefault();
      const editId = ACCOUNT_MODAL.editId;
      const fd = new FormData();
      fd.append('game_code', document.getElementById('add-acc-game').value);
      fd.append('tier', document.getElementById('add-acc-tier').value);
      fd.append('title', document.getElementById('add-acc-title').value.trim());
      fd.append('hero', parseInt(document.getElementById('add-acc-hero').value, 10) || 100);
      fd.append('skin', parseInt(document.getElementById('add-acc-skin').value, 10) || 200);
      fd.append('wr', document.getElementById('add-acc-wr').value.trim() || '65%');
      fd.append('bind', document.getElementById('add-acc-bind').value);
      fd.append('price', parseInt(document.getElementById('add-acc-price').value, 10) || 500000);
      Object.entries(ACCOUNT_MODAL.images).forEach(([key, img]) => {
        if (img.file) fd.append(`screenshots[${key}]`, img.file);
      });
      ACCOUNT_MODAL.removed.forEach(key => fd.append('remove_screenshots[]', key));

      const btn = document.getElementById('add-acc-submit');
      btn.disabled = true;
      try {
        const res = await apiFetch(editId ? `/api/admin/accounts/${editId}` : '/api/admin/accounts', {
          method: 'POST',
          body: fd
        });
        closeModalAddAccount();
        showToast(res.message, 'success');
        await refreshAdminData();
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        btn.disabled = false;
      }
    }

    // GAMES
    function renderGames() {
      const tbody = document.getElementById('adm-games-tbody');
      tbody.innerHTML = ADM.gamesCatalog.length === 0
        ? '<tr><td colspan="6" class="py-10 text-center text-zinc-500">Belum ada game pada katalog.</td></tr>'
        : ADM.gamesCatalog.map(g => `
          <tr class="hover:bg-white/[0.03] transition-colors">
            <td class="py-2.5 px-3"><span class="font-mono font-bold text-accent-400">${esc(g.code)}</span></td>
            <td class="py-2.5 px-3 font-bold text-white"><i class="fa-solid ${esc(g.icon || 'fa-gamepad')} text-zinc-500 mr-2"></i>${esc(g.name)}</td>
            <td class="py-2.5 px-3 text-zinc-400">${esc(g.publisher || '-')}</td>
            <td class="py-2.5 px-3 text-zinc-400 uppercase text-[10px]">${esc(g.category || '-')}</td>
            <td class="py-2.5 px-3 font-mono text-zinc-300">${g.items ? g.items.length : 0} item</td>
            <td class="py-2.5 px-3 text-right space-x-2 whitespace-nowrap">
              <button onclick="openGameModal('${esc(g.id)}')" class="text-[11px] text-accent-400 hover:underline">Ubah</button>
              <button onclick="deleteGame('${esc(g.id)}', '${esc(g.name)}')" class="text-[11px] text-red-400 hover:underline">Hapus</button>
            </td>
          </tr>
        `).join('');
    }

    function openGameModal(id) {
      const g = id ? ADM.gamesCatalog.find(x => x.id === id) : null;
      document.getElementById('modal-game-title').innerText = g ? 'Ubah Game' : 'Tambah Game';
      document.getElementById('game-edit-id').value = g ? g.id : '';
      document.getElementById('game-code').value = g ? g.code : '';
      document.getElementById('game-name').value = g ? g.name : '';
      document.getElementById('game-publisher').value = g ? (g.publisher || '') : '';
      document.getElementById('game-category').value = g ? (g.category || 'moba') : 'moba';
      document.getElementById('game-icon').value = g ? (g.icon || 'fa-gamepad') : 'fa-gamepad';
      document.getElementById('modal-game').classList.remove('hidden');
    }
    function closeGameModal() { document.getElementById('modal-game').classList.add('hidden'); }

    async function saveGameFromModal(e) {
      e.preventDefault();
      const editId = document.getElementById('game-edit-id').value;
      const payload = {
        code: document.getElementById('game-code').value.trim().toUpperCase(),
        name: document.getElementById('game-name').value.trim(),
        publisher: document.getElementById('game-publisher').value.trim() || '-',
        category: document.getElementById('game-category').value,
        icon: document.getElementById('game-icon').value
      };
      try {
        const res = editId
          ? await apiFetch(`/api/admin/games/${encodeURIComponent(editId)}`, { method: 'PUT', body: JSON.stringify(payload) })
          : await apiFetch('/api/admin/games', { method: 'POST', body: JSON.stringify(payload) });
        closeGameModal();
        showToast(res.message, 'success');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function deleteGame(id, name) {
      if (!confirm(`Hapus game ${name} beserta seluruh item top up-nya?`)) return;
      try {
        const res = await apiFetch(`/api/admin/games/${encodeURIComponent(id)}`, { method: 'DELETE' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    // PAYMENTS
    function paymentTypeLabel(type) { return type === 'qris' ? 'QRIS' : (type === 'ewallet' ? 'E-Wallet' : 'Transfer Bank'); }

    function renderPayments() {
      const tbody = document.getElementById('adm-payments-tbody');
      tbody.innerHTML = ADM.payments.length === 0
        ? '<tr><td colspan="6" class="py-10 text-center text-zinc-500">Belum ada metode pembayaran.</td></tr>'
        : ADM.payments.map(p => `
          <tr class="hover:bg-white/[0.03] transition-colors">
            <td class="py-2.5 px-3 font-bold text-white">${esc(p.name)}</td>
            <td class="py-2.5 px-3 text-zinc-400 text-[11px]">${paymentTypeLabel(p.type)}</td>
            <td class="py-2.5 px-3 font-mono text-zinc-300">${p.fee ? 'Rp ' + p.fee.toLocaleString('id-ID') : 'Gratis'}</td>
            <td class="py-2.5 px-3 font-mono text-[11px] text-zinc-400 max-w-[220px] truncate">${esc(p.account || '-')}</td>
            <td class="py-2.5 px-3"><button onclick="togglePaymentActive(${p.id})" class="text-[10px] font-bold px-2 py-0.5 rounded border ${p.active ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-zinc-700/40 text-zinc-400 border-zinc-600'}">${p.active ? 'AKTIF' : 'NONAKTIF'}</button></td>
            <td class="py-2.5 px-3 text-right space-x-2 whitespace-nowrap">
              <button onclick="openPaymentModal(${p.id})" class="text-[11px] text-accent-400 hover:underline">Ubah</button>
              <button onclick="deletePayment(${p.id}, '${esc(p.name)}')" class="text-[11px] text-red-400 hover:underline">Hapus</button>
            </td>
          </tr>
        `).join('');
    }

    function openPaymentModal(id) {
      const p = id ? ADM.payments.find(x => x.id === id) : null;
      document.getElementById('modal-payment-title').innerText = p ? 'Ubah Metode Pembayaran' : 'Tambah Metode Pembayaran';
      document.getElementById('pay-edit-id').value = p ? p.id : '';
      document.getElementById('pay-name').value = p ? p.name : '';
      document.getElementById('pay-type').value = p ? p.type : 'ewallet';
      document.getElementById('pay-fee').value = p ? p.fee : 0;
      document.getElementById('pay-account').value = p ? (p.account || '') : '';
      document.getElementById('pay-active').checked = p ? !!p.active : true;
      document.getElementById('modal-payment').classList.remove('hidden');
    }
    function closePaymentModal() { document.getElementById('modal-payment').classList.add('hidden'); }

    async function savePaymentFromModal(e) {
      e.preventDefault();
      const editId = document.getElementById('pay-edit-id').value;
      const payload = {
        name: document.getElementById('pay-name').value.trim(),
        type: document.getElementById('pay-type').value,
        fee: parseInt(document.getElementById('pay-fee').value, 10) || 0,
        account: document.getElementById('pay-account').value.trim(),
        active: document.getElementById('pay-active').checked
      };
      try {
        const res = editId
          ? await apiFetch(`/api/admin/payments/${editId}`, { method: 'PUT', body: JSON.stringify(payload) })
          : await apiFetch('/api/admin/payments', { method: 'POST', body: JSON.stringify(payload) });
        closePaymentModal();
        showToast(res.message, 'success');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function togglePaymentActive(id) {
      try {
        const res = await apiFetch(`/api/admin/payments/${id}/toggle`, { method: 'PATCH' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function deletePayment(id, name) {
      if (!confirm(`Hapus metode pembayaran ${name}?`)) return;
      try {
        const res = await apiFetch(`/api/admin/payments/${id}`, { method: 'DELETE' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    // VOUCHERS
    function renderVouchers() {
      const tbody = document.getElementById('adm-vouchers-tbody');
      tbody.innerHTML = ADM.vouchers.length === 0
        ? '<tr><td colspan="7" class="py-10 text-center text-zinc-500">Belum ada voucher.</td></tr>'
        : ADM.vouchers.map(v => `
          <tr class="hover:bg-white/[0.03] transition-colors">
            <td class="py-2.5 px-3"><span class="font-mono font-bold text-accent-400">${esc(v.code)}</span></td>
            <td class="py-2.5 px-3 text-zinc-400 text-[11px]">${v.type === 'percent' ? 'Persen' : 'Nominal'}</td>
            <td class="py-2.5 px-3 font-mono font-bold text-white">${v.type === 'percent' ? v.value + '%' : 'Rp ' + v.value.toLocaleString('id-ID')}</td>
            <td class="py-2.5 px-3 font-mono text-zinc-400">${v.min ? 'Rp ' + v.min.toLocaleString('id-ID') : '-'}</td>
            <td class="py-2.5 px-3 font-mono text-zinc-400">${v.used || 0}x</td>
            <td class="py-2.5 px-3"><button onclick="toggleVoucherActive('${esc(v.code)}')" class="text-[10px] font-bold px-2 py-0.5 rounded border ${v.active ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-zinc-700/40 text-zinc-400 border-zinc-600'}">${v.active ? 'AKTIF' : 'NONAKTIF'}</button></td>
            <td class="py-2.5 px-3 text-right space-x-2 whitespace-nowrap">
              <button onclick="openVoucherModal('${esc(v.code)}')" class="text-[11px] text-accent-400 hover:underline">Ubah</button>
              <button onclick="deleteVoucher('${esc(v.code)}')" class="text-[11px] text-red-400 hover:underline">Hapus</button>
            </td>
          </tr>
        `).join('');
    }

    function openVoucherModal(code) {
      const v = code ? ADM.vouchers.find(x => x.code === code) : null;
      document.getElementById('modal-voucher-title').innerText = v ? 'Ubah Voucher' : 'Buat Voucher';
      document.getElementById('voucher-edit-code').value = v ? v.code : '';
      const codeInput = document.getElementById('voucher-code');
      codeInput.value = v ? v.code : '';
      codeInput.readOnly = !!v;
      codeInput.classList.toggle('opacity-60', !!v);
      document.getElementById('voucher-type').value = v ? v.type : 'percent';
      document.getElementById('voucher-value').value = v ? v.value : 10;
      document.getElementById('voucher-min').value = v ? v.min : 0;
      document.getElementById('voucher-active').checked = v ? !!v.active : true;
      document.getElementById('modal-voucher').classList.remove('hidden');
    }
    function closeVoucherModal() { document.getElementById('modal-voucher').classList.add('hidden'); }

    async function saveVoucherFromModal(e) {
      e.preventDefault();
      const editCode = document.getElementById('voucher-edit-code').value;
      const payload = {
        code: document.getElementById('voucher-code').value.trim().toUpperCase(),
        type: document.getElementById('voucher-type').value,
        value: parseInt(document.getElementById('voucher-value').value, 10) || 0,
        min_amount: parseInt(document.getElementById('voucher-min').value, 10) || 0,
        active: document.getElementById('voucher-active').checked
      };
      try {
        const res = editCode
          ? await apiFetch(`/api/admin/vouchers/${encodeURIComponent(editCode)}`, { method: 'PUT', body: JSON.stringify(payload) })
          : await apiFetch('/api/admin/vouchers', { method: 'POST', body: JSON.stringify(payload) });
        closeVoucherModal();
        showToast(res.message, 'success');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function toggleVoucherActive(code) {
      try {
        const res = await apiFetch(`/api/admin/vouchers/${encodeURIComponent(code)}/toggle`, { method: 'PATCH' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function deleteVoucher(code) {
      if (!confirm(`Hapus voucher ${code}?`)) return;
      try {
        const res = await apiFetch(`/api/admin/vouchers/${encodeURIComponent(code)}`, { method: 'DELETE' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    // USERS
    function roleBadge(role) {
      if (role === 'OWNER') return 'bg-purple-500/15 text-purple-300 border-purple-500/30';
      if (role === 'ADMIN') return 'bg-accent-500/15 text-accent-400 border-accent-500/30';
      return 'bg-sky-500/15 text-sky-300 border-sky-500/30';
    }

    function renderUsers() {
      const tbody = document.getElementById('adm-users-tbody');
      const q = ((document.getElementById('adm-user-search') || {}).value || '').toLowerCase();
      const list = ADM.users.filter(u => !q || u.name.toLowerCase().includes(q) || u.username.toLowerCase().includes(q));
      tbody.innerHTML = list.length === 0
        ? '<tr><td colspan="5" class="py-10 text-center text-zinc-500">Pengguna tidak ditemukan.</td></tr>'
        : list.map(u => {
          const isSelf = ADM.currentUser && ADM.currentUser.id === u.id;
          return `
            <tr class="hover:bg-white/[0.03] transition-colors">
              <td class="py-2.5 px-3 font-bold text-white">${esc(u.name)}${isSelf ? '<span class="ml-1.5 text-[9px] text-accent-400 font-semibold">(Anda)</span>' : ''}</td>
              <td class="py-2.5 px-3 font-mono text-zinc-400">${esc(u.username)}</td>
              <td class="py-2.5 px-3"><span class="text-[10px] font-bold px-2 py-0.5 rounded border ${roleBadge(u.role)}">${esc(u.role)}</span></td>
              <td class="py-2.5 px-3 text-zinc-500 text-[11px]">${esc(u.provider || 'Lokal')}</td>
              <td class="py-2.5 px-3 text-right space-x-2 whitespace-nowrap">
                <select onchange="updateUserRole(${u.id}, this.value)" ${isSelf ? 'disabled' : ''} class="bg-adm-inner border border-adm-line rounded px-2 py-1 text-[11px] text-white focus:outline-none focus:border-accent-500">
                  <option value="MEMBER" ${u.role === 'MEMBER' ? 'selected' : ''}>Member</option>
                  <option value="ADMIN" ${u.role === 'ADMIN' ? 'selected' : ''}>Admin</option>
                  <option value="OWNER" ${u.role === 'OWNER' ? 'selected' : ''}>Owner</option>
                </select>
                <button onclick="openUserModal(${u.id})" class="text-[11px] text-accent-400 hover:underline">Ubah</button>
                <button onclick="deleteUser(${u.id}, '${esc(u.name)}')" class="text-[11px] text-red-400 hover:underline" ${isSelf ? 'disabled' : ''}>Hapus</button>
              </td>
            </tr>
          `;
        }).join('');
    }

    function openUserModal(id) {
      const u = id ? ADM.users.find(x => x.id === id) : null;
      document.getElementById('modal-user-title').innerText = u ? 'Ubah Pengguna' : 'Tambah Pengguna';
      document.getElementById('user-edit-id').value = u ? u.id : '';
      document.getElementById('user-name').value = u ? u.name : '';
      const unameInput = document.getElementById('user-username');
      unameInput.value = u ? u.username : '';
      unameInput.readOnly = !!u;
      unameInput.classList.toggle('opacity-60', !!u);
      document.getElementById('user-role').value = u ? u.role : 'MEMBER';
      document.getElementById('user-password').value = '';
      document.getElementById('modal-user').classList.remove('hidden');
    }
    function closeUserModal() { document.getElementById('modal-user').classList.add('hidden'); }

    async function saveUserFromModal(e) {
      e.preventDefault();
      const editId = document.getElementById('user-edit-id').value;
      const payload = {
        name: document.getElementById('user-name').value.trim(),
        username: document.getElementById('user-username').value.trim().toLowerCase(),
        role: document.getElementById('user-role').value,
        password: document.getElementById('user-password').value || undefined
      };
      try {
        const res = editId
          ? await apiFetch(`/api/admin/users/${editId}`, { method: 'PUT', body: JSON.stringify(payload) })
          : await apiFetch('/api/admin/users', { method: 'POST', body: JSON.stringify(payload) });
        closeUserModal();
        showToast(res.message, 'success');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    async function updateUserRole(id, role) {
      try {
        const res = await apiFetch(`/api/admin/users/${id}/role`, { method: 'PATCH', body: JSON.stringify({ role }) });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); await refreshAdminData(); }
    }

    async function deleteUser(id, name) {
      if (!confirm(`Hapus pengguna ${name}?`)) return;
      try {
        const res = await apiFetch(`/api/admin/users/${id}`, { method: 'DELETE' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    // SETTINGS & LOGS
    function loadStoreSettingsForm() {
      const s = ADM.settings || {};
      const set = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
      set('set-store-name', s.name); set('set-store-tagline', s.tagline);
      set('set-store-wa', s.whatsapp); set('set-store-email', s.email);
      set('set-store-address', s.address); set('set-store-hours', s.hours);
      set('set-store-instagram', s.instagram); set('set-store-tiktok', s.tiktok);
      set('set-store-announcement', s.announcement);
      document.getElementById('set-store-maintenance').checked = !!s.maintenance;
    }

    async function saveStoreSettings(e) {
      e.preventDefault();
      try {
        const res = await apiFetch('/api/admin/settings', {
          method: 'PUT',
          body: JSON.stringify({
            name: document.getElementById('set-store-name').value.trim() || 'REXAR STORE',
            tagline: document.getElementById('set-store-tagline').value.trim(),
            whatsapp: document.getElementById('set-store-wa').value.trim(),
            email: document.getElementById('set-store-email').value.trim(),
            address: document.getElementById('set-store-address').value.trim(),
            hours: document.getElementById('set-store-hours').value.trim(),
            instagram: document.getElementById('set-store-instagram').value.trim(),
            tiktok: document.getElementById('set-store-tiktok').value.trim(),
            announcement: document.getElementById('set-store-announcement').value.trim(),
            maintenance: document.getElementById('set-store-maintenance').checked
          })
        });
        showToast(res.message, 'success');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    function renderLogs() {
      const tbody = document.getElementById('adm-logs-tbody');
      const q = ((document.getElementById('adm-log-search') || {}).value || '').toLowerCase();
      const list = ADM.logs.filter(l => !q || l.action.toLowerCase().includes(q) || (l.detail || '').toLowerCase().includes(q) || (l.actor || '').toLowerCase().includes(q));
      const iconMap = {
        success: ['fa-circle-check', 'text-emerald-400 bg-emerald-500/10 border-emerald-500/25'],
        error: ['fa-circle-exclamation', 'text-red-400 bg-red-500/10 border-red-500/25'],
        info: ['fa-circle-info', 'text-sky-400 bg-sky-500/10 border-sky-500/25']
      };
      tbody.innerHTML = list.length === 0
        ? '<tr><td colspan="4" class="py-10 text-center text-zinc-500">Belum ada aktivitas tercatat.</td></tr>'
        : list.map(l => {
          const ico = iconMap[l.type] || iconMap.info;
          return `
            <tr class="hover:bg-white/[0.03] transition-colors">
              <td class="py-2.5 px-3 font-mono text-[11px] text-zinc-500 whitespace-nowrap">${new Date(l.time).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' })}</td>
              <td class="py-2.5 px-3 text-zinc-300 whitespace-nowrap">${esc(l.actor || '-')}</td>
              <td class="py-2.5 px-3"><span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-white"><span class="w-5 h-5 rounded-md border flex items-center justify-center ${ico[1]}"><i class="fa-solid ${ico[0]} text-[9px]"></i></span>${esc(l.action)}</span></td>
              <td class="py-2.5 px-3 text-[11px] text-zinc-400">${esc(l.detail || '-')}</td>
            </tr>
          `;
        }).join('');
    }

    async function clearActivityLogs() {
      if (!ADM.logs.length) { showToast('Log aktivitas sudah kosong.', 'info'); return; }
      if (!confirm('Hapus seluruh riwayat log aktivitas?')) return;
      try {
        const res = await apiFetch('/api/admin/logs', { method: 'DELETE' });
        showToast(res.message, 'info');
        await refreshAdminData();
      } catch (err) { showToast(err.message, 'error'); }
    }

    // OWNER REPORT
    const REPORT_SERVICE_META = {
      topup: { label: 'Top Up Game', icon: 'fa-gamepad', color: 'text-accent-400', bar: 'bg-accent-500' },
      joki: { label: 'Jasa Joki', icon: 'fa-ranking-star', color: 'text-sky-400', bar: 'bg-sky-500' },
      akun: { label: 'JB Akun', icon: 'fa-shield-halved', color: 'text-purple-400', bar: 'bg-purple-500' }
    };
    const REPORT_PERIOD_LABEL = { '7': '7 hari terakhir', '30': '30 hari terakhir', '90': '90 hari terakhir', 'all': 'seluruh periode' };

    let reportRequestSeq = 0;
    let lastOwnerReport = null;
    async function renderOwnerReport() {
      if (!ADM.currentUser || ADM.currentUser.role !== 'OWNER') return;
      const period = (document.getElementById('rep-period') || {}).value || '30';
      const reqId = ++reportRequestSeq;
      try {
        const rep = await apiFetch(`/api/admin/report?period=${encodeURIComponent(period)}`);
        if (reqId !== reportRequestSeq) return;
        lastOwnerReport = rep;
        const marginPct = Math.round((rep.profitMargin ?? 0.18) * 100);
        const periodLabel = rep.periodLabel || REPORT_PERIOD_LABEL[period] || '30 hari terakhir';
        const generatedAt = rep.generatedAt ? new Date(rep.generatedAt) : new Date();
        document.getElementById('rep-total-revenue').textContent = `Rp ${rep.totalRevenue.toLocaleString('id-ID')}`;
        document.getElementById('rep-total-count').textContent = `${rep.count} transaksi selesai`;
        document.getElementById('rep-total-profit').textContent = `Rp ${rep.profit.toLocaleString('id-ID')}`;
        document.getElementById('rep-profit-note').textContent = `Estimasi ${marginPct}% dari omset`;
        document.getElementById('rep-avg-order').textContent = `Rp ${rep.avgOrder.toLocaleString('id-ID')}`;
        document.getElementById('rep-avg-note').textContent = `Dari ${rep.count} transaksi pada periode ini`;
        document.getElementById('rep-best-day').textContent = rep.bestDay ? rep.bestDay.label : '-';
        document.getElementById('rep-best-day-value').textContent = rep.bestDay ? `Rp ${rep.bestDay.total.toLocaleString('id-ID')}` : 'Belum ada transaksi';
        document.getElementById('rep-period-label').textContent = `Rincian omset ${periodLabel}`;
        document.getElementById('rep-meta').textContent = `Periode: ${periodLabel} • Diperbarui ${generatedAt.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })}`;
        document.getElementById('rep-status-note').textContent = `${rep.pendingCount} pending • ${rep.processingCount ?? 0} diproses • ${rep.rejectedCount} ditolak • ${rep.expiredCount ?? 0} kedaluwarsa`;

        const chart = document.getElementById('rep-trend-chart');
        const max = Math.max(...rep.trend.map(b => b.total), 1);
        document.getElementById('rep-trend-total').textContent = `Rp ${rep.totalRevenue.toLocaleString('id-ID')}`;
        chart.innerHTML = rep.trend.map((b, i) => {
          const pct = b.total > 0 ? Math.max(5, Math.round((b.total / max) * 100)) : 2;
          const showLabel = rep.trend.length <= 12 || i % 5 === 0 || i === rep.trend.length - 1;
          return `<div class="flex-1 h-full flex flex-col items-center justify-end gap-1.5 min-w-0" title="${esc(b.title)}: Rp ${b.total.toLocaleString('id-ID')}"><div class="flex-1 w-full flex items-end justify-center min-h-0"><div class="w-full max-w-[28px] rounded-t-md transition-all ${b.total > 0 ? 'bg-gradient-to-t from-accent-500/25 to-accent-400' : 'bg-white/5'}" style="height:${pct}%"></div></div><span class="text-[9px] text-zinc-500 whitespace-nowrap overflow-hidden">${showLabel ? esc(b.label) : ''}</span></div>`;
        }).join('');

        const grand = rep.totalRevenue || 1;
        document.getElementById('rep-service-composition').innerHTML = Object.entries(REPORT_SERVICE_META).map(([key, meta]) => {
          const a = rep.services[key] || { count: 0, total: 0 };
          const share = Math.round((a.total / grand) * 100);
          return `<div class="space-y-1.5"><div class="flex items-center justify-between gap-2 text-[11px]"><span class="flex items-center gap-2 text-zinc-300 font-semibold"><i class="fa-solid ${meta.icon} ${meta.color} text-[10px]"></i>${meta.label}</span><span class="font-mono text-white">Rp ${a.total.toLocaleString('id-ID')}</span></div><div class="h-1.5 rounded-full bg-white/5 overflow-hidden"><div class="h-full ${meta.bar}" style="width:${share}%"></div></div><div class="flex items-center justify-between text-[10px] text-zinc-500"><span>${a.count} transaksi</span><span>${share}% omset</span></div></div>`;
        }).join('');

        document.getElementById('rep-top-products').innerHTML = rep.topProducts.length === 0
          ? '<tr><td colspan="3" class="py-8 text-center text-zinc-500">Belum ada produk terjual pada periode ini.</td></tr>'
          : rep.topProducts.map((p, i) => `<tr class="hover:bg-white/[0.03]"><td class="py-2.5 px-3"><div class="flex items-center gap-2.5 min-w-0"><span class="w-5 h-5 rounded-md bg-adm-inner border border-adm-line text-[10px] font-bold text-zinc-400 flex items-center justify-center flex-shrink-0">${i + 1}</span><span class="text-white font-semibold truncate max-w-[240px]">${esc(p.item)}</span></div></td><td class="py-2.5 px-3 text-zinc-400 font-mono">${p.qty}x</td><td class="py-2.5 px-3 text-right font-mono font-bold text-accent-400 whitespace-nowrap">Rp ${p.total.toLocaleString('id-ID')}</td></tr>`).join('');

        document.getElementById('rep-payment-table').innerHTML = rep.payments.length === 0
          ? '<tr><td colspan="3" class="py-8 text-center text-zinc-500">Belum ada pembayaran masuk.</td></tr>'
          : rep.payments.map(p => {
              const share = Math.round((p.total / grand) * 100);
              return `<tr><td class="py-2.5 px-3"><span class="text-white font-semibold text-[11px] block">${esc(p.name)}</span><div class="h-1 rounded-full bg-white/5 overflow-hidden mt-1.5"><div class="h-full bg-accent-500" style="width:${share}%"></div></div></td><td class="py-2.5 px-3 text-zinc-400 font-mono text-[11px]">${p.count}x</td><td class="py-2.5 px-3 text-right font-mono font-bold text-white whitespace-nowrap">Rp ${p.total.toLocaleString('id-ID')}</td></tr>`;
            }).join('');

        document.getElementById('rep-recent-orders').innerHTML = rep.recentOrders.length === 0
          ? '<tr><td colspan="6" class="py-8 text-center text-zinc-500">Belum ada transaksi selesai.</td></tr>'
          : rep.recentOrders.map(o => `<tr class="hover:bg-white/[0.03]"><td class="py-2.5 px-3 font-mono font-bold text-accent-400 whitespace-nowrap">${esc(o.id)}</td><td class="py-2.5 px-3 text-white whitespace-nowrap">${esc(o.customer)}</td><td class="py-2.5 px-3 text-zinc-300 max-w-[260px] truncate">${esc(o.item)}</td><td class="py-2.5 px-3 text-zinc-400 text-[11px] whitespace-nowrap">${esc(o.payment)}</td><td class="py-2.5 px-3 text-right font-mono font-bold text-white whitespace-nowrap">Rp ${o.total.toLocaleString('id-ID')}</td><td class="py-2.5 px-3 text-right text-zinc-500 text-[11px] whitespace-nowrap">${new Date(o.paidAt || o.createdAt).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' })}</td></tr>`).join('');
      } catch (err) {
        showToast(err.message, 'error');
      }
    }

    function reportPdfMoney(value) {
      return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    }

    function reportPdfDateTime(value, withTime = false) {
      if (!value) return '-';
      const d = value instanceof Date ? value : new Date(value);
      if (Number.isNaN(d.getTime())) return '-';
      return d.toLocaleDateString('id-ID', withTime
        ? { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }
        : { day: '2-digit', month: 'short', year: 'numeric' });
    }

    function buildReportPdfHtml(rep) {
      const storeName = (ADM.settings && ADM.settings.name) ? ADM.settings.name : 'REXAR STORE';
      const marginPct = Math.round((rep.profitMargin ?? 0.18) * 100);
      const periodLabel = rep.periodLabel || REPORT_PERIOD_LABEL[rep.period] || '30 hari terakhir';
      const generatedDate = rep.generatedAt ? new Date(rep.generatedAt) : new Date();
      const grand = rep.totalRevenue || 1;
      const serviceColors = { topup: '#d97706', joki: '#0284c7', akun: '#7c3aed' };
      const thStyle = (align = 'left') => `padding:3px 4px;text-align:${align};font-size:7.5px;color:#6b7280;font-weight:700;text-transform:uppercase;letter-spacing:.3px;border-bottom:1px solid #e5e7eb;`;
      const sectionTitle = (title, sub) => `<div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;margin-bottom:6px;">
        <span style="font-size:11px;font-weight:800;color:#111827;">${esc(title)}</span>
        ${sub ? `<span style="font-size:7.5px;color:#6b7280;text-align:right;">${esc(sub)}</span>` : ''}
      </div>`;

      const kpis = [
        { label: 'Total Omset', value: reportPdfMoney(rep.totalRevenue), sub: `${rep.count} transaksi selesai`, color: '#111827', small: false },
        { label: 'Estimasi Laba Bersih', value: reportPdfMoney(rep.profit), sub: `Estimasi ${marginPct}% dari omset`, color: '#047857', small: false },
        { label: 'Rata-rata / Transaksi', value: reportPdfMoney(rep.avgOrder), sub: `Dari ${rep.count} transaksi`, color: '#111827', small: false },
        { label: 'Hari Terbaik', value: rep.bestDay ? rep.bestDay.label : '-', sub: rep.bestDay ? reportPdfMoney(rep.bestDay.total) : 'Belum ada transaksi', color: '#111827', small: true }
      ];
      const kpiHtml = kpis.map(k => `
        <div style="flex:1;min-width:0;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:7px 10px;">
          <div style="font-size:7.5px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.4px;">${esc(k.label)}</div>
          <div style="font-size:${k.small ? 12 : 16}px;font-weight:800;color:${k.color};font-family:'JetBrains Mono',monospace;margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(k.value)}</div>
          <div style="font-size:7.5px;color:#6b7280;margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(k.sub)}</div>
        </div>`).join('');

      const trendMax = Math.max(...rep.trend.map(b => Number(b.total) || 0), 1);
      const trendBars = rep.trend.map((b, i) => {
        const val = Number(b.total) || 0;
        const pct = val > 0 ? Math.max(5, Math.round((val / trendMax) * 100)) : 1.5;
        const showLabel = rep.trend.length <= 12 || i % 5 === 0 || i === rep.trend.length - 1;
        return `<div style="flex:1;min-width:0;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:2px;">
          <div style="width:100%;flex:1;display:flex;align-items:flex-end;justify-content:center;min-height:0;">
            <div style="width:68%;max-width:16px;height:${pct}%;background:${val > 0 ? '#f59e0b' : '#e5e7eb'};border-radius:3px 3px 0 0;"></div>
          </div>
          <span style="font-size:6.5px;line-height:1;color:#6b7280;white-space:nowrap;">${showLabel ? esc(b.label) : ''}</span>
        </div>`;
      }).join('');

      const serviceKeys = Object.keys(REPORT_SERVICE_META);
      const serviceHtml = serviceKeys.map((key, idx) => {
        const label = REPORT_SERVICE_META[key].label;
        const a = rep.services[key] || { count: 0, total: 0 };
        const share = Math.round((a.total / grand) * 100);
        return `<div style="margin-bottom:${idx === serviceKeys.length - 1 ? 0 : 7}px;">
          <div style="display:flex;justify-content:space-between;gap:8px;font-size:9px;margin-bottom:2px;">
            <span style="font-weight:700;color:#111827;">${esc(label)}</span>
            <span style="font-weight:700;color:#111827;font-family:'JetBrains Mono',monospace;">${reportPdfMoney(a.total)}</span>
          </div>
          <div style="height:5px;background:#f3f4f6;border-radius:99px;overflow:hidden;">
            <div style="height:100%;width:${share}%;background:${serviceColors[key] || '#f59e0b'};border-radius:99px;"></div>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:7.5px;color:#6b7280;margin-top:2px;"><span>${a.count} transaksi</span><span>${share}% omset</span></div>
        </div>`;
      }).join('');

      const topProductsHtml = rep.topProducts.length === 0
        ? '<tr><td colspan="3" style="padding:12px;text-align:center;color:#9ca3af;font-size:8.5px;">Belum ada produk terjual pada periode ini.</td></tr>'
        : rep.topProducts.map((p, i) => `<tr>
            <td style="padding:3.5px 4px;border-top:1px solid #f1f5f9;font-size:8.5px;">
              <span style="display:inline-block;width:14px;height:14px;line-height:14px;text-align:center;border-radius:4px;background:#f3f4f6;color:#4b5563;font-size:7px;font-weight:700;margin-right:4px;">${i + 1}</span>
              <span style="font-weight:600;color:#111827;display:inline-block;max-width:245px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:middle;">${esc(p.item)}</span>
            </td>
            <td style="padding:3.5px 4px;border-top:1px solid #f1f5f9;text-align:center;font-size:8.5px;color:#4b5563;font-family:'JetBrains Mono',monospace;">${p.qty}x</td>
            <td style="padding:3.5px 4px;border-top:1px solid #f1f5f9;text-align:right;font-size:8.5px;font-weight:700;color:#b45309;font-family:'JetBrains Mono',monospace;white-space:nowrap;">${reportPdfMoney(p.total)}</td>
          </tr>`).join('');

      const paymentsHtml = rep.payments.length === 0
        ? '<tr><td colspan="3" style="padding:12px;text-align:center;color:#9ca3af;font-size:8.5px;">Belum ada pembayaran masuk.</td></tr>'
        : rep.payments.map(p => {
            const share = Math.round((p.total / grand) * 100);
            return `<tr>
              <td style="padding:3.5px 4px;border-top:1px solid #f1f5f9;font-size:8.5px;">
                <div style="font-weight:600;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:190px;">${esc(p.name)}</div>
                <div style="height:3px;background:#f3f4f6;border-radius:99px;overflow:hidden;margin-top:2px;"><div style="height:100%;width:${share}%;background:#f59e0b;"></div></div>
              </td>
              <td style="padding:3.5px 4px;border-top:1px solid #f1f5f9;text-align:center;font-size:8.5px;color:#4b5563;font-family:'JetBrains Mono',monospace;">${p.count}x</td>
              <td style="padding:3.5px 4px;border-top:1px solid #f1f5f9;text-align:right;font-size:8.5px;font-weight:700;color:#111827;font-family:'JetBrains Mono',monospace;white-space:nowrap;">${reportPdfMoney(p.total)}</td>
            </tr>`;
          }).join('');

      const recentHtml = rep.recentOrders.length === 0
        ? '<tr><td colspan="6" style="padding:12px;text-align:center;color:#9ca3af;font-size:8.5px;">Belum ada transaksi selesai.</td></tr>'
        : rep.recentOrders.map(o => `<tr>
            <td style="padding:3px 4px;border-top:1px solid #f1f5f9;font-family:'JetBrains Mono',monospace;font-weight:700;color:#b45309;font-size:8px;white-space:nowrap;">${esc(o.id)}</td>
            <td style="padding:3px 4px;border-top:1px solid #f1f5f9;font-weight:600;color:#111827;font-size:8px;white-space:nowrap;">${esc(o.customer)}</td>
            <td style="padding:3px 4px;border-top:1px solid #f1f5f9;color:#374151;font-size:8px;"><span style="display:inline-block;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:bottom;">${esc(o.item)}</span></td>
            <td style="padding:3px 4px;border-top:1px solid #f1f5f9;color:#6b7280;font-size:7.5px;white-space:nowrap;">${esc(o.payment)}</td>
            <td style="padding:3px 4px;border-top:1px solid #f1f5f9;text-align:right;font-weight:700;font-family:'JetBrains Mono',monospace;color:#111827;font-size:8px;white-space:nowrap;">${reportPdfMoney(o.total)}</td>
            <td style="padding:3px 4px;border-top:1px solid #f1f5f9;text-align:right;color:#6b7280;font-size:7.5px;white-space:nowrap;">${esc(reportPdfDateTime(o.paidAt || o.createdAt))}</td>
          </tr>`).join('');

      const statusSummary = `Pending ${rep.pendingCount} • Diproses ${rep.processingCount ?? 0} • Ditolak ${rep.rejectedCount} • Kedaluwarsa ${rep.expiredCount ?? 0}`;

      return `
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;border-bottom:2px solid #f59e0b;padding-bottom:7px;margin-bottom:9px;">
          <div>
            <div style="font-size:7.5px;font-weight:800;letter-spacing:1.2px;color:#b45309;text-transform:uppercase;">${esc(storeName)} • Laporan Penjualan</div>
            <div style="font-size:20px;font-weight:800;color:#111827;line-height:1.15;margin-top:2px;">Rekapitulasi Laporan Penjualan</div>
            <div style="font-size:8.5px;color:#6b7280;margin-top:2px;">Periode: <strong style="color:#111827;">${esc(periodLabel)}</strong> • Omset dihitung dari tanggal lunas (fallback tanggal order)</div>
          </div>
          <div style="text-align:right;font-size:8px;color:#6b7280;line-height:1.5;flex-shrink:0;">
            <span style="display:inline-block;background:#fef3c7;color:#92400e;font-weight:700;padding:2px 8px;border-radius:99px;font-size:8px;">${esc(periodLabel)}</span>
            <div style="margin-top:3px;">Dibuat: <strong style="color:#111827;">${esc(reportPdfDateTime(generatedDate, true))}</strong></div>
          </div>
        </div>

        <div style="display:flex;gap:7px;margin-bottom:9px;">${kpiHtml}</div>

        <div style="display:flex;gap:7px;margin-bottom:9px;align-items:stretch;">
          <div class="pdf-avoid-break" style="flex:1.55;min-width:0;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;padding:8px 10px;">
            ${sectionTitle('Tren Omset', `Total ${periodLabel}: ${reportPdfMoney(rep.totalRevenue)}`)}
            <div style="display:flex;align-items:flex-end;gap:2px;height:78px;">${trendBars}</div>
          </div>
          <div class="pdf-avoid-break" style="flex:1;min-width:0;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;padding:8px 10px;">
            ${sectionTitle('Komposisi Layanan', 'Kontribusi omset')}
            ${serviceHtml}
          </div>
        </div>

        <div style="display:flex;gap:7px;margin-bottom:9px;align-items:stretch;">
          <div class="pdf-avoid-break" style="flex:1;min-width:0;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;padding:8px 10px;">
            ${sectionTitle('Produk Terlaris', '5 produk dengan omset tertinggi')}
            <table style="width:100%;border-collapse:collapse;">
              <thead><tr>
                <th style="${thStyle('left')}">Produk</th>
                <th style="${thStyle('center')}">Terjual</th>
                <th style="${thStyle('right')}">Omset</th>
              </tr></thead>
              <tbody>${topProductsHtml}</tbody>
            </table>
          </div>
          <div class="pdf-avoid-break" style="flex:1;min-width:0;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;padding:8px 10px;">
            ${sectionTitle('Metode Pembayaran', 'Distribusi transaksi selesai')}
            <table style="width:100%;border-collapse:collapse;">
              <thead><tr>
                <th style="${thStyle('left')}">Metode</th>
                <th style="${thStyle('center')}">Transaksi</th>
                <th style="${thStyle('right')}">Nominal</th>
              </tr></thead>
              <tbody>${paymentsHtml}</tbody>
            </table>
          </div>
        </div>

        <div class="pdf-avoid-break" style="background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;padding:8px 10px;">
          ${sectionTitle('Transaksi Selesai Terbaru', statusSummary)}
          <table style="width:100%;border-collapse:collapse;">
            <thead><tr>
              <th style="${thStyle('left')}">Kode</th>
              <th style="${thStyle('left')}">Pelanggan</th>
              <th style="${thStyle('left')}">Item</th>
              <th style="${thStyle('left')}">Metode</th>
              <th style="${thStyle('right')}">Total</th>
              <th style="${thStyle('right')}">Tanggal</th>
            </tr></thead>
            <tbody>${recentHtml}</tbody>
          </table>
        </div>

        <div style="display:flex;justify-content:space-between;gap:10px;border-top:1px solid #e5e7eb;margin-top:7px;padding-top:5px;font-size:7.5px;color:#6b7280;">
          <span>Dokumen dibuat otomatis oleh Panel Admin ${esc(storeName)}.</span>
          <span>Estimasi laba bersih memakai margin ${marginPct}% dari total omset.</span>
        </div>
      `;
    }

    async function exportReportPdf() {
      if (!ADM.currentUser || ADM.currentUser.role !== 'OWNER') return;
      if (!lastOwnerReport) {
        showToast('Laporan belum selesai dimuat. Coba lagi sebentar.', 'error');
        return;
      }
      const pdfLib = window.html2pdf;
      if (typeof pdfLib !== 'function') {
        showToast('Library PDF belum termuat, membuka dialog cetak browser...', 'info');
        setTimeout(() => window.print(), 300);
        return;
      }

      const btn = document.getElementById('rep-pdf-btn');
      const originalBtn = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyiapkan PDF...';
      }

      const overlay = document.createElement('div');
      overlay.id = 'report-pdf-loading';
      overlay.setAttribute('data-html2canvas-ignore', 'true');
      overlay.style.cssText = "position:fixed;inset:0;z-index:99999;background:rgba(10,11,13,0.95);display:flex;align-items:center;justify-content:center;font-family:'Plus Jakarta Sans',sans-serif;";
      overlay.innerHTML = '<div style="display:flex;flex-direction:column;align-items:center;gap:10px;color:#fff;font-size:12px;font-weight:600;"><i class="fa-solid fa-file-pdf" style="font-size:30px;color:#fbbf24;"></i><span>Menyiapkan PDF laporan...</span></div>';

      const holder = document.createElement('div');
      holder.id = 'report-pdf-holder';
      holder.style.cssText = 'width:1040px;background:#ffffff;';
      holder.innerHTML = `<div id="report-pdf-root" style="width:1040px;box-sizing:border-box;padding:24px;background:#ffffff;color:#111827;font-family:'Plus Jakarta Sans',Arial,sans-serif;font-size:10px;line-height:1.3;">${buildReportPdfHtml(lastOwnerReport)}</div>`;

      document.body.appendChild(holder);
      document.body.appendChild(overlay);

      try {
        const rep = lastOwnerReport;
        const filename = `laporan-rexar-${rep.period || '30'}-${new Date().toISOString().slice(0, 10)}.pdf`;
        await pdfLib().set({
          margin: [7, 8, 8, 8],
          filename,
          image: { type: 'jpeg', quality: 0.98 },
          html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff', logging: false, scrollX: 0, scrollY: 0 },
          jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape', compress: true },
          pagebreak: { mode: ['css', 'legacy'], avoid: ['.pdf-avoid-break', 'tr'] }
        }).from(holder).save();
        showToast('PDF laporan berhasil diunduh.', 'success');
      } catch (err) {
        showToast('Gagal membuat PDF, membuka dialog cetak browser...', 'error');
        setTimeout(() => window.print(), 400);
      } finally {
        holder.remove();
        overlay.remove();
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = originalBtn;
        }
      }
    }

    function exportReportExcel() {
      const period = (document.getElementById('rep-period') || {}).value || '30';
      window.location.href = `/api/admin/report/export-excel?period=${encodeURIComponent(period)}`;
    }

    function exportReportCSV() {
      const period = (document.getElementById('rep-period') || {}).value || '30';
      window.location.href = `/api/admin/report/export-csv?period=${encodeURIComponent(period)}`;
    }

    function renderAdminAll() {
      updateAdminKPIs();
      renderDashboard();
      renderAdminOrders();
      renderAllOrdersTable();
      populateAdminGameSelect();
      renderAdminTopupItems();
      renderAdminJokiItems();
      renderAdminAccountsTable();
      renderConsignmentsTable();
      renderGames();
      renderPayments();
      renderVouchers();
      renderUsers();
      renderLogs();
      if (ADM.currentTab === 'report') renderOwnerReport();
    }

    function showToast(msg, type = 'info') {
      const shelf = document.getElementById('toast-shelf');
      const toast = document.createElement('div');
      const theme = {
        success: 'bg-emerald-600 text-white border-emerald-400',
        error: 'bg-red-600 text-white border-red-400',
        info: 'bg-adm-card text-white border-accent-500'
      };
      toast.className = `${theme[type] || theme.info} border px-4 py-2.5 rounded-lg text-xs font-semibold flex items-center gap-2 transition-all duration-300 translate-y-3 opacity-0 pointer-events-auto shadow-xl`;
      toast.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-circle-check' : (type === 'error' ? 'fa-circle-exclamation' : 'fa-bell')}"></i><span>${esc(msg)}</span>`;
      shelf.appendChild(toast);
      requestAnimationFrame(() => toast.classList.remove('translate-y-3', 'opacity-0'));
      setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => toast.remove(), 300);
      }, 3500);
    }

    window.addEventListener('DOMContentLoaded', () => {
      applyAdminRBAC();
      renderAdminAll();
      switchAdminSub('dashboard');
    });
  </script>
</body>
</html>
