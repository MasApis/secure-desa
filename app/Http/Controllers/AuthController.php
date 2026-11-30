<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Dummy hash bcrypt cost 12 (sama dengan produksi). Hash::check terhadap
     * nilai ini menjaga waktu respons saat username tidak ditemukan.
     * Jangan diganti dengan Hash::make() per request: itu menambah ~300 ms
     * dan justru membalik selisih waktunya.
     */
    private const DUMMY_HASH = '$2y$12$8gKlnpphO86yoPb21R5wrulbCGcI1.hTONDCVJLpSaJjIk9Ok521C';

    /**
     * Menampilkan halaman login.
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Memproses login pengguna.
     */
    public function login(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Validasi input login
        |--------------------------------------------------------------------------
        */

        $credentials = $request->validate(
            [
                'username' => ['required', 'string', 'max:50'],
                'password' => ['required', 'string', 'max:255'],
            ],
            [
                'username.required' => 'Username wajib diisi.',
                'password.required' => 'Password wajib diisi.',
            ]
        );

        $username = $credentials['username'];

        /*
        |--------------------------------------------------------------------------
        | 2. Membuat key Rate Limiter
        |--------------------------------------------------------------------------
        |
        | Key dibuat berdasarkan username + IP address.
        |
        | Contoh:
        | username|127.0.0.1
        |
        */

        $key = Str::transliterate(
            Str::lower($username) . '|' . $request->ip()
        );

        /*
        |--------------------------------------------------------------------------
        | 3. Periksa Rate Limiter
        |--------------------------------------------------------------------------
        |
        | Maksimal 5 percobaan login dalam 60 detik.
        |
        */

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            // Satu baris LOGIN_BLOCKED per jendela throttle; tanpa guard ini
            // guest bisa membanjiri audit_logs (25 request -> 21 baris).
            if (Cache::add('login-block-log:'.$key, 1, $seconds)) {
                AuditLog::create([
                    'user_id' => null,
                    'action' => 'LOGIN_BLOCKED',
                    'module' => 'AUTH',
                    'description' =>
                        "Login diblokir sementara untuk username: {$username}. " .
                        "Sisa waktu={$seconds} detik.",
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' =>
                        "Terlalu banyak percobaan login. " .
                        "Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Cari user berdasarkan username
        |--------------------------------------------------------------------------
        */

        $user = User::where('username', $username)->first();

        /*
        |--------------------------------------------------------------------------
        | 5. Username tidak ditemukan / password salah
        |--------------------------------------------------------------------------
        |
        | Hash::check selalu dijalankan, termasuk saat user tidak ada, memakai
        | dummy hash. Tanpa ini selisih waktu ~300 ms membocorkan username valid.
        |
        */

        $passwordOk = Hash::check(
            $credentials['password'],
            $user?->password ?? self::DUMMY_HASH
        );

        if (!$user || !$passwordOk) {
            /*
            |--------------------------------------------------------------------------
            | Tambahkan counter Rate Limiter
            |--------------------------------------------------------------------------
            */

            RateLimiter::hit($key, 60);

            /*
            |--------------------------------------------------------------------------
            | Ambil jumlah percobaan setelah ditambah
            |--------------------------------------------------------------------------
            */

            $attempts = RateLimiter::attempts($key);

            /*
            |--------------------------------------------------------------------------
            | Cek apakah sudah mencapai batas
            |--------------------------------------------------------------------------
            */

            if (RateLimiter::tooManyAttempts($key, 5)) {
                $seconds = RateLimiter::availableIn($key);

                // Satu baris LOGIN_BLOCKED per jendela throttle; tanpa guard ini
                // guest bisa membanjiri audit_logs (25 request -> 21 baris).
                if (Cache::add('login-block-log:'.$key, 1, $seconds)) {
                    AuditLog::create([
                        'user_id' => $user?->id,
                        'action' => 'LOGIN_BLOCKED',
                        'module' => 'AUTH',
                        'description' =>
                            "Login diblokir karena terlalu banyak percobaan. " .
                            "Username={$username} | " .
                            "Attempts={$attempts} | " .
                            "Sisa waktu={$seconds} detik.",
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ]);
                }
                return back()
                    ->withInput($request->only('username'))
                    ->withErrors([
                        'username' =>
                            "Terlalu banyak percobaan login. " .
                            "Silakan coba lagi dalam {$seconds} detik.",
                    ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Login gagal tetapi belum mencapai batas
            |--------------------------------------------------------------------------
            */

            AuditLog::create([
                'user_id' => $user?->id,
                'action' => 'LOGIN_FAILED',
                'module' => 'AUTH',
                'description' =>
                    "Percobaan login gagal untuk username: {$username}. " .
                    "Percobaan ke-{$attempts}.",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' =>
                        'Username atau password tidak sesuai.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 6. Periksa status akun
        |--------------------------------------------------------------------------
        */

        if ($user->status !== 'active') {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'LOGIN_BLOCKED',
                'module' => 'AUTH',
                'description' =>
                    'Percobaan login menggunakan akun yang tidak aktif.',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' =>
                        'Akun Anda tidak aktif atau telah diblokir.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 7. Login berhasil
        |--------------------------------------------------------------------------
        |
        | Counter Rate Limiter dihapus karena login berhasil.
        |
        */

        RateLimiter::clear($key);

        Auth::login($user);

        /*
        |--------------------------------------------------------------------------
        | 8. Regenerasi session
        |--------------------------------------------------------------------------
        |
        | Mencegah session fixation.
        |
        */

        $request->session()->regenerate();

        /*
        |--------------------------------------------------------------------------
        | 9. Update waktu login terakhir
        |--------------------------------------------------------------------------
        */

        $user->update([
            'last_login_at' => now(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | 10. Catat login berhasil
        |--------------------------------------------------------------------------
        */

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'LOGIN_SUCCESS',
            'module' => 'AUTH',
            'description' =>
                'Pengguna berhasil login ke sistem.',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | 11. Redirect ke dashboard
        |--------------------------------------------------------------------------
        */

        return redirect()->route('dashboard');
    }

    /**
     * Logout pengguna.
     */
    public function logout(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Ambil user yang sedang login
        |--------------------------------------------------------------------------
        */

        $user = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | 2. Catat aktivitas logout
        |--------------------------------------------------------------------------
        */

        if ($user) {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'LOGOUT',
                'module' => 'AUTH',
                'description' =>
                    'Pengguna keluar dari sistem.',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Logout
        |--------------------------------------------------------------------------
        */

        Auth::logout();

        /*
        |--------------------------------------------------------------------------
        | 4. Hancurkan session
        |--------------------------------------------------------------------------
        */

        $request->session()->invalidate();

        /*
        |--------------------------------------------------------------------------
        | 5. Regenerasi CSRF token
        |--------------------------------------------------------------------------
        */

        $request->session()->regenerateToken();

        /*
        |--------------------------------------------------------------------------
        | 6. Kembali ke halaman login
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('login')
            ->with(
                'success',
                'Anda telah berhasil keluar dari sistem.'
            );
    }
}