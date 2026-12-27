<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Reset Password — REXAR STORE</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  <script src="https://cdn.tailwindcss.com"></script>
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
              base: '#111214', card: '#18191c', inner: '#202226', hover: '#26282e',
              border: '#2c2e33', borderHover: '#3e4148'
            }
          }
        }
      }
    }
  </script>
  <style>
    body { background-color: #111214; color: #f4f4f5; font-family: 'Plus Jakarta Sans', sans-serif; }
  </style>
</head>
<body class="min-h-screen flex flex-col bg-surface-base text-zinc-100 antialiased">

  <header class="border-b border-surface-border bg-surface-card">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between">
      <a href="{{ route('home') }}" class="flex items-center">
        <span class="text-base font-extrabold tracking-tight text-white">REXAR<span class="text-accent-500">STORE</span></span>
      </a>
      <a href="{{ route('login') }}" class="text-xs font-medium text-zinc-400 hover:text-white flex items-center gap-1.5 transition-colors">
        <i class="fa-solid fa-arrow-left text-[11px]"></i>
        Kembali ke Halaman Masuk
      </a>
    </div>
  </header>

  <main class="flex-1 flex items-center justify-center p-4 py-10">
    <div class="w-full max-w-md bg-surface-card border border-surface-border rounded-xl p-6 sm:p-8 space-y-5">

      <div class="space-y-1">
        <h1 class="text-xl font-bold text-white">Atur Ulang Password</h1>
        <p class="text-xs text-zinc-400">Masukkan password baru untuk akun Anda. Minimal 6 karakter.</p>
      </div>

      <div id="rp-error-box" class="hidden p-3 rounded-lg bg-red-950/50 border border-red-500/40 text-red-300 text-xs flex items-center gap-2">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span id="rp-error-msg">Terjadi kesalahan.</span>
      </div>

      <div id="rp-success-box" class="hidden p-3 rounded-lg bg-emerald-950/50 border border-emerald-500/40 text-emerald-300 text-xs flex items-center gap-2">
        <i class="fa-solid fa-circle-check"></i>
        <span id="rp-success-msg">Password berhasil direset! Mengalihkan ke halaman masuk...</span>
      </div>

      <form onsubmit="handleReset(event)" class="space-y-4 text-xs">
        <div class="space-y-1.5">
          <label class="text-zinc-300 font-medium block">Username atau Email</label>
          <input type="text" id="rp-identifier" value="{{ $identifier }}" placeholder="Username atau email akun"
            class="w-full bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2.5 text-white focus:outline-none focus:border-accent-500">
        </div>

        <div class="space-y-1.5">
          <label class="text-zinc-300 font-medium block">Password Baru</label>
          <input type="password" id="rp-password" placeholder="Minimal 6 karakter"
            class="w-full bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2.5 text-white focus:outline-none focus:border-accent-500">
        </div>

        <div class="space-y-1.5">
          <label class="text-zinc-300 font-medium block">Ulangi Password Baru</label>
          <input type="password" id="rp-password-confirm" placeholder="Ketik ulang password baru"
            class="w-full bg-surface-inner border border-surface-border rounded-lg px-3.5 py-2.5 text-white focus:outline-none focus:border-accent-500">
        </div>

        <button type="submit" id="btn-rp-submit" class="w-full py-2.5 rounded-lg bg-accent-500 hover:bg-accent-400 text-zinc-950 font-bold text-xs tracking-wide transition-colors">
          Simpan Password Baru
        </button>
      </form>

      <div class="pt-3 border-t border-surface-border text-center text-xs text-zinc-400">
        <a href="{{ route('password.request') }}" class="text-accent-400 font-bold hover:underline">Minta tautan reset baru</a>
      </div>

    </div>
  </main>

  <script>
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const RESET_TOKEN = @json($token);

    function showResetError(msg) {
      document.getElementById('rp-error-msg').innerText = msg;
      document.getElementById('rp-error-box').classList.remove('hidden');
    }

    async function handleReset(e) {
      e.preventDefault();
      const identifier = document.getElementById('rp-identifier').value.trim();
      const password = document.getElementById('rp-password').value;
      const confirm = document.getElementById('rp-password-confirm').value;
      const btn = document.getElementById('btn-rp-submit');
      document.getElementById('rp-error-box').classList.add('hidden');

      if (!identifier) {
        showResetError('Username atau email wajib diisi.');
        return;
      }
      if (password.length < 6) {
        showResetError('Password baru minimal 6 karakter.');
        return;
      }
      if (password !== confirm) {
        showResetError('Konfirmasi password tidak cocok.');
        return;
      }

      btn.disabled = true;
      btn.innerText = 'Menyimpan...';

      try {
        const res = await fetch(@json(route('password.update')), {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
          },
          body: JSON.stringify({
            token: RESET_TOKEN,
            identifier: identifier,
            password: password,
            password_confirmation: confirm,
          }),
        });
        const data = await res.json();
        if (!res.ok) {
          const firstErr = data.errors ? Object.values(data.errors)[0][0] : data.message;
          showResetError(firstErr || 'Gagal mereset password.');
          return;
        }

        document.getElementById('rp-success-box').classList.remove('hidden');
        setTimeout(() => {
          window.location.href = data.redirect || @json(route('login'));
        }, 900);
      } catch (err) {
        showResetError('Terjadi kesalahan koneksi ke server.');
      } finally {
        btn.disabled = false;
        btn.innerText = 'Simpan Password Baru';
      }
    }
  </script>
</body>
</html>
