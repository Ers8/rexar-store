<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $redirect = $request->query('redirect');

        if ($user) {
            if ($redirect === 'admin' && $user->isAdminOrOwner()) {
                return redirect()->route('admin.index');
            }
            if ($redirect !== 'admin') {
                return redirect()->route($user->isAdminOrOwner() ? 'admin.index' : 'home');
            }
        }

        return view('auth.login', [
            'redirectParam' => $redirect,
        ]);
    }

    public function login(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
            'redirect' => ['nullable', 'string'],
        ]);

        $loginKey = strtolower(trim($data['username']));
        $user = User::whereRaw('LOWER(username) = ?', [$loginKey])
            ->orWhereRaw('LOWER(email) = ?', [$loginKey])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Username atau password salah. Silakan coba lagi.'], 422);
            }

            return back()->withErrors(['username' => 'Username atau password salah.'])->withInput();
        }

        if (($data['redirect'] ?? null) === 'admin' && ! $user->isAdminOrOwner()) {
            $msg = 'Akun ini bukan admin. Gunakan akun owner / owner123 atau admin / admin123.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 403);
            }

            return back()->withErrors(['username' => $msg])->withInput();
        }

        Auth::login($user, (bool) ($data['remember'] ?? true));
        $request->session()->regenerate();

        $target = $user->isAdminOrOwner() ? route('admin.index') : route('home');

        if ($user->isAdminOrOwner()) {
            ActivityLog::record($user->name, 'Login Panel Admin', "{$user->username} ({$user->role}) masuk ke sistem.", 'info');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'user' => $this->serializeUser($user),
                'redirect' => $target,
            ]);
        }

        return redirect()->intended($target);
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('home');
        }

        return view('auth.register');
    }

    public function register(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:40', 'unique:users,username'],
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'username.unique' => 'Username sudah terdaftar, gunakan username lain.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip, dan underscore.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'username' => strtolower(trim($data['username'])),
            'phone' => trim($data['phone']),
            'role' => 'MEMBER',
            'provider' => 'local',
            'password' => Hash::make($data['password']),
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json([
                'user' => $this->serializeUser($user),
                'redirect' => route('home'),
            ], 201);
        }

        return redirect()->route('home');
    }

    public function googleDemo(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:120'],
        ]);

        $email = strtolower(trim($data['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            $base = Str::slug(Str::before($email, '@'), '_');
            $username = $base ?: 'member';
            $suffix = 1;
            while (User::where('username', $username)->exists()) {
                $username = $base . '_' . $suffix++;
            }

            $user = User::create([
                'name' => trim($data['name']),
                'username' => $username,
                'email' => $email,
                'role' => 'MEMBER',
                'provider' => 'google',
                'password' => Hash::make(Str::random(24)),
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json([
            'user' => $this->serializeUser($user),
            'redirect' => $user->isAdminOrOwner() ? route('admin.index') : route('home'),
        ]);
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Logout berhasil.', 'redirect' => route('login')]);
        }

        return redirect()->route('login');
    }

    // ================= MEMBER ACCOUNT =================

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required', 'string', 'alpha_dash', 'min:3', 'max:40',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'nullable', 'email', 'max:120',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'min:9', 'max:20'],
        ], [
            'username.unique' => 'Username sudah dipakai akun lain.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip, dan underscore.',
            'email.unique' => 'Email sudah dipakai akun lain.',
        ]);

        $user->update([
            'name' => trim($data['name']),
            'username' => strtolower(trim($data['username'])),
            'email' => ! empty($data['email']) ? strtolower(trim($data['email'])) : null,
            'phone' => ! empty($data['phone']) ? $this->normalizePhone($data['phone']) : null,
        ]);

        ActivityLog::record($user->name, 'Ubah Profil Member', "{$user->username} memperbarui data akun.", 'info');

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => $this->serializeUser($user->fresh()),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['nullable', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 6 karakter.',
        ]);

        // Akun Google dibuat dengan password acak, jadi member yang belum
        // pernah punya password boleh langsung menetapkan password baru.
        if ($user->provider !== 'google') {
            if (empty($data['current_password']) || ! Hash::check($data['current_password'], $user->password)) {
                return response()->json([
                    'message' => 'Password saat ini salah.',
                    'errors' => ['current_password' => ['Password saat ini salah.']],
                ], 422);
            }
        }

        $user->update([
            'password' => $data['password'],
            'provider' => $user->provider === 'google' ? 'google' : 'local',
        ]);

        ActivityLog::record($user->name, 'Ganti Password Member', "{$user->username} mengganti password akun.", 'info');

        return response()->json([
            'message' => 'Password berhasil diganti.',
        ]);
    }

    // ================= FORGOT / RESET PASSWORD =================

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
        ], [
            'identifier.required' => 'Masukkan username atau email akun Anda.',
        ]);

        $key = strtolower(trim($data['identifier']));
        $user = User::whereRaw('LOWER(username) = ?', [$key])
            ->orWhereRaw('LOWER(email) = ?', [$key])
            ->first();

        $genericMessage = 'Jika akun ditemukan, link reset password sudah dibuat. Silakan cek halaman ini / log server.';
        $payload = ['message' => $genericMessage];

        if ($user) {
            $token = Str::random(64);
            $resetKey = $user->username;

            DB::table('password_reset_tokens')->where('email', $resetKey)->delete();
            DB::table('password_reset_tokens')->insert([
                'email' => $resetKey,
                'token' => Hash::make($token),
                'created_at' => now(),
            ]);

            $resetUrl = route('password.reset', [
                'token' => $token,
                'user' => $user->username,
            ]);

            Log::info("Password reset link untuk {$user->username}: {$resetUrl}");

            // Pada lingkungan lokal/demo, tautan ditampilkan agar alur bisa
            // dicoba tanpa konfigurasi SMTP. Di produksi tidak pernah dikirim.
            if (app()->environment(['local', 'testing']) || config('app.debug')) {
                $payload['reset_url'] = $resetUrl;
                ActivityLog::record($user->name, 'Minta Reset Password', "Tautan reset dibuat untuk {$user->username}.", 'info');
            }
        }

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return back()->with('status', $genericMessage);
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'identifier' => (string) $request->query('user', ''),
        ]);
    }

    public function resetPassword(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'identifier' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'identifier.required' => 'Username atau email wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $key = strtolower(trim($data['identifier']));
        $user = User::whereRaw('LOWER(username) = ?', [$key])
            ->orWhereRaw('LOWER(email) = ?', [$key])
            ->first();

        $invalid = fn () => response()->json([
            'message' => 'Tautan reset password tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
        ], 422);

        if (! $user) {
            return $invalid();
        }

        $record = DB::table('password_reset_tokens')->where('email', $user->username)->first();
        if (! $record || ! Hash::check($data['token'], $record->token)) {
            return $invalid();
        }

        if ($record->created_at && \Illuminate\Support\Carbon::parse($record->created_at)->lt(now()->subMinutes(60))) {
            DB::table('password_reset_tokens')->where('email', $user->username)->delete();

            return $invalid();
        }

        $user->update(['password' => $data['password']]);
        DB::table('password_reset_tokens')->where('email', $user->username)->delete();

        ActivityLog::record($user->name, 'Reset Password', "Password akun {$user->username} berhasil direset.", 'info');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Password berhasil direset! Silakan masuk dengan password baru.',
                'redirect' => route('login'),
            ]);
        }

        return redirect()->route('login')->with('status', 'Password berhasil direset! Silakan masuk.');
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

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'provider' => $user->provider,
        ];
    }
}
