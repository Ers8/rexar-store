<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $initialData['settings']['name'] ?? 'REXAR STORE' }} — Top Up Game & Jual Beli Akun Resmi</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap"
    rel="stylesheet">

  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: {
            sans: ['"Plus Jakarta Sans"', 'sans-serif'],
            mono: ['"JetBrains Mono"', 'monospace'],
          },
          colors: {
            accent: { 400: '#fbbf24', 500: '#f59e0b', 600: '#d97706' },
            surface: {
              base: '#111214',
              card: '#18191c',
              inner: '#202226',
              hover: '#26282e',
              border: '#2c2e33',
              borderHover: '#3e4148'
            }
          }
        }
      }
    }
  </script>

  <style>
    body { background-color: #111214; color: #f4f4f5; font-family: 'Plus Jakarta Sans', sans-serif; }
    .active-card { border-color: #f59e0b !important; background-color: #23211b !important; }
    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
  </style>

  @if ($initialData['midtrans']['enabled'] ?? false)
  <script src="{{ $initialData['midtrans']['snapUrl'] }}" data-client-key="{{ $initialData['midtrans']['clientKey'] }}"></script>
  @endif
</head>

<body class="min-h-screen flex flex-col bg-surface-base text-zinc-100 antialiased selection:bg-accent-500 selection:text-zinc-950">

  <!-- TOP BAR / ANNOUNCEMENT -->
  <div class="bg-accent-500 text-zinc-950 text-xs py-1.5 px-4 text-center font-semibold flex items-center justify-center gap-2">
    <span class="bg-zinc-950 text-accent-400 text-[10px] uppercase font-bold px-2 py-0.5 rounded">Official</span>
    <span id="store-announcement">{{ $initialData['settings']['announcement'] }}</span>
  </div>

  <!-- MAINTENANCE BANNER -->
  <div id="maintenance-banner" class="{{ !empty($initialData['settings']['maintenance']) ? '' : 'hidden' }} bg-red-950/80 border-b border-red-500/40 text-red-200 text-xs py-2 px-4 text-center font-semibold">
    <i class="fa-solid fa-triangle-exclamation mr-1.5 text-amber-400"></i>
    Mode Maintenance aktif — Pemesanan baru sementara dinonaktifkan oleh Admin.
  </div>

  @if(session('error'))
  <div class="bg-red-950/80 border-b border-red-500/40 text-red-200 text-xs py-2 px-4 text-center font-semibold">
    <i class="fa-solid fa-circle-exclamation mr-1.5"></i>{{ session('error') }}
  </div>
  @endif

  <!-- NAVIGATION HEADER -->
  <header class="sticky top-0 z-40 bg-surface-card border-b border-surface-border">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">

      <div class="flex items-center cursor-pointer" onclick="navigateTo('topup')">
        <div>
          <span class="text-lg font-extrabold tracking-tight text-white flex items-center gap-1">
            REXAR<span class="text-accent-500">STORE</span>
          </span>
          <span id="store-tagline" class="block text-[9px] uppercase tracking-widest text-zinc-400 font-semibold -mt-1">{{ $initialData['settings']['tagline'] ?? 'Digital Gaming Store' }}</span>
        </div>
      </div>

      <nav class="hidden md:flex items-center gap-1 text-sm font-semibold">
        <button id="nav-btn-topup" onclick="navigateTo('topup')"
          class="px-4 py-2 rounded-lg transition-colors flex items-center gap-2 bg-surface-inner text-accent-400 border border-surface-border">
          Top Up Game
        </button>

        <button id="nav-btn-joki" onclick="navigateTo('joki')"
          class="px-4 py-2 rounded-lg text-zinc-400 hover:text-white hover:bg-surface-inner transition-colors flex items-center gap-2">
          Jasa Joki
        </button>

        <button id="nav-btn-jbakun" onclick="navigateTo('jbakun')"
          class="px-4 py-2 rounded-lg text-zinc-400 hover:text-white hover:bg-surface-inner transition-colors flex items-center gap-2">
          Jual Beli Akun
        </button>

        <button id="nav-btn-invoice" onclick="navigateTo('invoice')"
          class="px-4 py-2 rounded-lg text-zinc-400 hover:text-white hover:bg-surface-inner transition-colors flex items-center gap-2">
          Cek Transaksi
        </button>
      </nav>

      <div class="flex items-center gap-2">
        <a id="btn-header-login" href="{{ route('login') }}"
          class="px-3.5 py-1.5 rounded-lg text-xs font-bold bg-accent-500 hover:bg-accent-400 text-zinc-950 flex items-center transition-colors">
          <span>Masuk</span>
        </a>

        <div id="header-user-chip"
          class="hidden items-center gap-2 bg-surface-inner border border-surface-border px-2.5 py-1 rounded-lg text-xs">
          <div class="flex items-center gap-1.5">
            <span id="header-user-role-dot" class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <span id="header-user-name" class="font-bold text-white max-w-[100px] truncate">Member</span>
            <span id="header-user-role"
              class="text-[10px] bg-surface-card text-accent-400 px-1.5 py-0.2 rounded border border-surface-border font-semibold">MEMBER</span>
          </div>
          <button onclick="openProfileModal()" title="Pengaturan Akun / Profil"
            class="text-zinc-400 hover:text-accent-400 ml-0.5 pl-1.5 border-l border-surface-border">
            <i class="fa-solid fa-user-gear"></i>
          </button>
          <button onclick="openMyOrdersModal()" title="Riwayat Transaksi Saya"
            class="text-zinc-400 hover:text-accent-400 pl-1.5 border-l border-surface-border">
            <i class="fa-solid fa-clock-rotate-left"></i>
          </button>
          <button onclick="logoutUser()" title="Keluar (Logout)"
            class="text-zinc-400 hover:text-red-400 pl-1.5 border-l border-surface-border">
            <i class="fa-solid fa-power-off"></i>
          </button>
        </div>

        @if (in_array($initialData['currentUser']['role'] ?? null, ['ADMIN', 'OWNER'], true))
        <button onclick="goToAdmin()" id="btn-admin-header"
          class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface-inner hover:bg-surface-hover border border-surface-border text-zinc-300 hover:text-white flex items-center gap-2 transition-colors"
          title="Buka panel admin">
          <i class="fa-solid fa-shield-halved text-[11px]"></i>
          <span class="hidden sm:inline">Admin</span>
        </button>
        @endif

        <a href="https://wa.me/{{ preg_replace('/\D+/', '', $initialData['settings']['whatsapp'] ?? '6281234567890') }}" target="_blank"
          class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white flex items-center transition-colors">
          <span>CS</span>
        </a>
      </div>
    </div>

    <div class="md:hidden flex items-center justify-around border-t border-surface-border bg-surface-card px-2 py-2.5 text-xs">
      <button onclick="navigateTo('topup')" id="mob-topup" class="text-accent-500 font-semibold"><span>Top Up</span></button>
      <button onclick="navigateTo('joki')" id="mob-joki" class="text-zinc-400 hover:text-white"><span>Joki</span></button>
      <button onclick="navigateTo('jbakun')" id="mob-jbakun" class="text-zinc-400 hover:text-white"><span>JB Akun</span></button>
      <button onclick="navigateTo('invoice')" id="mob-invoice" class="text-zinc-400 hover:text-white"><span>Cek</span></button>
      @if (in_array($initialData['currentUser']['role'] ?? null, ['ADMIN', 'OWNER'], true))
      <button onclick="goToAdmin()" id="mob-admin" class="text-zinc-400 hover:text-white"><span>Admin</span></button>
      @endif
    </div>
  </header>

  <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">

    <!-- SECTION 1: TOP UP GAME -->
    <section id="view-topup" class="space-y-6">
      <div id="topup-catalog-view" class="space-y-5">
        <div class="rounded-2xl border border-surface-border bg-surface-card overflow-hidden">
          <div class="grid grid-cols-1 lg:grid-cols-5 items-stretch">
            <div class="lg:col-span-2 p-5 sm:p-8 flex flex-col justify-center bg-surface-card">
              <span class="inline-flex items-center gap-1.5 self-start text-[10px] font-bold uppercase tracking-wider bg-accent-500 text-zinc-950 px-2.5 py-1 rounded">
                <i class="fa-solid fa-fire text-[9px]"></i> Promo Spesial
              </span>
              <h2 class="text-xl sm:text-3xl font-extrabold text-white leading-tight mt-3">Top Up Mobile Legends, Diamond Masuk Otomatis</h2>
              <p class="text-xs sm:text-sm text-zinc-400 mt-2">Harga resmi Moonton, proses 1–3 detik, layanan 24 jam. Bayar via QRIS, e-wallet, atau transfer bank.</p>
              <div class="flex flex-wrap gap-2 mt-4 text-[10px] sm:text-[11px] font-semibold">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface-inner border border-surface-border text-zinc-300"><i class="fa-solid fa-bolt text-emerald-400"></i> Proses 1–3 detik</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface-inner border border-surface-border text-zinc-300"><i class="fa-solid fa-shield-halved text-accent-400"></i> 100% Resmi</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface-inner border border-surface-border text-zinc-300"><i class="fa-solid fa-headset text-sky-400"></i> Layanan 24 Jam</span>
              </div>
              <button onclick="selectGameFromCatalog('mlbb')"
                class="mt-5 self-start px-5 py-2.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs sm:text-sm flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-bolt text-[11px]"></i> Top Up Sekarang
              </button>
            </div>

            <div class="order-first lg:order-none lg:col-span-3 relative bg-surface-card flex items-center overflow-hidden">
              <img src="{{ asset('assets/img/banner-mobile-legend.jpg') }}" alt="Promo Top Up Mobile Legends: Bang Bang" class="block w-full h-auto">
              <div class="hidden lg:block absolute inset-y-0 left-0 w-28 xl:w-36 bg-gradient-to-r from-surface-card via-surface-card/70 to-transparent pointer-events-none"></div>
              <div class="lg:hidden absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-surface-card via-surface-card/70 to-transparent pointer-events-none"></div>
            </div>
          </div>
        </div>

        <div class="rounded-xl bg-surface-card border border-surface-border p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">Katalog Top Up Game</h1>
            <p class="text-xs sm:text-sm text-zinc-400">Pilih game di bawah ini untuk melakukan top up diamond, UC, atau voucher resmi 24 jam.</p>
          </div>

          <div class="relative w-full md:w-72">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-zinc-500 text-xs"></i>
            <input type="text" id="catalog-search" oninput="renderGameCatalog()"
              placeholder="Cari game... (MLBB, FF, Valorant)"
              class="w-full bg-surface-inner border border-surface-border rounded-lg pl-9 pr-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-accent-500">
          </div>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto hide-scrollbar pb-1 text-xs">
          <button onclick="filterGameCatalog('all')" id="cat-btn-all" class="px-4 py-2 rounded-lg bg-accent-500 text-zinc-950 font-bold whitespace-nowrap">Semua Game</button>
          <button onclick="filterGameCatalog('moba')" id="cat-btn-moba" class="px-4 py-2 rounded-lg bg-surface-card border border-surface-border text-zinc-400 hover:text-white font-medium whitespace-nowrap">MOBA</button>
          <button onclick="filterGameCatalog('fps')" id="cat-btn-fps" class="px-4 py-2 rounded-lg bg-surface-card border border-surface-border text-zinc-400 hover:text-white font-medium whitespace-nowrap">Battle Royale & FPS</button>
          <button onclick="filterGameCatalog('rpg')" id="cat-btn-rpg" class="px-4 py-2 rounded-lg bg-surface-card border border-surface-border text-zinc-400 hover:text-white font-medium whitespace-nowrap">RPG & Lainnya</button>
        </div>

        <div id="game-catalog-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4"></div>
      </div>

      <!-- SUB-VIEW B: DETAIL FORM TOP UP -->
      <div id="topup-detail-view" class="hidden space-y-6">
        <div>
          <button onclick="showTopupCatalog()"
            class="px-3.5 py-1.5 rounded-lg bg-surface-card hover:bg-surface-hover border border-surface-border text-xs font-semibold text-zinc-300 hover:text-white inline-flex items-center gap-2 transition-colors">
            <i class="fa-solid fa-arrow-left text-[11px]"></i>
            Kembali ke Katalog Game
          </button>
        </div>

        <div class="rounded-xl bg-surface-card border border-surface-border p-5 sm:p-6">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
            <div class="flex items-center gap-4">
              <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-xl bg-surface-inner border border-surface-border overflow-hidden relative flex-shrink-0">
                <img id="det-game-img" alt="" class="w-full h-full object-cover object-top hidden">
                <div id="det-game-fallback" class="w-full h-full flex flex-col items-center justify-center font-extrabold text-white">
                  <span id="det-game-code" class="text-xs uppercase tracking-widest text-accent-500">MLBB</span>
                  <i id="det-game-icon" class="fa-solid fa-crown text-zinc-300 text-lg mt-0.5"></i>
                </div>
              </div>

              <div class="space-y-1">
                <div class="flex items-center gap-2">
                  <h1 id="det-game-name" class="text-xl sm:text-2xl font-bold text-white tracking-tight">Mobile Legends: Bang Bang</h1>
                  <span id="det-game-pub" class="text-[10px] bg-surface-inner text-zinc-300 font-semibold px-2 py-0.5 rounded border border-surface-border">Moonton</span>
                </div>
                <p id="det-game-desc" class="text-xs text-zinc-400 max-w-xl"></p>
                <div class="flex items-center gap-4 text-[11px] text-zinc-400 pt-1">
                  <span class="flex items-center gap-1 text-emerald-400"><i class="fa-solid fa-bolt"></i> Proses Cepat</span>
                  <span class="flex items-center gap-1 text-accent-400"><i class="fa-solid fa-star"></i> 4.9 / 5.0</span>
                  <span class="flex items-center gap-1"><i class="fa-solid fa-headset"></i> Layanan 24 Jam</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
          <div class="lg:col-span-8 space-y-6">
            <div class="bg-surface-card border border-surface-border rounded-xl p-5 sm:p-6">
              <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                  <span class="w-6 h-6 rounded-md bg-accent-500 text-zinc-950 font-extrabold text-xs flex items-center justify-center">1</span>
                  <h2 class="text-base font-bold text-white">Masukkan Data Akun</h2>
                </div>
                <button onclick="toggleIdGuide()" class="text-xs text-accent-400 hover:underline flex items-center gap-1 font-medium">
                  <i class="fa-regular fa-circle-question"></i> Petunjuk ID
                </button>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                <div id="tu-uid-col" class="sm:col-span-6 space-y-1.5">
                  <label id="tu-uid-label" class="text-xs font-medium text-zinc-300">User ID</label>
                  <input type="text" id="tu-user-id" value="12345678" placeholder="Contoh: 12345678" oninput="resetVerifiedNick()"
                    class="w-full bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-accent-500">
                </div>

                <div id="tu-zone-col" class="sm:col-span-3 space-y-1.5">
                  <label id="tu-zone-label" class="text-xs font-medium text-zinc-300">Zone ID</label>
                  <input type="text" id="tu-zone-id" value="2001" placeholder="(2001)" oninput="resetVerifiedNick()"
                    class="w-full bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-accent-500">
                </div>

                <div class="sm:col-span-3">
                  <button type="button" id="btn-verify-id" onclick="verifyIdOnline()"
                    class="w-full bg-zinc-100 hover:bg-white text-zinc-950 font-bold py-2.5 px-3 rounded-lg text-xs transition-colors flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-magnifying-glass"></i> Cek ID
                  </button>
                </div>
              </div>

              <div id="tu-nick-box" class="hidden mt-3.5 p-3 rounded-lg bg-surface-inner border border-emerald-500/40 flex items-center justify-between text-xs">
                <div class="flex items-center gap-2 text-emerald-400">
                  <i class="fa-solid fa-circle-check text-sm"></i>
                  <span>Nickname: <strong id="tu-nick-label" class="text-white font-mono">-</strong></span>
                </div>
                <span class="text-[10px] text-emerald-400 font-semibold">Valid ✓</span>
              </div>

              <div id="tu-id-guide" class="hidden mt-3 p-3 bg-surface-inner border border-surface-border rounded-lg text-xs text-zinc-400 space-y-1">
                <div class="font-bold text-white">Cara Melihat ID Akun:</div>
                <p id="tu-id-guide-text"></p>
              </div>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5 sm:p-6">
              <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                  <span class="w-6 h-6 rounded-md bg-accent-500 text-zinc-950 font-extrabold text-xs flex items-center justify-center">2</span>
                  <h2 class="text-base font-bold text-white">Pilih Nominal Top Up</h2>
                </div>

                <div class="flex items-center gap-1 bg-surface-inner p-1 rounded-lg border border-surface-border text-xs">
                  <button onclick="filterTopupCards('all')" id="tab-card-all" class="px-3 py-1 rounded bg-accent-500 text-zinc-950 font-bold">Semua</button>
                  <button onclick="filterTopupCards('populer')" id="tab-card-populer" class="px-3 py-1 rounded text-zinc-400 hover:text-white font-medium">Populer</button>
                  <button onclick="filterTopupCards('pass')" id="tab-card-pass" class="px-3 py-1 rounded text-zinc-400 hover:text-white font-medium">Pass</button>
                </div>
              </div>

              <div class="grid grid-cols-2 sm:grid-cols-3 gap-3" id="topup-items-grid"></div>
            </div>
          </div>

          <div class="lg:col-span-4 space-y-6">
            <div class="bg-surface-card border border-surface-border rounded-xl p-5 space-y-3">
              <div class="flex items-center gap-2.5 mb-1">
                <span class="w-6 h-6 rounded-md bg-accent-500 text-zinc-950 font-extrabold text-xs flex items-center justify-center">3</span>
                <h2 class="text-base font-bold text-white">Pilih Pembayaran</h2>
              </div>
              <div class="space-y-2" id="payment-methods-list"></div>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5 space-y-4">
              <div class="flex items-center gap-2.5">
                <span class="w-6 h-6 rounded-md bg-accent-500 text-zinc-950 font-extrabold text-xs flex items-center justify-center">4</span>
                <h2 class="text-base font-bold text-white">Kontak & Beli</h2>
              </div>

              <div class="space-y-1.5">
                <label class="text-xs font-medium text-zinc-300">Nomor WhatsApp</label>
                <div class="relative">
                  <span class="absolute left-3.5 top-2.5 text-zinc-500 text-xs font-mono font-bold">+62</span>
                  <input type="text" id="tu-phone" value="81234567890" placeholder="81234567890"
                    class="w-full bg-surface-inner border border-surface-border rounded-lg pl-12 pr-3.5 py-2.5 text-xs text-white font-mono focus:outline-none focus:border-accent-500">
                </div>
              </div>

              <div class="flex gap-2">
                <input type="text" id="tu-promo" placeholder="Kode Promo: REXAR2K / REXAR10"
                  class="flex-1 bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-xs text-white uppercase font-mono focus:outline-none focus:border-accent-500">
                <button type="button" onclick="applyVoucher()"
                  class="px-3.5 py-2 rounded-lg bg-surface-hover hover:bg-zinc-700 border border-surface-border text-xs font-semibold text-zinc-200">
                  Pakai
                </button>
              </div>

              <div class="bg-surface-inner border border-surface-border rounded-lg p-3.5 space-y-2 text-xs">
                <div class="flex justify-between text-zinc-400">
                  <span>Item</span>
                  <span id="box-item-name" class="font-bold text-white">-</span>
                </div>
                <div class="flex justify-between text-zinc-400">
                  <span>Pembayaran</span>
                  <span id="box-pay-name" class="font-bold text-white">-</span>
                </div>
                <div id="box-discount-row" class="hidden flex justify-between text-emerald-400 font-bold">
                  <span>Diskon Promo</span>
                  <span id="box-discount-val">- Rp 0</span>
                </div>
                <div class="pt-2 border-t border-surface-border flex justify-between items-baseline">
                  <span class="font-bold text-zinc-300">Total Bayar:</span>
                  <span id="box-total-price" class="text-lg font-bold text-accent-400 font-mono">Rp 0</span>
                </div>
              </div>

              <button id="btn-topup-checkout" onclick="openTopupCheckout()"
                class="w-full py-3 rounded-lg font-bold text-zinc-950 bg-accent-500 hover:bg-accent-400 text-sm tracking-wide transition-colors flex items-center justify-center gap-2">
                <i class="fa-solid fa-cart-shopping"></i>
                Beli Sekarang
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- SECTION 2: JASA JOKI RANK -->
    <section id="view-joki" class="hidden space-y-6">
      <div class="rounded-2xl border border-surface-border bg-surface-card overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-5 items-stretch">
          <div class="lg:col-span-2 p-5 sm:p-8 flex flex-col justify-center bg-surface-card">
            <span class="inline-flex items-center gap-1.5 self-start text-[10px] font-bold uppercase tracking-wider bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 px-2.5 py-1 rounded">
              <i class="fa-solid fa-circle text-[6px]"></i> Open Order
            </span>
            <h1 class="text-xl sm:text-3xl font-extrabold text-white leading-tight mt-3">Jasa Joki Rank Mobile Legends</h1>
            <p class="text-xs sm:text-sm text-zinc-400 mt-2">Dikerjakan langsung oleh tim pro player tanpa cheat atau script. Privasi akun aman 100%, pengerjaan cepat sesuai jadwal agar tidak bertabrakan dengan jam bermain Anda.</p>
            <div class="flex flex-wrap gap-2 mt-4 text-[10px] sm:text-[11px] font-semibold">
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface-inner border border-surface-border text-zinc-300"><i class="fa-solid fa-shield-halved text-emerald-400"></i> Privasi &amp; V2L Aman</span>
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface-inner border border-surface-border text-zinc-300"><i class="fa-solid fa-bolt text-accent-400"></i> High Winrate</span>
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface-inner border border-surface-border text-zinc-300"><i class="fa-solid fa-clock text-sky-400"></i> Estimasi 2–24 Jam</span>
            </div>
            <button onclick="startJokiOrder()"
              class="mt-5 self-start px-5 py-2.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs sm:text-sm flex items-center gap-2 transition-colors">
              <i class="fa-solid fa-trophy text-[11px]"></i> Pesan Joki Sekarang
            </button>
          </div>

          <div class="order-first lg:order-none lg:col-span-3 relative bg-surface-card flex items-center overflow-hidden">
            <img src="{{ asset('assets/img/banner-mobile-legend.jpg') }}" alt="Jasa Joki Rank Mobile Legends" class="block w-full h-auto">
            <div class="hidden lg:block absolute inset-y-0 left-0 w-28 xl:w-36 bg-gradient-to-r from-surface-card via-surface-card/70 to-transparent pointer-events-none"></div>
            <div class="lg:hidden absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-surface-card via-surface-card/70 to-transparent pointer-events-none"></div>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 space-y-6">
          <div class="bg-surface-card border border-surface-border rounded-xl p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2.5">
                <span class="w-6 h-6 rounded-md bg-accent-500 text-zinc-950 font-extrabold text-xs flex items-center justify-center">1</span>
                <h2 class="text-base font-bold text-white">Lengkapi Data Login Akun</h2>
              </div>
              <span class="text-[11px] text-emerald-400 font-medium"><i class="fa-solid fa-lock mr-1"></i>Data Terenkripsi</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
              <div class="space-y-1.5">
                <label class="font-medium text-zinc-300">Login Via</label>
                <select id="jk-login-via" class="w-full bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2.5 text-white focus:outline-none focus:border-accent-500 cursor-pointer">
                  <option value="Moonton">Moonton (Rekomendasi)</option>
                  <option value="VK">VK</option>
                  <option value="Facebook">Facebook</option>
                  <option value="TikTok">TikTok</option>
                </select>
              </div>

              <div class="space-y-1.5">
                <label class="font-medium text-zinc-300">User ID & Nickname Game</label>
                <input type="text" id="jk-userid" value="12345678 (REXAR_GamerPro)" placeholder="Contoh: 12345678 (Nickname)"
                  class="w-full bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2.5 text-white focus:outline-none focus:border-accent-500">
              </div>

              <div class="space-y-1.5">
                <label class="font-medium text-zinc-300">Email / No. HP / Username Akun</label>
                <input type="text" id="jk-email" placeholder="emailakun@gmail.com"
                  class="w-full bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2.5 text-white focus:outline-none focus:border-accent-500">
              </div>

              <div class="space-y-1.5">
                <label class="font-medium text-zinc-300">Password Akun</label>
                <div class="relative">
                  <input type="password" id="jk-password" placeholder="Masukkan password"
                    class="w-full bg-surface-inner border border-surface-border rounded-lg pl-3.5 pr-10 py-2.5 text-white focus:outline-none focus:border-accent-500">
                  <button type="button" onclick="toggleJokiPass()" class="absolute right-3 top-2.5 text-zinc-400 hover:text-white">
                    <i id="jk-eye-icon" class="fa-regular fa-eye"></i>
                  </button>
                </div>
              </div>

              <div class="space-y-1.5">
                <label class="font-medium text-zinc-300">Request Hero (Minimal 3 Hero)</label>
                <input type="text" id="jk-heroes" placeholder="Contoh: Fanny, Ling, Hayabusa"
                  class="w-full bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2.5 text-white focus:outline-none focus:border-accent-500">
              </div>

              <div class="space-y-1.5">
                <label class="font-medium text-zinc-300">Catatan untuk Penjoki (Opsional)</label>
                <input type="text" id="jk-notes" placeholder="Contoh: Main malam jam 20.00 WIB"
                  class="w-full bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2.5 text-white focus:outline-none focus:border-accent-500">
              </div>
            </div>

            <div class="p-3 rounded-lg bg-surface-inner border border-surface-border text-[11px] text-zinc-400 space-y-1">
              <div class="font-bold text-accent-400">Penting Sebelum Order Joki:</div>
              <p>• Pastikan Verifikasi 2 Langkah (V2L) sudah dimatikan atau standby WhatsApp saat admin meminta kode verifikasi.</p>
              <p>• Dilarang login ke akun selama proses joki berlangsung tanpa konfirmasi ke admin.</p>
            </div>
          </div>

          <div class="bg-surface-card border border-surface-border rounded-xl p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
              <div class="flex items-center gap-2.5">
                <span class="w-6 h-6 rounded-md bg-accent-500 text-zinc-950 font-extrabold text-xs flex items-center justify-center">2</span>
                <h2 class="text-base font-bold text-white">Pilih Layanan & Paket Joki</h2>
              </div>

              <div class="flex items-center gap-1 bg-surface-inner p-1 rounded-lg border border-surface-border text-xs self-start">
                <button onclick="filterJokiCards('all')" id="tab-joki-all" class="px-3 py-1 rounded bg-accent-500 text-zinc-950 font-bold">Semua</button>
                <button onclick="filterJokiCards('eceran')" id="tab-joki-eceran" class="px-3 py-1 rounded text-zinc-400 hover:text-white font-medium">Per Bintang</button>
                <button onclick="filterJokiCards('paket')" id="tab-joki-paket" class="px-3 py-1 rounded text-zinc-400 hover:text-white font-medium">Paket Rank</button>
              </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3" id="joki-items-grid"></div>

            <div id="joki-qty-container" class="mt-4 p-4 rounded-lg bg-surface-inner border border-surface-border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div>
                <span class="text-xs font-bold text-white block">Jumlah Bintang / Match</span>
                <span class="text-[11px] text-zinc-400">Atur berapa bintang yang ingin dinaikkan</span>
              </div>
              <div class="flex items-center gap-3">
                <button type="button" onclick="changeJokiQty(-1)" class="w-8 h-8 rounded-lg bg-surface-card border border-surface-border hover:border-accent-500 text-white font-bold">-</button>
                <span id="jk-qty-val" class="w-10 text-center font-mono font-bold text-base text-accent-400">5</span>
                <button type="button" onclick="changeJokiQty(1)" class="w-8 h-8 rounded-lg bg-surface-card border border-surface-border hover:border-accent-500 text-white font-bold">+</button>
              </div>
            </div>
          </div>
        </div>

        <div class="lg:col-span-4 space-y-6">
          <div class="bg-surface-card border border-surface-border rounded-xl p-5 space-y-3">
            <div class="flex items-center gap-2.5 mb-1">
              <span class="w-6 h-6 rounded-md bg-accent-500 text-zinc-950 font-extrabold text-xs flex items-center justify-center">3</span>
              <h2 class="text-base font-bold text-white">Pilih Pembayaran</h2>
            </div>
            <div class="space-y-2" id="joki-payment-list"></div>
          </div>

          <div class="bg-surface-card border border-surface-border rounded-xl p-5 space-y-4">
            <div class="flex items-center gap-2.5">
              <span class="w-6 h-6 rounded-md bg-accent-500 text-zinc-950 font-extrabold text-xs flex items-center justify-center">4</span>
              <h2 class="text-base font-bold text-white">Kontak & Pesan Joki</h2>
            </div>

            <div class="space-y-1.5">
              <label class="text-xs font-medium text-zinc-300">Nomor WhatsApp (Wajib untuk Info Progress)</label>
              <div class="relative">
                <span class="absolute left-3.5 top-2.5 text-zinc-500 text-xs font-mono font-bold">+62</span>
                <input type="text" id="jk-phone" value="81234567890" placeholder="81234567890"
                  class="w-full bg-surface-inner border border-surface-border rounded-lg pl-12 pr-3.5 py-2.5 text-xs text-white font-mono focus:outline-none focus:border-accent-500">
              </div>
            </div>

            <div class="bg-surface-inner border border-surface-border rounded-lg p-3.5 space-y-2 text-xs">
              <div class="flex justify-between text-zinc-400">
                <span>Paket Joki</span>
                <span id="jk-box-item" class="font-bold text-white">-</span>
              </div>
              <div class="flex justify-between text-zinc-400">
                <span>Kuantitas</span>
                <span id="jk-box-qty" class="font-mono font-bold text-zinc-200">5 Bintang</span>
              </div>
              <div class="flex justify-between text-zinc-400">
                <span>Pembayaran</span>
                <span id="jk-box-pay" class="font-bold text-white">-</span>
              </div>
              <div class="pt-2 border-t border-surface-border flex justify-between items-baseline">
                <span class="font-bold text-zinc-300">Total Tagihan:</span>
                <span id="jk-box-total" class="text-lg font-bold text-accent-400 font-mono">Rp 0</span>
              </div>
            </div>

            <button id="btn-joki-checkout" onclick="checkoutJokiOrder()"
              class="w-full py-3 rounded-lg font-bold text-zinc-950 bg-accent-500 hover:bg-accent-400 text-sm tracking-wide transition-colors flex items-center justify-center gap-2">
              <i class="fa-solid fa-trophy"></i>
              Pesan Joki Sekarang
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- SECTION 3: JUAL BELI AKUN -->
    <section id="view-jbakun" class="hidden space-y-6">
      <div class="rounded-2xl border border-surface-border bg-surface-card overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-5 items-stretch">
          <div class="lg:col-span-2 p-5 sm:p-8 flex flex-col justify-center bg-surface-card">
            <span class="inline-flex items-center gap-1.5 self-start text-[10px] font-bold uppercase tracking-wider bg-accent-500/15 text-accent-400 border border-accent-500/30 px-2.5 py-1 rounded">
              <i class="fa-solid fa-shield-halved text-[9px]"></i> Rekber Resmi • Garansi 30 Hari
            </span>
            <h1 class="text-xl sm:text-3xl font-extrabold text-white leading-tight mt-3">Marketplace Jual Beli Akun Game</h1>
            <p class="text-xs sm:text-sm text-zinc-400 mt-2">Stok akun Mobile Legends, Free Fire, dan PUBG Mobile yang telah dicek keamanannya (Monsep / All Unbind) serta dilindungi garansi resmi toko.</p>
            <div class="flex flex-wrap gap-2 mt-4 text-[10px] sm:text-[11px] font-semibold">
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface-inner border border-surface-border text-zinc-300"><i class="fa-solid fa-circle-check text-emerald-400"></i> Akun Terverifikasi</span>
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface-inner border border-surface-border text-zinc-300"><i class="fa-solid fa-shield-halved text-accent-400"></i> Anti-Hackback</span>
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface-inner border border-surface-border text-zinc-300"><i class="fa-solid fa-handshake text-sky-400"></i> Rekber Aman</span>
            </div>
            <div class="flex flex-wrap gap-2 mt-5">
              <button onclick="scrollToAccounts()" class="px-5 py-2.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs sm:text-sm flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-store text-[11px]"></i> Lihat Stok Akun
              </button>
              <button onclick="openModalTitip()" class="px-4 py-2.5 rounded-lg bg-surface-inner hover:bg-surface-hover border border-surface-border text-zinc-200 font-bold text-xs sm:text-sm flex items-center gap-2 transition-colors">
                <i class="fa-solid fa-plus text-[11px]"></i> Titip Jual Akun
              </button>
            </div>
          </div>

          <div class="order-first lg:order-none lg:col-span-3 relative bg-surface-card overflow-hidden">
            <div class="grid grid-cols-3 gap-1 h-56 sm:h-72 lg:h-full lg:min-h-[340px] bg-surface-card">
              <img src="{{ asset('assets/img/mobile-legend.jpg') }}" alt="Akun Mobile Legends" class="w-full h-full object-cover object-top">
              <img src="{{ asset('assets/img/free-fire.jpg') }}" alt="Akun Free Fire" class="w-full h-full object-cover object-top">
              <img src="{{ asset('assets/img/pubg.jpg') }}" alt="Akun PUBG Mobile" class="w-full h-full object-cover object-top">
            </div>
            <div class="hidden lg:block absolute inset-y-0 left-0 w-28 xl:w-36 bg-gradient-to-r from-surface-card via-surface-card/70 to-transparent pointer-events-none"></div>
            <div class="lg:hidden absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-surface-card via-surface-card/70 to-transparent pointer-events-none"></div>
          </div>
        </div>
      </div>

      <div class="bg-surface-card border border-surface-border rounded-xl p-4 space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-bold uppercase tracking-wider text-zinc-400 flex items-center gap-2">
            <i class="fa-solid fa-filter text-accent-500"></i> Filter Pencarian Akun
          </span>
          <button onclick="resetAccountFilters()" class="text-xs text-accent-400 hover:underline">Reset Filter</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3">
          <div class="relative">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-zinc-500 text-xs"></i>
            <input type="text" id="af-search" oninput="renderAccounts()" placeholder="Cari skin, hero, kode..."
              class="w-full bg-surface-inner border border-surface-border rounded-lg pl-9 pr-3 py-2 text-xs text-white focus:outline-none focus:border-accent-500">
          </div>

          <select id="af-game" onchange="renderAccounts()" class="bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-accent-500 cursor-pointer">
            <option value="all" selected>Semua Game</option>
            <option value="MLBB">Mobile Legends (MLBB)</option>
            <option value="FF">Free Fire (FF)</option>
            <option value="PUBG">PUBG Mobile</option>
          </select>

          <select id="af-rank" onchange="renderAccounts()" class="bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-accent-500 cursor-pointer">
            <option value="all">Semua Rank</option>
            <option value="Immortal">Mythical Immortal</option>
            <option value="Glory">Mythical Glory</option>
            <option value="Mythic">Mythic</option>
            <option value="Master">Master (FF)</option>
          </select>

          <select id="af-bind" onchange="renderAccounts()" class="bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-accent-500 cursor-pointer">
            <option value="all">Semua Status Bind</option>
            <option value="Monsep">Monsep (Moonton Sepaket)</option>
            <option value="All Unbind">All Unbind 3rd Party</option>
          </select>

          <select id="af-status" onchange="renderAccounts()" class="bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-accent-500 cursor-pointer">
            <option value="all">Semua Status</option>
            <option value="READY" selected>Hanya Ready Stok</option>
            <option value="RESERVED">Sedang Dipesan</option>
            <option value="SOLD">Sudah Terjual</option>
          </select>
        </div>
      </div>

      <div id="accounts-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
    </section>

    <!-- SECTION 4: INVOICE & CEK TRANSAKSI -->
    <section id="view-invoice" class="hidden space-y-6">
      <!-- Pencarian Kode Transaksi -->
      <div class="max-w-2xl mx-auto bg-surface-card border border-surface-border rounded-xl p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-sm font-bold text-white flex items-center gap-2">
              <i class="fa-solid fa-magnifying-glass text-accent-500"></i> Lacak Status Transaksi
            </h2>
            <p class="text-[11px] text-zinc-400">Masukkan kode invoice (mis. <span class="font-mono text-zinc-300">TRX-20261128-0042</span>) untuk melihat status terbaru.</p>
          </div>
        </div>
        <form onsubmit="handleSearchInvoice(event)" class="flex gap-2">
          <input type="text" id="inv-search-input" placeholder="Masukkan Kode Invoice (contoh: TRX-20261128-0042)"
            class="flex-1 bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2 text-xs text-white font-mono uppercase focus:outline-none focus:border-accent-500">
          <button type="submit" class="px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs whitespace-nowrap">
            Cari Invoice
          </button>
        </form>
      </div>

      <div class="max-w-2xl mx-auto bg-surface-card border border-surface-border rounded-xl p-6 sm:p-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-surface-border pb-5">
          <div>
            <div class="flex items-center gap-2">
              <h2 class="text-lg font-bold text-white">Invoice Pembayaran</h2>
              <span id="inv-badge" class="bg-accent-500/20 text-accent-400 border border-accent-500/30 text-[10px] font-bold px-2 py-0.5 rounded uppercase">
                Menunggu Pembayaran
              </span>
            </div>
            <div class="text-xs text-zinc-400 mt-0.5">Kode Pesanan: <span id="inv-code" class="text-accent-400 font-mono font-bold">-</span></div>
          </div>

          <div id="inv-timer-box" class="bg-surface-inner px-3.5 py-2 rounded-lg border border-surface-border text-right">
            <span class="text-[10px] text-zinc-500 block uppercase font-bold">Batas Waktu</span>
            <span id="inv-timer" class="text-base font-mono font-bold text-rose-400">15:00</span>
          </div>
        </div>

        <div class="py-5 space-y-3 text-xs border-b border-surface-border">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <span class="text-zinc-500 block">Layanan:</span>
              <span id="inv-lbl-game" class="font-bold text-white">-</span>
            </div>
            <div>
              <span class="text-zinc-500 block">Item:</span>
              <span id="inv-lbl-item" class="font-bold text-white">-</span>
            </div>
            <div>
              <span class="text-zinc-500 block">Tujuan:</span>
              <span id="inv-lbl-target" class="font-mono text-zinc-200 font-semibold break-words">-</span>
            </div>
            <div>
              <span class="text-zinc-500 block">Pembayaran:</span>
              <span id="inv-lbl-pay" class="font-bold text-white">-</span>
              <span id="inv-lbl-pay-acc" class="block text-[10px] font-mono text-zinc-400 mt-0.5"></span>
            </div>
          </div>

          <div class="bg-surface-inner p-4 rounded-lg border border-surface-border flex items-center justify-between mt-3">
            <div>
              <span class="text-zinc-400 block text-xs">Total Tagihan:</span>
              <span id="inv-amount-hint" class="text-[10px] text-zinc-500">Transfer tepat sesuai nominal</span>
            </div>
            <span id="inv-lbl-amount" class="text-2xl font-bold font-mono text-accent-400">Rp 0</span>
          </div>
        </div>

        <div id="inv-midtrans-actions" class="hidden pt-5 border-t border-surface-border">
          <div class="flex flex-col sm:flex-row gap-2">
            <button id="btn-midtrans-pay" onclick="openMidtransPayment()"
              class="flex-1 px-4 py-2.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs flex items-center justify-center gap-2 transition-colors">
              <i class="fa-solid fa-credit-card"></i> Bayar Sekarang
            </button>
            <button id="btn-midtrans-sync" onclick="syncMidtransStatus()"
              class="px-4 py-2.5 rounded-lg bg-surface-inner border border-surface-border hover:border-accent-500 text-zinc-200 font-bold text-xs flex items-center justify-center gap-2 transition-colors">
              <i class="fa-solid fa-rotate"></i> Cek Status Pembayaran
            </button>
          </div>
        </div>

        <div id="inv-qris-section" class="py-5 text-center space-y-3">
          <span class="text-xs font-bold uppercase tracking-wider text-zinc-300 block">Scan Kode QRIS</span>
          <div class="inline-block p-4 bg-white rounded-xl">
            <div class="w-44 h-44 bg-zinc-100 rounded-lg flex flex-col items-center justify-center relative overflow-hidden border border-zinc-300">
              <div class="absolute inset-2 grid grid-cols-6 grid-rows-6 gap-1 opacity-90">
                <div class="bg-zinc-900 col-span-2 row-span-2 rounded-sm"></div>
                <div class="bg-zinc-900 col-span-1 row-span-1"></div>
                <div class="bg-zinc-900 col-span-1 row-span-1"></div>
                <div class="bg-zinc-900 col-span-2 row-span-2 rounded-sm"></div>
                <div class="bg-zinc-900 col-span-1 row-span-1"></div>
                <div class="bg-zinc-900 col-span-2 row-span-2"></div>
                <div class="bg-zinc-900 col-span-1 row-span-1"></div>
                <div class="bg-zinc-900 col-span-2 row-span-2 rounded-sm"></div>
              </div>
              <div class="z-10 bg-white px-2.5 py-1 rounded text-[11px] font-bold text-zinc-900 border border-zinc-300">QRIS REXAR</div>
            </div>
          </div>
          <p class="text-[11px] text-zinc-400 max-w-sm mx-auto">Mendukung DANA, GoPay, OVO, ShopeePay, dan seluruh aplikasi Mobile Banking.</p>
        </div>

        <div id="inv-proof-section" class="pt-5 border-t border-surface-border space-y-3">
          <label class="text-xs font-bold text-zinc-300 block">Masukkan Nomor Referensi / ID Transaksi Bukti Transfer:</label>
          <div class="flex gap-2">
            <input type="text" id="inv-input-proof" placeholder="Contoh: DANA-9928172918"
              class="flex-1 bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2.5 text-xs text-white font-mono focus:outline-none focus:border-accent-500">
            <button id="btn-submit-proof" onclick="submitProofOnline()"
              class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs whitespace-nowrap">
              Kirim Bukti
            </button>
          </div>
        </div>
      </div>
    </section>

  </main>

  <!-- FOOTER -->
  <footer class="bg-surface-card border-t border-surface-border mt-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
        <div class="space-y-3">
          <div>
            <span class="text-lg font-extrabold tracking-tight text-white">REXAR<span class="text-accent-500">STORE</span></span>
            <span class="block text-[10px] uppercase tracking-widest text-zinc-500 font-semibold">Digital Gaming Store</span>
          </div>
          <p class="text-xs text-zinc-400 leading-relaxed">Layanan top up diamond game online, jasa joki rank terpercaya, dan marketplace jual beli akun bergaransi resmi Anti-Hackback 30 hari.</p>
          <p class="text-xs text-zinc-500"><i class="fa-solid fa-location-dot text-accent-500 mr-1.5"></i><span id="store-address">{{ $initialData['settings']['address'] }}</span></p>
          <div class="flex items-center gap-2 pt-1">
            <a id="store-ig" href="{{ $initialData['settings']['instagram'] }}" target="_blank" rel="noopener noreferrer"
              class="w-8 h-8 rounded-lg bg-surface-inner border border-surface-border hover:border-accent-500 text-zinc-400 hover:text-white flex items-center justify-center text-xs transition-colors" aria-label="Instagram">
              <i class="fa-brands fa-instagram"></i>
            </a>
            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $initialData['settings']['whatsapp'] ?? '6281234567890') }}" target="_blank" rel="noopener noreferrer"
              class="w-8 h-8 rounded-lg bg-surface-inner border border-surface-border hover:border-emerald-500 text-zinc-400 hover:text-emerald-400 flex items-center justify-center text-xs transition-colors" aria-label="WhatsApp">
              <i class="fa-brands fa-whatsapp"></i>
            </a>
            <a id="store-tiktok" href="{{ $initialData['settings']['tiktok'] }}" target="_blank" rel="noopener noreferrer"
              class="w-8 h-8 rounded-lg bg-surface-inner border border-surface-border hover:border-accent-500 text-zinc-400 hover:text-white flex items-center justify-center text-xs transition-colors" aria-label="TikTok">
              <i class="fa-brands fa-tiktok"></i>
            </a>
          </div>
        </div>

        <div class="space-y-3">
          <h4 class="text-xs font-bold uppercase tracking-wider text-white">Peta Situs</h4>
          <ul class="space-y-2 text-xs text-zinc-400">
            <li><button onclick="navigateTo('topup')" class="hover:text-accent-400 transition-colors">Top Up Game</button></li>
            <li><button onclick="navigateTo('joki')" class="hover:text-accent-400 transition-colors">Jasa Joki Rank</button></li>
            <li><button onclick="navigateTo('jbakun')" class="hover:text-accent-400 transition-colors">Jual Beli Akun</button></li>
            <li><button onclick="navigateTo('invoice')" class="hover:text-accent-400 transition-colors">Cek Transaksi</button></li>
            <li><a href="{{ route('login') }}" class="hover:text-accent-400 transition-colors">Masuk / Daftar Akun</a></li>
          </ul>
        </div>

        <div class="space-y-3">
          <h4 class="text-xs font-bold uppercase tracking-wider text-white">Layanan Populer</h4>
          <ul class="space-y-2 text-xs text-zinc-400">
            <li><button onclick="navigateTo('topup'); selectGameFromCatalog('mlbb')" class="hover:text-accent-400 transition-colors">Top Up Mobile Legends</button></li>
            <li><button onclick="navigateTo('topup'); selectGameFromCatalog('ff')" class="hover:text-accent-400 transition-colors">Top Up Free Fire</button></li>
            <li><button onclick="navigateTo('topup'); selectGameFromCatalog('valorant')" class="hover:text-accent-400 transition-colors">Top Up Valorant</button></li>
            <li><button onclick="navigateTo('joki')" class="hover:text-accent-400 transition-colors">Joki Rank MLBB</button></li>
            <li><button onclick="navigateTo('jbakun')" class="hover:text-accent-400 transition-colors">Stok Akun Bergaransi</button></li>
          </ul>
        </div>

        <div class="space-y-3">
          <h4 class="text-xs font-bold uppercase tracking-wider text-white">Metode Pembayaran</h4>
          <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold text-zinc-300">
            <span class="px-2.5 py-1 rounded bg-surface-inner border border-surface-border">QRIS</span>
            <span class="px-2.5 py-1 rounded bg-surface-inner border border-surface-border">DANA</span>
            <span class="px-2.5 py-1 rounded bg-surface-inner border border-surface-border">GoPay</span>
            <span class="px-2.5 py-1 rounded bg-surface-inner border border-surface-border">ShopeePay</span>
            <span class="px-2.5 py-1 rounded bg-surface-inner border border-surface-border">BCA</span>
            <span class="px-2.5 py-1 rounded bg-surface-inner border border-surface-border">Mandiri</span>
          </div>
          <div class="pt-2">
            <h4 class="text-xs font-bold uppercase tracking-wider text-white mb-1.5">Layanan Pelanggan</h4>
            <p class="text-[11px] text-zinc-400">Buka Setiap Hari: <span id="store-hours">{{ $initialData['settings']['hours'] }}</span></p>
            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $initialData['settings']['whatsapp'] ?? '6281234567890') }}" target="_blank" rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-400 hover:underline mt-1">
              <i class="fa-brands fa-whatsapp"></i> <span id="store-wa-text">+62 812-3456-7890</span>
            </a>
          </div>
        </div>
      </div>

      <div class="mt-8 pt-6 border-t border-surface-border flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px] text-zinc-500">
        <div>&copy; 2026 REXAR STORE. Seluruh hak cipta dilindungi.</div>
        <div class="flex items-center gap-4">
          <a href="#" onclick="showToast('Semua transaksi dilindungi garansi resmi toko.', 'info'); return false;" class="hover:text-zinc-300 transition-colors">Syarat &amp; Ketentuan</a>
          <a href="#" onclick="showToast('Data pelanggan dan login dienkripsi aman.', 'info'); return false;" class="hover:text-zinc-300 transition-colors">Kebijakan Privasi</a>
          <a href="#" onclick="showToast('Garansi Anti-Hackback berlaku 30 hari penuh.', 'info'); return false;" class="hover:text-zinc-300 transition-colors">Garansi Anti-HB</a>
        </div>
      </div>
    </div>
  </footer>

  <!-- MODAL: DETAIL AKUN & REKBER -->
  <div id="modal-account" class="fixed inset-0 z-50 bg-black/80 hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-surface-card border border-surface-border rounded-xl max-w-3xl w-full p-6 space-y-5 relative my-8">
      <button onclick="closeModalAccount()" class="absolute right-4 top-4 w-8 h-8 rounded-lg bg-surface-inner text-zinc-400 hover:text-white flex items-center justify-center border border-surface-border">
        <i class="fa-solid fa-xmark"></i>
      </button>

      <div class="space-y-1">
        <div class="flex items-center gap-2">
          <span id="m-acc-code" class="bg-surface-inner text-accent-400 border border-surface-border text-xs font-mono font-bold px-2 py-0.5 rounded">#RX-2082</span>
          <span id="m-acc-status" class="bg-emerald-500/20 text-emerald-400 text-xs font-bold px-2 py-0.5 rounded">READY</span>
          <span class="bg-surface-inner text-zinc-300 border border-surface-border text-xs font-medium px-2 py-0.5 rounded">Garansi Anti-HB 30 Hari</span>
        </div>
        <h3 id="m-acc-title" class="text-lg font-bold text-white leading-snug"></h3>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="space-y-2.5">
          <div class="h-52 bg-surface-inner rounded-lg border border-surface-border overflow-hidden relative flex flex-col items-center justify-center p-4 text-center">
            <a id="m-gallery-link" href="#" target="_blank" rel="noopener" class="absolute inset-0 hidden">
              <img id="m-gallery-img" src="" alt="Screenshot akun" class="w-full h-full object-contain bg-black/40">
            </a>
            <div id="m-gallery-empty" class="flex flex-col items-center justify-center">
              <div class="w-14 h-14 rounded-lg bg-surface-card border border-surface-border flex items-center justify-center text-accent-500 text-2xl mb-2">
                <i class="fa-solid fa-gamepad"></i>
              </div>
              <span id="m-gallery-label" class="text-xs font-bold text-white">Screenshot Profil</span>
              <span id="m-gallery-sub" class="text-[10px] text-zinc-400">Belum ada screenshot dari admin</span>
            </div>
            <div id="m-gallery-caption" class="hidden absolute inset-x-0 bottom-0 px-3 py-2 bg-gradient-to-t from-black/85 via-black/50 to-transparent text-left pointer-events-none">
              <span id="m-gallery-caption-label" class="text-[10px] font-bold text-white block">Screenshot Akun</span>
              <span class="text-[9px] text-zinc-300">Klik gambar untuk membuka ukuran penuh</span>
            </div>
          </div>

          <div class="grid grid-cols-4 gap-2 text-[10px] hidden" id="m-gallery-tabs"></div>

          <div class="bg-surface-inner border border-surface-border p-3 rounded-lg text-xs space-y-1">
            <span class="font-bold text-emerald-400 block">Jaminan Keamanan Rekber:</span>
            <p class="text-[11px] text-zinc-400">• Garansi Anti-Hackback (Anti-HB) 30 hari penuh.</p>
            <p class="text-[11px] text-zinc-400">• Dana ditahan rekber toko sampai pembeli konfirmasi akun aman.</p>
          </div>
        </div>

        <div class="space-y-3.5">
          <div class="bg-surface-inner p-3.5 rounded-lg border border-surface-border flex items-baseline justify-between">
            <span class="text-xs text-zinc-400">Harga Akun:</span>
            <span id="m-acc-price" class="text-2xl font-bold font-mono text-accent-400">Rp 0</span>
          </div>

          <div class="bg-surface-inner p-3 rounded-lg border border-surface-border space-y-1.5 text-xs">
            <div class="flex justify-between py-1 border-b border-surface-border">
              <span class="text-zinc-400">Total Hero / Skin:</span>
              <span id="m-acc-stats" class="font-bold text-white">-</span>
            </div>
            <div class="flex justify-between py-1 border-b border-surface-border">
              <span class="text-zinc-400">Tier / Winrate:</span>
              <span id="m-acc-tier" class="font-bold text-zinc-200">-</span>
            </div>
            <div class="flex justify-between py-1">
              <span class="text-zinc-400">Status Bind:</span>
              <span id="m-acc-bind" class="font-bold text-emerald-400 text-right max-w-[200px] truncate">-</span>
            </div>
          </div>

          <div class="space-y-1.5">
            <label class="text-xs font-medium text-zinc-300">Metode Pembayaran</label>
            <div class="space-y-2 max-h-36 overflow-y-auto pr-1" id="m-acc-payment-list"></div>
          </div>

          <div class="space-y-2">
            <input type="text" id="m-buyer-name" value="{{ $initialData['currentUser']['name'] ?? 'Desta Erlangga' }}" placeholder="Nama Pembeli"
              class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-accent-500">
            <input type="text" id="m-buyer-phone" value="{{ $initialData['currentUser']['phone'] ?? '081234567890' }}" placeholder="Nomor WhatsApp"
              class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-accent-500">
            <input type="email" id="m-buyer-email" value="{{ $initialData['currentUser']['email'] ?? 'desta.erlangga@gmail.com' }}" placeholder="Email Baru (Pengalihan Akun)"
              class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-xs text-white focus:outline-none focus:border-accent-500">
          </div>

          <div class="space-y-2 pt-1">
            <button id="btn-acc-checkout" onclick="checkoutAccountRekber()"
              class="w-full py-3 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs tracking-wide transition-colors">
              Checkout & Amankan Akun
            </button>
            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $initialData['settings']['whatsapp'] ?? '6281234567890') }}" target="_blank"
              class="w-full py-2 rounded-lg bg-surface-inner border border-surface-border hover:bg-surface-hover text-emerald-400 text-xs font-semibold flex items-center justify-center gap-1.5">
              <i class="fa-brands fa-whatsapp"></i> Chat Admin Rekber via WA
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL: TITIP JUAL AKUN -->
  <div id="modal-titip" class="fixed inset-0 z-50 bg-black/80 hidden flex items-center justify-center p-4">
    <div class="bg-surface-card border border-surface-border rounded-xl max-w-md w-full p-6 space-y-4 relative">
      <div class="flex items-center justify-between border-b border-surface-border pb-3">
        <h3 class="text-sm font-bold text-white flex items-center gap-2">
          <i class="fa-solid fa-tags text-accent-500"></i> Titip Jual Akun ke REXAR STORE
        </h3>
        <button onclick="closeModalTitip()" class="text-zinc-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
      </div>

      <div class="space-y-3 text-xs">
        <div>
          <label class="text-zinc-400 block mb-1">Game</label>
          <select id="tj-inp-game" class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-white">
            <option value="Mobile Legends">Mobile Legends: Bang Bang</option>
            <option value="Free Fire">Free Fire</option>
            <option value="PUBG Mobile">PUBG Mobile</option>
          </select>
        </div>
        <div>
          <label class="text-zinc-400 block mb-1">Judul / Sorotan Akun</label>
          <input type="text" id="tj-inp-title" placeholder="Contoh: Sultan 3 Collector + KOF Chou"
            class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-white">
        </div>
        <div>
          <label class="text-zinc-400 block mb-1">Harga Jual yang Diinginkan (Rp)</label>
          <input type="number" id="tj-inp-price" placeholder="1250000"
            class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-white font-mono">
        </div>
        <div>
          <label class="text-zinc-400 block mb-1">Nomor WhatsApp</label>
          <input type="text" id="tj-inp-phone" placeholder="08xxxxxxxxxx"
            class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-white font-mono">
        </div>
      </div>

      <button onclick="submitTitipOnline()" class="w-full py-2.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs mt-2">
        Kirim Data Akun
      </button>
    </div>
  </div>

  <!-- MODAL: RIWAYAT TRANSAKSI SAYA -->
  <div id="modal-my-orders" class="fixed inset-0 z-50 bg-black/80 hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-surface-card border border-surface-border rounded-xl max-w-2xl w-full p-6 space-y-4 relative my-8">
      <div class="flex items-center justify-between border-b border-surface-border pb-3">
        <h3 class="text-sm font-bold text-white flex items-center gap-2">
          <i class="fa-solid fa-clock-rotate-left text-accent-500"></i> Riwayat Transaksi Saya
        </h3>
        <button onclick="closeMyOrdersModal()" class="text-zinc-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <div id="my-orders-list" class="space-y-2.5 max-h-[60vh] overflow-y-auto text-xs"></div>
    </div>
  </div>

  <!-- MODAL: PENGATURAN AKUN / PROFIL MEMBER -->
  <div id="modal-profile" class="fixed inset-0 z-50 bg-black/80 hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-surface-card border border-surface-border rounded-xl max-w-lg w-full p-6 space-y-5 relative my-8 text-xs">
      <div class="flex items-center justify-between border-b border-surface-border pb-3">
        <h3 class="text-sm font-bold text-white flex items-center gap-2">
          <i class="fa-solid fa-user-gear text-accent-500"></i> Pengaturan Akun
        </h3>
        <button onclick="closeProfileModal()" class="text-zinc-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
      </div>

      <form onsubmit="submitProfileUpdate(event)" class="space-y-3">
        <h4 class="text-[11px] font-bold uppercase tracking-wider text-accent-400">Data Profil</h4>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label class="text-zinc-300 font-medium block">Nama Lengkap</label>
            <input type="text" id="prof-name" class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500">
          </div>
          <div class="space-y-1">
            <label class="text-zinc-300 font-medium block">Username</label>
            <input type="text" id="prof-username" class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-white font-mono focus:outline-none focus:border-accent-500">
          </div>
          <div class="space-y-1">
            <label class="text-zinc-300 font-medium block">Email (opsional)</label>
            <input type="email" id="prof-email" placeholder="nama@email.com" class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500">
          </div>
          <div class="space-y-1">
            <label class="text-zinc-300 font-medium block">Nomor WhatsApp</label>
            <input type="text" id="prof-phone" placeholder="08xxxxxxxxxx" class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-white font-mono focus:outline-none focus:border-accent-500">
          </div>
        </div>
        <button type="submit" id="btn-prof-save" class="px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-[11px] transition-colors">
          Simpan Perubahan Profil
        </button>
      </form>

      <form onsubmit="submitPasswordUpdate(event)" class="space-y-3 pt-4 border-t border-surface-border">
        <h4 class="text-[11px] font-bold uppercase tracking-wider text-accent-400">Ganti Password</h4>
        <p id="prof-current-note" class="hidden text-[10px] text-zinc-400">Akun Google: kosongkan password saat ini jika belum pernah membuat password.</p>
        <div class="space-y-1">
          <label class="text-zinc-300 font-medium block">Password Saat Ini</label>
          <input type="password" id="prof-current" placeholder="Password lama" class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label class="text-zinc-300 font-medium block">Password Baru</label>
            <input type="password" id="prof-new" placeholder="Minimal 6 karakter" class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500">
          </div>
          <div class="space-y-1">
            <label class="text-zinc-300 font-medium block">Ulangi Password Baru</label>
            <input type="password" id="prof-confirm" placeholder="Ketik ulang" class="w-full bg-surface-inner border border-surface-border rounded-lg px-3 py-2 text-white focus:outline-none focus:border-accent-500">
          </div>
        </div>
        <button type="submit" id="btn-prof-password" class="px-4 py-2 rounded-lg bg-surface-inner hover:bg-surface-hover border border-surface-border text-white font-bold text-[11px] transition-colors">
          Simpan Password Baru
        </button>
      </form>
    </div>
  </div>

  <!-- TOAST CONTAINER -->
  <div id="toast-shelf" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

  <script>
    const BOOTSTRAP = @json($initialData);
    const INITIAL_INVOICE_CODE = @json($initialInvoiceCode ?? null);
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const STORE = {
      activeTab: 'topup',
      catalogFilter: 'all',
      activeGame: null,
      gamesCatalog: BOOTSTRAP.gamesCatalog || [],
      jokiItems: BOOTSTRAP.jokiItems || [],
      paymentChannels: BOOTSTRAP.paymentChannels || [],
      accounts: BOOTSTRAP.accounts || [],
      settings: BOOTSTRAP.settings || {},
      currentUser: BOOTSTRAP.currentUser || null,
      currentInvoice: BOOTSTRAP.defaultInvoice || null,
      selectedAccDetail: null,
      selectedAccPaymentId: null,
      selectedTopup: {
        itemId: null,
        item: '',
        price: 0,
        paymentId: null,
        payment: '',
        discount: 0,
        voucherCode: '',
        fee: 0,
        verifiedNick: 'REXAR_GamerPro'
      },
      selectedJoki: {
        itemId: null,
        item: '',
        price: 0,
        type: 'eceran',
        qty: 5,
        paymentId: null,
        payment: '',
        fee: 0
      },
      topupItems: [],
      invoiceSeconds: 900
    };

    function esc(v) {
      return String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    async function apiFetch(url, options = {}) {
      const headers = {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': CSRF_TOKEN,
        ...(options.body ? { 'Content-Type': 'application/json' } : {}),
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

    function initDefaults() {
      const firstGame = STORE.gamesCatalog[0];
      if (firstGame) {
        STORE.activeGame = firstGame;
        STORE.topupItems = firstGame.items || [];
        const defItem = STORE.topupItems[2] || STORE.topupItems[0];
        if (defItem) {
          STORE.selectedTopup.itemId = defItem.id;
          STORE.selectedTopup.item = defItem.name;
          STORE.selectedTopup.price = defItem.price;
        }
      }
      const firstPay = STORE.paymentChannels[0];
      if (firstPay) {
        STORE.selectedTopup.paymentId = firstPay.id;
        STORE.selectedTopup.payment = firstPay.name;
        STORE.selectedTopup.fee = firstPay.fee;
        STORE.selectedJoki.paymentId = firstPay.id;
        STORE.selectedJoki.payment = firstPay.name;
        STORE.selectedJoki.fee = firstPay.fee;
      }
      const defJoki = STORE.jokiItems[1] || STORE.jokiItems[0];
      if (defJoki) {
        STORE.selectedJoki.itemId = defJoki.id;
        STORE.selectedJoki.item = defJoki.name;
        STORE.selectedJoki.price = defJoki.price;
        STORE.selectedJoki.type = defJoki.type;
      }
    }

    function goToAdmin() {
      if (!STORE.currentUser || (STORE.currentUser.role !== 'ADMIN' && STORE.currentUser.role !== 'OWNER')) {
        window.location.href = @json(route('login', ['redirect' => 'admin']));
        return;
      }
      window.location.href = @json(route('admin.index'));
    }

    function navigateTo(viewId) {
      const validViews = ['topup', 'joki', 'jbakun', 'invoice'];
      if (!validViews.includes(viewId)) viewId = 'topup';
      STORE.activeTab = viewId;
      validViews.forEach(v => {
        const el = document.getElementById(`view-${v}`);
        const btn = document.getElementById(`nav-btn-${v}`);
        const mob = document.getElementById(`mob-${v}`);
        if (v === viewId) {
          el.classList.remove('hidden');
          if (btn) btn.className = 'px-4 py-2 rounded-lg transition-colors flex items-center bg-surface-inner text-accent-400 border border-surface-border';
          if (mob) mob.className = 'text-accent-500 font-semibold';
        } else {
          el.classList.add('hidden');
          if (btn) btn.className = 'px-4 py-2 rounded-lg text-zinc-400 hover:text-white hover:bg-surface-inner transition-colors flex items-center';
          if (mob) mob.className = 'text-zinc-400 hover:text-white';
        }
      });

      if (viewId === 'topup') showTopupCatalog();
      if (viewId === 'joki') { renderJokiGrid(); renderJokiPayments(); updateJokiBox(); }
      if (viewId === 'jbakun') renderAccounts();
      if (viewId === 'invoice' && STORE.currentInvoice) renderInvoiceView(STORE.currentInvoice);
      if (window.location.hash !== '#' + viewId) {
        history.replaceState(null, '', window.location.pathname + window.location.search + '#' + viewId);
      }
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function startJokiOrder() {
      const el = document.getElementById('jk-email');
      if (!el) return;
      el.scrollIntoView({ behavior: 'smooth', block: 'center' });
      setTimeout(() => el.focus({ preventScroll: true }), 450);
    }

    function scrollToAccounts() {
      const el = document.getElementById('accounts-grid');
      if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function renderGameCatalog() {
      const grid = document.getElementById('game-catalog-grid');
      if (!grid) return;
      const query = (document.getElementById('catalog-search').value || '').toLowerCase();
      const cat = STORE.catalogFilter;

      const list = STORE.gamesCatalog.filter(g => {
        if (cat !== 'all' && g.category !== cat) return false;
        if (query && !g.name.toLowerCase().includes(query) && !g.publisher.toLowerCase().includes(query) && !g.code.toLowerCase().includes(query)) return false;
        return true;
      });

      if (list.length === 0) {
        grid.innerHTML = '<div class="col-span-full py-10 text-center text-zinc-500 text-xs">Game tidak ditemukan.</div>';
        return;
      }

      grid.innerHTML = list.map(g => `
        <div onclick="selectGameFromCatalog('${esc(g.id)}')" class="group relative rounded-xl border border-surface-border hover:border-accent-500/70 cursor-pointer overflow-hidden bg-surface-card transition-colors">
          <div class="relative aspect-[4/5]">
            ${g.image
              ? `<img src="${esc(g.image)}" alt="${esc(g.name)}" loading="lazy" class="absolute inset-0 w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500">`
              : `<div class="absolute inset-0 bg-gradient-to-br from-surface-inner via-surface-card to-zinc-900 flex flex-col items-center justify-center">
                   <i class="fa-solid ${esc(g.icon)} text-3xl text-accent-500 mb-2"></i>
                   <span class="text-xs font-extrabold tracking-widest text-zinc-300">${esc(g.code)}</span>
                 </div>`}
            <div class="absolute inset-0 bg-gradient-to-t from-zinc-950 via-zinc-950/50 to-transparent"></div>
            ${g.image ? `<span class="absolute top-2.5 left-2.5 text-[9px] font-extrabold tracking-widest text-white/90 bg-black/45 backdrop-blur px-2 py-0.5 rounded border border-white/10">${esc(g.code)}</span>` : ''}
            ${g.badge ? `<span class="absolute top-2.5 right-2.5 z-10 bg-accent-500 text-zinc-950 text-[9px] font-bold px-2 py-0.5 rounded uppercase">${esc(g.badge)}</span>` : ''}
            <div class="absolute inset-x-0 bottom-0 p-3.5">
              <div class="text-sm font-bold text-white group-hover:text-accent-400 transition-colors leading-snug">${esc(g.name)}</div>
              <div class="text-[11px] text-zinc-300/80 mt-0.5">${esc(g.publisher)}</div>
              <div class="pt-2.5 mt-2.5 border-t border-white/10 flex items-center justify-between text-[11px]">
                <span class="text-emerald-400 font-medium"><i class="fa-solid fa-bolt mr-1"></i>Instan</span>
                <span class="text-accent-400 font-semibold group-hover:translate-x-0.5 transition-transform">Top Up →</span>
              </div>
            </div>
          </div>
        </div>
      `).join('');
    }

    function filterGameCatalog(cat) {
      STORE.catalogFilter = cat;
      ['all', 'moba', 'fps', 'rpg'].forEach(c => {
        const btn = document.getElementById(`cat-btn-${c}`);
        if (btn) {
          btn.className = c === cat
            ? 'px-4 py-2 rounded-lg bg-accent-500 text-zinc-950 font-bold whitespace-nowrap'
            : 'px-4 py-2 rounded-lg bg-surface-card border border-surface-border text-zinc-400 hover:text-white font-medium whitespace-nowrap';
        }
      });
      renderGameCatalog();
    }

    function showTopupCatalog() {
      document.getElementById('topup-catalog-view').classList.remove('hidden');
      document.getElementById('topup-detail-view').classList.add('hidden');
      renderGameCatalog();
    }

    function selectGameFromCatalog(gameId) {
      const game = STORE.gamesCatalog.find(g => g.id === gameId);
      if (!game) return;
      STORE.activeGame = game;
      STORE.topupItems = game.items || [];
      const defaultItem = STORE.topupItems[0];
      STORE.selectedTopup.itemId = defaultItem ? defaultItem.id : null;
      STORE.selectedTopup.item = defaultItem ? defaultItem.name : '-';
      STORE.selectedTopup.price = defaultItem ? defaultItem.price : 0;
      STORE.selectedTopup.discount = 0;
      STORE.selectedTopup.voucherCode = '';
      resetVerifiedNick();
      document.getElementById('tu-promo').value = '';
      document.getElementById('box-discount-row').classList.add('hidden');

      document.getElementById('det-game-code').innerText = game.code;
      document.getElementById('det-game-icon').className = `fa-solid ${game.icon} text-zinc-300 text-lg mt-0.5`;
      const detImg = document.getElementById('det-game-img');
      const detFallback = document.getElementById('det-game-fallback');
      if (game.image) {
        detImg.src = game.image;
        detImg.alt = game.name;
        detImg.classList.remove('hidden');
        detFallback.classList.add('hidden');
      } else {
        detImg.removeAttribute('src');
        detImg.classList.add('hidden');
        detFallback.classList.remove('hidden');
      }
      document.getElementById('det-game-name').innerText = game.name;
      document.getElementById('det-game-pub').innerText = game.publisher;
      document.getElementById('det-game-desc').innerText = game.desc;
      document.getElementById('tu-id-guide-text').innerText = game.guide;

      document.getElementById('tu-uid-label').innerText = game.uidLabel;
      document.getElementById('tu-user-id').placeholder = `Contoh: ${game.uidPlaceholder}`;
      document.getElementById('tu-user-id').value = '';
      if (game.hasZone) {
        document.getElementById('tu-zone-col').classList.remove('hidden');
        document.getElementById('tu-uid-col').className = 'sm:col-span-6 space-y-1.5';
        document.getElementById('tu-zone-label').innerText = game.zoneLabel;
        document.getElementById('tu-zone-id').placeholder = `(${game.zonePlaceholder})`;
        document.getElementById('tu-zone-id').value = '';
      } else {
        document.getElementById('tu-zone-col').classList.add('hidden');
        document.getElementById('tu-uid-col').className = 'sm:col-span-9 space-y-1.5';
        document.getElementById('tu-zone-id').value = '';
      }

      document.getElementById('topup-catalog-view').classList.add('hidden');
      document.getElementById('topup-detail-view').classList.remove('hidden');

      renderTopupGrid();
      renderPaymentMethods();
      updateCheckoutBox();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function toggleIdGuide() {
      document.getElementById('tu-id-guide').classList.toggle('hidden');
    }

    function resetVerifiedNick() {
      if (STORE.selectedTopup) {
        STORE.selectedTopup.verifiedNick = '';
      }
      const box = document.getElementById('tu-nick-box');
      if (box) box.classList.add('hidden');
    }

    async function verifyIdOnline() {
      const uid = document.getElementById('tu-user-id').value.trim();
      const zid = document.getElementById('tu-zone-id').value.trim();
      if (!uid) {
        showToast('Masukkan ID akun game Anda!', 'error');
        return;
      }
      resetVerifiedNick();
      const btn = document.getElementById('btn-verify-id');
      const originalBtn = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengecek...';
      }
      try {
        const res = await apiFetch('/api/verify-game-id', {
          method: 'POST',
          body: JSON.stringify({
            game_id: STORE.activeGame.id,
            user_id: uid,
            zone_id: zid
          })
        });
        STORE.selectedTopup.verifiedNick = res.nickname;
        document.getElementById('tu-nick-label').innerText = res.nickname;
        document.getElementById('tu-nick-box').classList.remove('hidden');
        showToast(`Akun Terverifikasi: ${res.nickname}`, 'success');
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = originalBtn;
        }
      }
    }

    function renderTopupGrid(filter = 'all') {
      const grid = document.getElementById('topup-items-grid');
      if (!STORE.topupItems.length) {
        grid.innerHTML = '<div class="col-span-full py-8 text-center text-zinc-500 text-xs">Belum ada nominal top up untuk game ini.</div>';
        return;
      }
      grid.innerHTML = STORE.topupItems.map(item => {
        if (filter !== 'all' && item.type !== filter) return '';
        const isSel = item.id === STORE.selectedTopup.itemId;

        return `
          <div onclick="selectTopupItem(${item.id})" class="p-3.5 rounded-lg border cursor-pointer transition-colors flex flex-col justify-between h-28 relative ${isSel ? 'active-card border-accent-500' : 'bg-surface-inner border-surface-border hover:border-surface-borderHover'}">
            ${item.badge ? `<span class="absolute -top-2 right-2 bg-accent-500 text-zinc-950 text-[9px] font-bold px-2 py-0.5 rounded uppercase">${esc(item.badge)}</span>` : ''}
            <div class="flex items-start justify-between">
              <i class="fa-solid fa-gem text-accent-400 text-base"></i>
              ${isSel ? '<i class="fa-solid fa-circle-check text-accent-500 text-xs"></i>' : ''}
            </div>
            <div>
              <div class="text-xs font-bold text-white">${esc(item.name)}</div>
              <div class="text-xs font-mono font-bold text-accent-400">Rp ${item.price.toLocaleString('id-ID')}</div>
            </div>
          </div>
        `;
      }).join('');
    }

    function selectTopupItem(itemId) {
      const item = STORE.topupItems.find(x => x.id === itemId);
      if (!item) return;
      STORE.selectedTopup.itemId = item.id;
      STORE.selectedTopup.item = item.name;
      STORE.selectedTopup.price = item.price;
      STORE.selectedTopup.discount = 0;
      STORE.selectedTopup.voucherCode = '';
      document.getElementById('box-discount-row').classList.add('hidden');
      renderTopupGrid();
      renderPaymentMethods();
      updateCheckoutBox();
    }

    function renderPaymentMethods() {
      const list = document.getElementById('payment-methods-list');
      list.innerHTML = STORE.paymentChannels.map(pay => {
        const isSel = pay.id === STORE.selectedTopup.paymentId;
        const total = Math.max(0, STORE.selectedTopup.price + pay.fee - STORE.selectedTopup.discount);
        return `
          <div onclick="selectPaymentMethod(${pay.id})" class="p-3 rounded-lg border cursor-pointer transition-colors flex items-center justify-between ${isSel ? 'active-card border-accent-500' : 'bg-surface-inner border-surface-border hover:border-surface-borderHover'}">
            <div class="flex items-center gap-3">
              <div class="w-8 h-8 rounded-md bg-surface-card flex items-center justify-center text-zinc-300 text-sm border border-surface-border">
                <i class="fa-solid ${esc(pay.icon)}"></i>
              </div>
              <div>
                <div class="text-xs font-bold text-white">${esc(pay.name)}</div>
                <div class="text-[10px] text-zinc-400">${esc(pay.sub)}</div>
              </div>
            </div>
            <div class="text-right">
              <div class="text-xs font-bold font-mono text-accent-400">Rp ${total.toLocaleString('id-ID')}</div>
              ${isSel ? '<i class="fa-solid fa-circle-check text-accent-500 text-[10px]"></i>' : ''}
            </div>
          </div>
        `;
      }).join('');
    }

    function selectPaymentMethod(payId) {
      const pay = STORE.paymentChannels.find(x => x.id === payId);
      if (!pay) return;
      STORE.selectedTopup.paymentId = pay.id;
      STORE.selectedTopup.payment = pay.name;
      STORE.selectedTopup.fee = pay.fee;
      renderPaymentMethods();
      updateCheckoutBox();
    }

    function updateCheckoutBox() {
      const finalPrice = Math.max(0, STORE.selectedTopup.price + STORE.selectedTopup.fee - STORE.selectedTopup.discount);
      document.getElementById('box-item-name').innerText = STORE.selectedTopup.item;
      document.getElementById('box-pay-name').innerText = STORE.selectedTopup.payment;
      document.getElementById('box-total-price').innerText = `Rp ${finalPrice.toLocaleString('id-ID')}`;
    }

    function filterTopupCards(type) {
      ['all', 'populer', 'pass'].forEach(t => {
        const btn = document.getElementById(`tab-card-${t}`);
        btn.className = t === type
          ? 'px-3 py-1 rounded bg-accent-500 text-zinc-950 font-bold'
          : 'px-3 py-1 rounded text-zinc-400 hover:text-white font-medium';
      });
      renderTopupGrid(type);
    }

    async function applyVoucher() {
      const code = document.getElementById('tu-promo').value.trim().toUpperCase();
      if (!code) {
        showToast('Masukkan kode promo terlebih dahulu.', 'error');
        return;
      }
      try {
        const res = await apiFetch('/api/vouchers/check', {
          method: 'POST',
          body: JSON.stringify({ code, subtotal: STORE.selectedTopup.price })
        });
        STORE.selectedTopup.discount = res.discount;
        STORE.selectedTopup.voucherCode = res.code;
        document.getElementById('box-discount-val').innerText = `- Rp ${res.discount.toLocaleString('id-ID')}`;
        document.getElementById('box-discount-row').classList.remove('hidden');
        renderPaymentMethods();
        updateCheckoutBox();
        showToast(res.message, 'success');
      } catch (err) {
        STORE.selectedTopup.discount = 0;
        STORE.selectedTopup.voucherCode = '';
        document.getElementById('box-discount-row').classList.add('hidden');
        updateCheckoutBox();
        showToast(err.message, 'error');
      }
    }

    async function openTopupCheckout() {
      const phone = document.getElementById('tu-phone').value.trim();
      const uid = document.getElementById('tu-user-id').value.trim();
      const zid = document.getElementById('tu-zone-id').value.trim();
      if (!phone || !uid || !STORE.selectedTopup.itemId) {
        showToast('ID Akun, Item, dan Nomor WhatsApp wajib diisi!', 'error');
        return;
      }

      const btn = document.getElementById('btn-topup-checkout');
      btn.disabled = true;
      try {
        const res = await apiFetch('/api/orders/topup', {
          method: 'POST',
          body: JSON.stringify({
            game_slug: STORE.activeGame.id,
            item_id: STORE.selectedTopup.itemId,
            user_id: uid,
            zone_id: zid,
            phone: phone,
            payment_id: STORE.selectedTopup.paymentId,
            voucher_code: STORE.selectedTopup.voucherCode || null
          })
        });
        STORE.currentInvoice = res.order;
        renderInvoiceView(res.order);
        showToast(res.message, 'success');
        navigateTo('invoice');
        launchMidtransIfNeeded(res.order);
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        btn.disabled = false;
      }
    }

    function renderInvoiceView(inv) {
      if (!inv) return;
      STORE.currentInvoice = inv;
      STORE.invoiceSeconds = Math.max(0, inv.remainingSeconds ?? 900);
      const timerEl = document.getElementById('inv-timer');
      const timerBox = document.getElementById('inv-timer-box');
      const timerActive = inv.status === 'PENDING' && inv.paymentStatus !== 'PAID';
      if (timerBox) timerBox.classList.toggle('hidden', !timerActive);
      if (timerEl) {
        const m = Math.floor(STORE.invoiceSeconds / 60);
        const s = STORE.invoiceSeconds % 60;
        timerEl.innerText = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
      }

      const statusLabels = {
        PENDING: inv.proofCode ? 'Menunggu Verifikasi' : 'Menunggu Pembayaran',
        DIPROSES: 'Sedang Diproses',
        SELESAI: 'Transaksi Selesai',
        DITOLAK: 'Pembayaran Ditolak',
        KEDALUWARSA: 'Pesanan Kedaluwarsa'
      };
      const badgeClasses = {
        PENDING: 'bg-accent-500/20 text-accent-400 border-accent-500/30',
        DIPROSES: 'bg-sky-500/20 text-sky-400 border-sky-500/30',
        SELESAI: 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30',
        DITOLAK: 'bg-red-500/20 text-red-400 border-red-500/30',
        KEDALUWARSA: 'bg-zinc-600/30 text-zinc-300 border-zinc-500/40'
      };

      const badgeEl = document.getElementById('inv-badge');
      const badgeText = (inv.status === 'DIPROSES' && inv.paymentStatus === 'PAID')
        ? 'Pembayaran Berhasil • Diproses'
        : (statusLabels[inv.status] || inv.status);
      badgeEl.innerText = badgeText;
      badgeEl.className = `${badgeClasses[inv.status] || badgeClasses.PENDING} border text-[10px] font-bold px-2 py-0.5 rounded uppercase`;

      document.getElementById('inv-code').innerText = inv.orderId;
      document.getElementById('inv-lbl-game').innerText = inv.serviceLabel || 'Layanan REXAR STORE';
      document.getElementById('inv-lbl-item').innerText = inv.item;
      document.getElementById('inv-lbl-target').innerText = inv.target;
      document.getElementById('inv-lbl-pay').innerText = inv.payment;
      document.getElementById('inv-lbl-pay-acc').innerText = inv.paymentGateway === 'midtrans'
        ? 'Pembayaran otomatis via Midtrans'
        : (inv.paymentAccount ? `Tujuan: ${inv.paymentAccount}` : '');
      document.getElementById('inv-lbl-amount').innerText = `Rp ${Number(inv.total).toLocaleString('id-ID')}`;
      document.getElementById('inv-input-proof').value = inv.proofCode || '';
      document.getElementById('inv-search-input').value = inv.orderId;

      const isMidtrans = inv.paymentGateway === 'midtrans';
      const midtransActions = document.getElementById('inv-midtrans-actions');
      const qrisSection = document.getElementById('inv-qris-section');
      const proofSection = document.getElementById('inv-proof-section');
      const amountHint = document.getElementById('inv-amount-hint');
      const showMidtransActions = isMidtrans && inv.status === 'PENDING' && inv.paymentStatus !== 'PAID';
      const canPay = showMidtransActions && !!(inv.snapToken || inv.paymentUrl);

      if (qrisSection) qrisSection.classList.toggle('hidden', isMidtrans);
      if (proofSection) proofSection.classList.toggle('hidden', isMidtrans);
      if (amountHint) amountHint.innerText = isMidtrans ? 'Pembayaran diproses otomatis oleh Midtrans' : 'Transfer tepat sesuai nominal';

      if (midtransActions) midtransActions.classList.toggle('hidden', !showMidtransActions);
      const payBtn = document.getElementById('btn-midtrans-pay');
      if (payBtn) payBtn.classList.toggle('hidden', !canPay);

      const btnProof = document.getElementById('btn-submit-proof');
      const locked = ['SELESAI', 'DITOLAK', 'KEDALUWARSA'].includes(inv.status) || isMidtrans;
      btnProof.disabled = locked;
      btnProof.classList.toggle('opacity-50', locked);
    }

    async function handleSearchInvoice(e) {
      e.preventDefault();
      const code = document.getElementById('inv-search-input').value.trim().toUpperCase();
      if (!code) {
        showToast('Masukkan kode invoice terlebih dahulu!', 'error');
        return;
      }
      await loadInvoiceByCode(code);
    }

    async function loadInvoiceByCode(code) {
      try {
        const res = await apiFetch(`/api/orders/${encodeURIComponent(code)}`);
        renderInvoiceView(res.order);
        showToast(`Invoice ${res.order.orderId} ditemukan.`, 'success');
      } catch (err) {
        showToast(err.message, 'error');
      }
    }

    function launchMidtransIfNeeded(order) {
      if (!order || order.paymentGateway !== 'midtrans') return;
      if (order.status !== 'PENDING' || order.paymentStatus === 'PAID') return;
      if (!order.snapToken && !order.paymentUrl) return;
      setTimeout(() => openMidtransPayment(), 350);
    }

    function openMidtransPayment() {
      const inv = STORE.currentInvoice;
      if (!inv || inv.paymentGateway !== 'midtrans') return;
      if (inv.snapToken && window.snap) {
        window.snap.pay(inv.snapToken, {
          onSuccess: async function () {
            showToast('Pembayaran berhasil! Status pesanan diperbarui.', 'success');
            await syncMidtransStatus(true);
          },
          onPending: async function () {
            showToast('Menunggu pembayaran Anda. Selesaikan sesuai instruksi Midtrans.', 'info');
            await syncMidtransStatus(true);
          },
          onError: function () {
            showToast('Pembayaran gagal diproses. Silakan coba lagi.', 'error');
          },
          onClose: function () {
            showToast('Jendela pembayaran ditutup. Anda dapat melanjutkan pembayaran sebelum batas waktu.', 'info');
          }
        });
      } else if (inv.paymentUrl) {
        window.location.href = inv.paymentUrl;
      } else {
        showToast('Token pembayaran tidak tersedia. Gunakan tombol Cek Status Pembayaran.', 'error');
      }
    }

    async function syncMidtransStatus(silent = false) {
      const inv = STORE.currentInvoice;
      if (!inv || inv.paymentGateway !== 'midtrans') return;
      const btn = document.getElementById('btn-midtrans-sync');
      if (btn && !silent) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengecek...';
      }
      try {
        const res = await apiFetch(`/api/orders/${encodeURIComponent(inv.orderId)}/midtrans/sync`, { method: 'POST' });
        renderInvoiceView(res.order);
        if (!silent) {
          showToast(res.message || 'Status pembayaran diperbarui.', 'success');
        } else if (res.order.paymentStatus === 'PAID') {
          showToast('Pembayaran Midtrans berhasil dikonfirmasi!', 'success');
        }
      } catch (err) {
        if (!silent) showToast(err.message, 'error');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i class="fa-solid fa-rotate"></i> Cek Status Pembayaran';
        }
      }
    }

    async function submitProofOnline() {
      if (!STORE.currentInvoice) return;
      const code = document.getElementById('inv-input-proof').value.trim();
      if (!code) {
        showToast('Masukkan nomor ID referensi pembayaran!', 'error');
        return;
      }
      try {
        const res = await apiFetch(`/api/orders/${encodeURIComponent(STORE.currentInvoice.orderId)}/proof`, {
          method: 'POST',
          body: JSON.stringify({ proof_code: code })
        });
        renderInvoiceView(res.order);
        showToast(res.message, 'success');
      } catch (err) {
        showToast(err.message, 'error');
      }
    }

    // MARKETPLACE JB AKUN
    function renderAccounts() {
      const grid = document.getElementById('accounts-grid');
      const search = document.getElementById('af-search').value.toLowerCase();
      const game = document.getElementById('af-game').value;
      const rank = document.getElementById('af-rank').value;
      const bind = document.getElementById('af-bind').value;
      const status = document.getElementById('af-status').value;

      const filtered = STORE.accounts.filter(a => {
        if (search && !a.title.toLowerCase().includes(search) && !a.id.toLowerCase().includes(search)) return false;
        if (game !== 'all' && a.gameCode !== game) return false;
        if (rank !== 'all' && a.tier !== rank) return false;
        if (bind !== 'all' && !a.bind.includes(bind)) return false;
        if (status !== 'all' && a.status !== status) return false;
        return true;
      });

      if (filtered.length === 0) {
        grid.innerHTML = '<div class="col-span-full py-12 text-center text-zinc-500 text-xs">Tidak ada akun yang sesuai dengan filter.</div>';
        return;
      }

      grid.innerHTML = filtered.map(a => {
        const isReady = a.status === 'READY';
        const isReserved = a.status === 'RESERVED';
        const hasShot = a.images && a.images.length > 0;
        return `
          <div class="bg-surface-card border border-surface-border rounded-xl p-4 flex flex-col justify-between transition-colors hover:border-surface-borderHover">
            <div class="h-44 bg-surface-inner rounded-lg relative overflow-hidden flex flex-col items-center justify-center p-3 border border-surface-border">
              ${hasShot
                ? `<img src="${esc(a.images[0].url)}" alt="Screenshot ${esc(a.title)}" loading="lazy" class="absolute inset-0 w-full h-full object-cover object-top">
                   <div class="absolute inset-x-0 bottom-0 px-2.5 py-2 bg-gradient-to-t from-black/85 via-black/40 to-transparent flex items-center justify-between gap-2">
                     <span class="text-[10px] font-mono text-white/90">${esc(a.id)}</span>
                     <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-black/50 text-white border border-white/10"><i class="fa-regular fa-image mr-1"></i>${a.images.length}</span>
                   </div>`
                : `<div class="w-12 h-12 rounded-lg bg-surface-card border border-surface-border flex items-center justify-center text-accent-500 text-xl mb-1.5">
                     <i class="fa-solid fa-gamepad"></i>
                   </div>
                   <span class="text-xs font-bold text-white">${esc(a.game)}</span>
                   <span class="text-[10px] text-zinc-400 font-mono">${esc(a.id)}</span>`}
              <div class="absolute top-2.5 left-2.5 flex flex-col gap-1">
                <span class="text-[9px] font-bold px-2 py-0.5 rounded ${isReady ? 'bg-emerald-600 text-white' : (isReserved ? 'bg-amber-500 text-zinc-950' : 'bg-zinc-700 text-zinc-400')}">${esc(a.status)}</span>
                <span class="text-[8px] bg-surface-card text-accent-400 border border-surface-border px-1.5 py-0.5 rounded font-bold">Anti-HB 30 Hari</span>
              </div>
            </div>

            <div class="pt-3 space-y-2 flex-1 flex flex-col justify-between">
              <div>
                <h4 class="text-sm font-bold text-white leading-snug line-clamp-2">${esc(a.title)}</h4>
                <div class="grid grid-cols-4 gap-1 mt-2.5 text-center text-[10px]">
                  <div class="bg-surface-inner p-1.5 rounded border border-surface-border"><span class="text-zinc-500 block">Hero</span><span class="font-bold text-white">${a.hero}</span></div>
                  <div class="bg-surface-inner p-1.5 rounded border border-surface-border"><span class="text-zinc-500 block">Skin</span><span class="font-bold text-white">${a.skin}</span></div>
                  <div class="bg-surface-inner p-1.5 rounded border border-surface-border"><span class="text-zinc-500 block">WR</span><span class="font-bold text-zinc-200 font-mono">${esc(a.wr)}</span></div>
                  <div class="bg-surface-inner p-1.5 rounded border border-surface-border"><span class="text-zinc-500 block">Rank</span><span class="font-bold text-accent-400">${esc(a.tier)}</span></div>
                </div>
                <div class="mt-2.5 text-[11px] text-zinc-400 flex items-center gap-1.5">
                  <i class="fa-solid fa-lock text-emerald-400 text-xs"></i>
                  <span class="truncate">${esc(a.bind)}</span>
                </div>
              </div>

              <div class="pt-3 border-t border-surface-border flex items-center justify-between mt-2">
                <div>
                  <span class="text-[10px] text-zinc-500 block">Harga</span>
                  <span class="text-base font-bold text-accent-400 font-mono">Rp ${a.price.toLocaleString('id-ID')}</span>
                </div>
                <button onclick="openModalAccount('${esc(a.id)}')" ${!isReady ? 'disabled' : ''} class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors ${isReady ? 'bg-accent-500 hover:bg-accent-400 text-zinc-950' : 'bg-surface-inner text-zinc-500 cursor-not-allowed'}">
                  ${isReady ? 'Detail Akun' : (isReserved ? 'Dipesan' : 'Terjual')}
                </button>
              </div>
            </div>
          </div>
        `;
      }).join('');
    }

    function resetAccountFilters() {
      document.getElementById('af-search').value = '';
      document.getElementById('af-game').value = 'all';
      document.getElementById('af-rank').value = 'all';
      document.getElementById('af-bind').value = 'all';
      document.getElementById('af-status').value = 'all';
      renderAccounts();
    }

    function openModalAccount(id) {
      const a = STORE.accounts.find(x => x.id === id);
      if (!a || a.status !== 'READY') return;
      STORE.selectedAccDetail = a;

      document.getElementById('m-acc-code').innerText = a.id;
      document.getElementById('m-acc-status').innerText = a.status;
      document.getElementById('m-acc-title').innerText = a.title;
      document.getElementById('m-acc-price').innerText = `Rp ${a.price.toLocaleString('id-ID')}`;
      document.getElementById('m-acc-stats').innerText = `${a.hero} Hero / ${a.skin} Skin`;
      document.getElementById('m-acc-tier').innerText = `${a.tierFull} (${a.wr})`;
      document.getElementById('m-acc-bind').innerText = a.bind;
      renderAccountGallery(a);
      STORE.selectedAccPaymentId = null;
      renderAccountPayments();
      document.getElementById('modal-account').classList.remove('hidden');
    }

    function renderAccountGallery(a) {
      const images = (a && Array.isArray(a.images)) ? a.images : [];
      STORE.selectedAccGallery = images;
      const link = document.getElementById('m-gallery-link');
      const img = document.getElementById('m-gallery-img');
      const empty = document.getElementById('m-gallery-empty');
      const caption = document.getElementById('m-gallery-caption');
      const tabs = document.getElementById('m-gallery-tabs');

      if (!images.length) {
        STORE.selectedGalleryKey = null;
        if (link) link.classList.add('hidden');
        if (img) { img.removeAttribute('src'); img.alt = 'Screenshot akun'; }
        if (empty) empty.classList.remove('hidden');
        if (caption) caption.classList.add('hidden');
        if (tabs) { tabs.innerHTML = ''; tabs.classList.add('hidden'); }
        return;
      }

      if (empty) empty.classList.add('hidden');
      if (link) link.classList.remove('hidden');
      if (tabs) {
        tabs.classList.remove('hidden');
        tabs.innerHTML = images.map((im, idx) => `
          <button type="button" data-gallery-key="${esc(im.key)}" onclick="setGallery('${esc(im.key)}')"
            class="py-1.5 px-2 bg-surface-inner border rounded text-center transition-colors">
            ${idx + 1}. ${esc(im.short || im.label)}
          </button>
        `).join('');
      }
      setGallery(images[0].key);
    }

    function setGallery(key) {
      const images = STORE.selectedAccGallery || [];
      const imgData = images.find(im => im.key === key) || images[0];
      if (!imgData) return;
      STORE.selectedGalleryKey = imgData.key;
      const link = document.getElementById('m-gallery-link');
      const img = document.getElementById('m-gallery-img');
      const caption = document.getElementById('m-gallery-caption');
      const capLabel = document.getElementById('m-gallery-caption-label');
      if (link) link.href = imgData.url;
      if (img) { img.src = imgData.url; img.alt = imgData.label || 'Screenshot akun'; }
      if (caption) caption.classList.remove('hidden');
      if (capLabel) capLabel.innerText = imgData.label || 'Screenshot Akun';
      document.querySelectorAll('#m-gallery-tabs button').forEach(btn => {
        const active = btn.dataset.galleryKey === imgData.key;
        btn.className = `py-1.5 px-2 bg-surface-inner border rounded text-center transition-colors ${active ? 'border-accent-500 text-accent-400 font-bold' : 'border-surface-border text-zinc-400 hover:text-white'}`;
      });
    }

    function renderAccountPayments() {
      const list = document.getElementById('m-acc-payment-list');
      const acc = STORE.selectedAccDetail;
      if (!list || !acc) return;
      if (!STORE.paymentChannels.some(p => p.id === STORE.selectedAccPaymentId)) {
        const firstPay = STORE.paymentChannels[0];
        STORE.selectedAccPaymentId = firstPay ? firstPay.id : null;
      }
      if (!STORE.paymentChannels.length) {
        list.innerHTML = '<div class="text-[11px] text-zinc-500">Belum ada metode pembayaran aktif.</div>';
        return;
      }
      list.innerHTML = STORE.paymentChannels.map(pay => {
        const isSel = pay.id === STORE.selectedAccPaymentId;
        const total = acc.price + (pay.fee || 0);
        return `
          <div onclick="selectAccountPayment(${pay.id})" class="p-2.5 rounded-lg border cursor-pointer transition-colors flex items-center justify-between gap-2 ${isSel ? 'border-accent-500 bg-surface-inner' : 'bg-surface-inner border-surface-border hover:border-surface-borderHover'}">
            <div class="flex items-center gap-2 min-w-0">
              <i class="fa-solid ${esc(pay.icon)} text-zinc-300 text-xs"></i>
              <div class="min-w-0">
                <div class="text-[11px] font-bold text-white truncate">${esc(pay.name)}</div>
                <div class="text-[10px] text-zinc-400 truncate">${esc(pay.sub || '')}</div>
              </div>
            </div>
            <div class="text-right flex-shrink-0">
              <div class="text-[11px] font-bold font-mono text-accent-400">Rp ${total.toLocaleString('id-ID')}</div>
              ${isSel ? '<i class="fa-solid fa-circle-check text-accent-500 text-[10px]"></i>' : ''}
            </div>
          </div>
        `;
      }).join('');
    }

    function selectAccountPayment(payId) {
      STORE.selectedAccPaymentId = payId;
      renderAccountPayments();
    }

    function closeModalAccount() {
      document.getElementById('modal-account').classList.add('hidden');
    }

    async function checkoutAccountRekber() {
      const a = STORE.selectedAccDetail;
      if (!a || a.status !== 'READY') return;
      const buyerName = document.getElementById('m-buyer-name').value.trim();
      const buyerPhone = document.getElementById('m-buyer-phone').value.trim();
      const buyerEmail = document.getElementById('m-buyer-email').value.trim();

      if (!buyerName || !buyerPhone || !buyerEmail) {
        showToast('Nama, nomor WhatsApp, dan email baru wajib diisi!', 'error');
        return;
      }
      if (!STORE.selectedAccPaymentId) {
        showToast('Pilih metode pembayaran terlebih dahulu!', 'error');
        return;
      }

      const btn = document.getElementById('btn-acc-checkout');
      btn.disabled = true;
      try {
        const res = await apiFetch('/api/orders/account', {
          method: 'POST',
          body: JSON.stringify({
            account_id: a.dbId,
            buyer_name: buyerName,
            buyer_phone: buyerPhone,
            buyer_email: buyerEmail,
            payment_id: STORE.selectedAccPaymentId
          })
        });
        a.status = 'RESERVED';
        renderAccounts();
        closeModalAccount();
        STORE.currentInvoice = res.order;
        renderInvoiceView(res.order);
        showToast(res.message, 'success');
        navigateTo('invoice');
        launchMidtransIfNeeded(res.order);
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        btn.disabled = false;
      }
    }

    function openModalTitip() { document.getElementById('modal-titip').classList.remove('hidden'); }
    function closeModalTitip() { document.getElementById('modal-titip').classList.add('hidden'); }

    async function submitTitipOnline() {
      const game = document.getElementById('tj-inp-game').value;
      const title = document.getElementById('tj-inp-title').value.trim();
      const price = parseInt(document.getElementById('tj-inp-price').value, 10);
      const phone = document.getElementById('tj-inp-phone').value.trim();

      if (!title || !price || !phone) {
        showToast('Lengkapi judul akun, harga, dan nomor WhatsApp!', 'error');
        return;
      }

      try {
        const res = await apiFetch('/api/consignments', {
          method: 'POST',
          body: JSON.stringify({ game, title, price, phone })
        });
        document.getElementById('tj-inp-title').value = '';
        document.getElementById('tj-inp-price').value = '';
        document.getElementById('tj-inp-phone').value = '';
        closeModalTitip();
        showToast(res.message, 'success');
      } catch (err) {
        showToast(err.message, 'error');
      }
    }

    // JASA JOKI LOGIC
    function toggleJokiPass() {
      const inp = document.getElementById('jk-password');
      const icon = document.getElementById('jk-eye-icon');
      if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'fa-regular fa-eye-slash';
      } else {
        inp.type = 'password';
        icon.className = 'fa-regular fa-eye';
      }
    }

    function renderJokiGrid(filter = 'all') {
      const grid = document.getElementById('joki-items-grid');
      if (!grid) return;
      grid.innerHTML = STORE.jokiItems.map(item => {
        if (filter !== 'all' && item.type !== filter) return '';
        const isSel = item.id === STORE.selectedJoki.itemId;
        const unitLabel = item.type === 'eceran' ? '/ Bintang' : 'Paket';

        return `
          <div onclick="selectJokiItem(${item.id})" class="p-3.5 rounded-lg border cursor-pointer transition-colors flex flex-col justify-between h-28 relative ${isSel ? 'active-card border-accent-500' : 'bg-surface-inner border-surface-border hover:border-surface-borderHover'}">
            ${item.badge ? `<span class="absolute -top-2 right-2 bg-accent-500 text-zinc-950 text-[9px] font-bold px-2 py-0.5 rounded uppercase">${esc(item.badge)}</span>` : ''}
            <div class="flex items-start justify-between">
              <i class="fa-solid fa-trophy text-accent-400 text-base"></i>
              ${isSel ? '<i class="fa-solid fa-circle-check text-accent-500 text-xs"></i>' : ''}
            </div>
            <div>
              <div class="text-xs font-bold text-white leading-tight">${esc(item.name)}</div>
              <div class="text-xs font-mono font-bold text-accent-400 mt-1">Rp ${item.price.toLocaleString('id-ID')} <span class="text-[9px] text-zinc-400 font-sans font-normal">${unitLabel}</span></div>
            </div>
          </div>
        `;
      }).join('');
    }

    function filterJokiCards(type) {
      ['all', 'eceran', 'paket'].forEach(t => {
        const btn = document.getElementById(`tab-joki-${t}`);
        if (btn) {
          btn.className = t === type
            ? 'px-3 py-1 rounded bg-accent-500 text-zinc-950 font-bold'
            : 'px-3 py-1 rounded text-zinc-400 hover:text-white font-medium';
        }
      });
      renderJokiGrid(type);
    }

    function selectJokiItem(itemId) {
      const item = STORE.jokiItems.find(x => x.id === itemId);
      if (!item) return;
      STORE.selectedJoki.itemId = item.id;
      STORE.selectedJoki.item = item.name;
      STORE.selectedJoki.price = item.price;
      STORE.selectedJoki.type = item.type;
      if (item.type === 'paket') {
        STORE.selectedJoki.qty = 1;
        document.getElementById('joki-qty-container').classList.add('hidden');
      } else {
        if (STORE.selectedJoki.qty < 1) STORE.selectedJoki.qty = 5;
        document.getElementById('joki-qty-container').classList.remove('hidden');
      }
      document.getElementById('jk-qty-val').innerText = STORE.selectedJoki.qty;
      renderJokiGrid();
      renderJokiPayments();
      updateJokiBox();
    }

    function changeJokiQty(delta) {
      const next = STORE.selectedJoki.qty + delta;
      if (next >= 1 && next <= 50) {
        STORE.selectedJoki.qty = next;
        document.getElementById('jk-qty-val').innerText = next;
        renderJokiPayments();
        updateJokiBox();
      }
    }

    function renderJokiPayments() {
      const list = document.getElementById('joki-payment-list');
      if (!list) return;
      const baseTotal = STORE.selectedJoki.price * (STORE.selectedJoki.type === 'eceran' ? STORE.selectedJoki.qty : 1);
      list.innerHTML = STORE.paymentChannels.map(pay => {
        const isSel = pay.id === STORE.selectedJoki.paymentId;
        const total = baseTotal + pay.fee;
        return `
          <div onclick="selectJokiPayment(${pay.id})" class="p-3 rounded-lg border cursor-pointer transition-colors flex items-center justify-between ${isSel ? 'active-card border-accent-500' : 'bg-surface-inner border-surface-border hover:border-surface-borderHover'}">
            <div class="flex items-center gap-3">
              <div class="w-8 h-8 rounded-md bg-surface-card flex items-center justify-center text-zinc-300 text-sm border border-surface-border">
                <i class="fa-solid ${esc(pay.icon)}"></i>
              </div>
              <div>
                <div class="text-xs font-bold text-white">${esc(pay.name)}</div>
                <div class="text-[10px] text-zinc-400">${esc(pay.sub)}</div>
              </div>
            </div>
            <div class="text-right">
              <div class="text-xs font-bold font-mono text-accent-400">Rp ${total.toLocaleString('id-ID')}</div>
              ${isSel ? '<i class="fa-solid fa-circle-check text-accent-500 text-[10px]"></i>' : ''}
            </div>
          </div>
        `;
      }).join('');
    }

    function selectJokiPayment(payId) {
      const pay = STORE.paymentChannels.find(x => x.id === payId);
      if (!pay) return;
      STORE.selectedJoki.paymentId = pay.id;
      STORE.selectedJoki.payment = pay.name;
      STORE.selectedJoki.fee = pay.fee;
      renderJokiPayments();
      updateJokiBox();
    }

    function updateJokiBox() {
      const qty = STORE.selectedJoki.type === 'eceran' ? STORE.selectedJoki.qty : 1;
      const total = (STORE.selectedJoki.price * qty) + STORE.selectedJoki.fee;
      document.getElementById('jk-box-item').innerText = STORE.selectedJoki.item;
      document.getElementById('jk-box-qty').innerText = STORE.selectedJoki.type === 'eceran' ? `${qty} Bintang` : '1 Paket';
      document.getElementById('jk-box-pay').innerText = STORE.selectedJoki.payment;
      document.getElementById('jk-box-total').innerText = `Rp ${total.toLocaleString('id-ID')}`;
    }

    async function checkoutJokiOrder() {
      const email = document.getElementById('jk-email').value.trim();
      const pass = document.getElementById('jk-password').value.trim();
      const phone = document.getElementById('jk-phone').value.trim();
      const via = document.getElementById('jk-login-via').value;
      const uid = document.getElementById('jk-userid').value.trim();
      const heroes = document.getElementById('jk-heroes').value.trim();
      const notes = document.getElementById('jk-notes').value.trim();

      if (!email || !pass || !phone || !uid) {
        showToast('Lengkapi ID, Email/Username, Password akun, dan Nomor WhatsApp!', 'error');
        return;
      }

      const btn = document.getElementById('btn-joki-checkout');
      btn.disabled = true;
      try {
        const res = await apiFetch('/api/orders/joki', {
          method: 'POST',
          body: JSON.stringify({
            joki_item_id: STORE.selectedJoki.itemId,
            qty: STORE.selectedJoki.qty,
            login_via: via,
            game_account_id: uid,
            account_email: email,
            account_password: pass,
            heroes: heroes,
            notes: notes,
            phone: phone,
            payment_id: STORE.selectedJoki.paymentId
          })
        });
        STORE.currentInvoice = res.order;
        renderInvoiceView(res.order);
        showToast(res.message, 'success');
        navigateTo('invoice');
        launchMidtransIfNeeded(res.order);
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        btn.disabled = false;
      }
    }

    // AUTH & MY ORDERS
    function updateAuthUI() {
      const btnLogin = document.getElementById('btn-header-login');
      const chip = document.getElementById('header-user-chip');
      if (STORE.currentUser) {
        btnLogin.classList.add('hidden');
        chip.classList.remove('hidden');
        chip.classList.add('flex');
        document.getElementById('header-user-name').innerText = STORE.currentUser.name;
        document.getElementById('header-user-role').innerText = STORE.currentUser.role;
      } else {
        btnLogin.classList.remove('hidden');
        chip.classList.add('hidden');
        chip.classList.remove('flex');
      }

      // Menu Admin hanya untuk ADMIN/OWNER; member & tamu tidak melihatnya.
      const isStaff = STORE.currentUser && (STORE.currentUser.role === 'ADMIN' || STORE.currentUser.role === 'OWNER');
      const adminBtn = document.getElementById('btn-admin-header');
      const mobAdmin = document.getElementById('mob-admin');
      if (adminBtn) {
        adminBtn.classList.toggle('hidden', !isStaff);
        adminBtn.classList.toggle('flex', !!isStaff);
      }
      if (mobAdmin) mobAdmin.classList.toggle('hidden', !isStaff);
    }

    function openProfileModal() {
      const u = STORE.currentUser;
      if (!u) {
        showToast('Silakan masuk terlebih dahulu.', 'error');
        return;
      }
      document.getElementById('prof-name').value = u.name || '';
      document.getElementById('prof-username').value = u.username || '';
      document.getElementById('prof-email').value = u.email || '';
      document.getElementById('prof-phone').value = u.phone || '';
      document.getElementById('prof-current').value = '';
      document.getElementById('prof-new').value = '';
      document.getElementById('prof-confirm').value = '';
      const note = document.getElementById('prof-current-note');
      if (u.provider === 'google') note.classList.remove('hidden');
      else note.classList.add('hidden');
      document.getElementById('modal-profile').classList.remove('hidden');
    }

    function closeProfileModal() {
      document.getElementById('modal-profile').classList.add('hidden');
    }

    async function submitProfileUpdate(e) {
      e.preventDefault();
      const btn = document.getElementById('btn-prof-save');
      const payload = {
        name: document.getElementById('prof-name').value.trim(),
        username: document.getElementById('prof-username').value.trim(),
        email: document.getElementById('prof-email').value.trim() || null,
        phone: document.getElementById('prof-phone').value.trim() || null,
      };
      btn.disabled = true;
      try {
        const res = await apiFetch('/api/account/profile', {
          method: 'PUT',
          body: JSON.stringify(payload)
        });
        STORE.currentUser = res.user;
        updateAuthUI();
        closeProfileModal();
        showToast(res.message, 'success');
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        btn.disabled = false;
      }
    }

    async function submitPasswordUpdate(e) {
      e.preventDefault();
      const current = document.getElementById('prof-current').value;
      const pwd = document.getElementById('prof-new').value;
      const confirm = document.getElementById('prof-confirm').value;
      if (pwd.length < 6) {
        showToast('Password baru minimal 6 karakter.', 'error');
        return;
      }
      if (pwd !== confirm) {
        showToast('Konfirmasi password baru tidak cocok.', 'error');
        return;
      }
      const btn = document.getElementById('btn-prof-password');
      btn.disabled = true;
      try {
        const res = await apiFetch('/api/account/password', {
          method: 'PUT',
          body: JSON.stringify({
            current_password: current || null,
            password: pwd,
            password_confirmation: confirm
          })
        });
        document.getElementById('prof-current').value = '';
        document.getElementById('prof-new').value = '';
        document.getElementById('prof-confirm').value = '';
        showToast(res.message, 'success');
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        btn.disabled = false;
      }
    }

    async function logoutUser() {
      const name = STORE.currentUser ? STORE.currentUser.name : '';
      try {
        await apiFetch('/logout', { method: 'POST' });
        STORE.currentUser = null;
        updateAuthUI();
        showToast(`Sesi ${name} telah berakhir (Logout).`, 'info');
      } catch (err) {
        showToast(err.message, 'error');
      }
    }

    async function openMyOrdersModal() {
      document.getElementById('modal-my-orders').classList.remove('hidden');
      const wrap = document.getElementById('my-orders-list');
      wrap.innerHTML = '<div class="py-8 text-center text-zinc-400">Memuat riwayat transaksi...</div>';
      try {
        const res = await apiFetch('/api/my-orders');
        const list = res.orders || [];
        if (!list.length) {
          wrap.innerHTML = '<div class="py-8 text-center text-zinc-500">Belum ada transaksi yang tercatat di akun ini.</div>';
          return;
        }
        wrap.innerHTML = list.map(o => `
          <div class="p-3 rounded-lg bg-surface-inner border border-surface-border flex items-center justify-between gap-3">
            <div class="min-w-0">
              <div class="flex items-center gap-2">
                <span class="font-mono font-bold text-accent-400">${esc(o.orderId)}</span>
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-surface-card border border-surface-border text-zinc-300">${esc(o.status)}</span>
              </div>
              <div class="text-white font-semibold truncate mt-1">${esc(o.item)}</div>
              <div class="text-[11px] text-zinc-400 truncate">${esc(o.target)}</div>
            </div>
            <div class="text-right flex-shrink-0">
              <div class="font-mono font-bold text-white">Rp ${Number(o.total).toLocaleString('id-ID')}</div>
              <button onclick="viewMyOrder('${esc(o.orderId)}')" class="mt-1 text-[11px] text-accent-400 hover:underline">Lihat Invoice →</button>
            </div>
          </div>
        `).join('');
      } catch (err) {
        wrap.innerHTML = `<div class="py-8 text-center text-red-400">${esc(err.message)}</div>`;
      }
    }

    async function viewMyOrder(orderCode) {
      closeMyOrdersModal();
      navigateTo('invoice');
      await loadInvoiceByCode(orderCode);
    }

    function closeMyOrdersModal() {
      document.getElementById('modal-my-orders').classList.add('hidden');
    }

    function formatWaNumber(digits) {
      const d = (digits || '').replace(/\D/g, '');
      if (!d) return '+62 812-3456-7890';
      const local = d.startsWith('62') ? d.slice(2) : d;
      const grouped = local.replace(/^(\d{3})(\d{3,4})(\d{3,4}).*$/, '$1-$2-$3');
      return '+62 ' + grouped;
    }

    function applyStoreSettings() {
      const s = STORE.settings || {};
      const wa = (s.whatsapp || '').replace(/\D/g, '');
      if (wa) {
        document.querySelectorAll('a[href*="wa.me/"]').forEach(a => {
          a.href = 'https://wa.me/' + wa;
        });
      }
      const waText = document.getElementById('store-wa-text');
      if (waText) waText.innerText = formatWaNumber(wa);
    }

    function showToast(msg, type = 'info') {
      const shelf = document.getElementById('toast-shelf');
      const toast = document.createElement('div');
      const theme = {
        success: 'bg-emerald-600 text-white border-emerald-400',
        error: 'bg-red-600 text-white border-red-400',
        info: 'bg-surface-card text-white border-accent-500'
      };
      toast.className = `${theme[type] || theme.info} border px-4 py-2.5 rounded-lg text-xs font-semibold flex items-center gap-2 transition-all duration-300 translate-y-3 opacity-0 pointer-events-auto`;
      toast.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-circle-check' : (type === 'error' ? 'fa-circle-exclamation' : 'fa-bell')}"></i><span>${esc(msg)}</span>`;
      shelf.appendChild(toast);
      requestAnimationFrame(() => toast.classList.remove('translate-y-3', 'opacity-0'));
      setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => toast.remove(), 300);
      }, 3500);
    }

    setInterval(() => {
      const inv = STORE.currentInvoice;
      if (inv && (inv.status !== 'PENDING' || inv.paymentStatus === 'PAID')) return;
      if (STORE.invoiceSeconds > 0) {
        STORE.invoiceSeconds--;
        const m = Math.floor(STORE.invoiceSeconds / 60);
        const s = STORE.invoiceSeconds % 60;
        const el = document.getElementById('inv-timer');
        if (el) el.innerText = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
      }
    }, 1000);

    window.addEventListener('DOMContentLoaded', async () => {
      initDefaults();
      updateAuthUI();
      applyStoreSettings();
      renderGameCatalog();
      renderTopupGrid();
      renderPaymentMethods();
      updateCheckoutBox();
      renderJokiGrid();
      renderJokiPayments();
      updateJokiBox();
      renderAccounts();
      if (STORE.currentInvoice) renderInvoiceView(STORE.currentInvoice);

      if (INITIAL_INVOICE_CODE) {
        navigateTo('invoice');
        await loadInvoiceByCode(INITIAL_INVOICE_CODE);
        const inv = STORE.currentInvoice;
        const isAutoCompleteService = inv && ['topup', 'akun'].includes(inv.serviceType);
        if (inv && inv.paymentGateway === 'midtrans' && (
          inv.status === 'PENDING'
          || (inv.status === 'DIPROSES' && inv.paymentStatus === 'PAID' && isAutoCompleteService)
        )) {
          await syncMidtransStatus(true);
        }
        return;
      }

      const hashView = window.location.hash.replace('#', '');
      if (['topup', 'joki', 'jbakun', 'invoice'].includes(hashView)) {
        navigateTo(hashView);
      }
    });
  </script>
</body>

</html>
