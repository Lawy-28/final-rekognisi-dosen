<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Dosen;
use App\Services\LdapService;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /** Maksimal percobaan login gagal per kombinasi username/NPM + IP. */
    public const MAX_LOGIN_ATTEMPTS = 5;

    /** Lama jendela pembatasan dalam detik (3 menit). */
    public const LOGIN_DECAY_SECONDS = 180;

    /**
     * Kunci rate limit dari username/NPM + IP.
     * Username dinormalisasi (huruf kecil, tanpa domain kampus) agar
     * "user" dan "user@yarsi.ac.id" dihitung sebagai akun yang sama.
     */
    protected function throttleKey(string $input, ?string $ip): string
    {
        $identifier = Str::lower(trim($input));
        $domainSuffix = '@' . Str::lower(config('ldap.domain', 'yarsi.ac.id'));

        if (Str::endsWith($identifier, $domainSuffix)) {
            $identifier = Str::beforeLast($identifier, $domainSuffix);
        }

        return 'login:' . sha1($identifier) . '|' . $ip;
    }

    public function viewLogin()
    {
        return view('auth.login');
    }

    public function loginCheck(Request $request, LdapService $ldapService)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ], [
            'email.required' => 'Silakan masukkan username atau email Anda.',
            'password.required' => 'Silakan masukkan password Anda.',
        ]);

        $input = trim($request->input('email'));
        $password = (string) $request->input('password');
        $remember = $request->boolean('remember');

        // Rate limiting: diperiksa SEBELUM autentikasi lokal maupun LDAP,
        // sehingga percobaan yang melebihi batas tidak pernah menghubungi LDAP.
        $throttleKey = $this->throttleKey($input, $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            SecurityAuditService::logLoginFailed($request, $input, 'rate_limit_exceeded');

            return response()->json([
                'message' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam beberapa menit.',
            ], 429)->header('Retry-After', RateLimiter::availableIn($throttleKey));
        }

        // Siapkan kandidat email untuk pencarian di database lokal
        $isEmail = filter_var($input, FILTER_VALIDATE_EMAIL);
        $campusDomain = config('ldap.domain', 'yarsi.ac.id');
        $candidateEmails = [$input];
        if (!$isEmail) {
            $candidateEmails[] = $input . '@' . $campusDomain;
            $candidateEmails[] = $input . '@students.' . $campusDomain;
        }

        $user = null;
        $isLdapUnavailable = false;

        // Cari apakah akun sudah terdaftar di database
        $existingUser = User::whereIn('email', array_unique($candidateEmails))->first();
        if (!$existingUser && !$isEmail) {
            $existingUser = User::where('email', 'like', $input . '@%')->first();
        }

        if ($existingUser) {
            if ($existingUser->auth_provider === 'local') {
                // 1. AKUN LOKAL: Hanya boleh menggunakan autentikasi lokal.
                // Jika password lokal salah, akun lokal TIDAK PERNAH dikirim ke LDAP.
                if (Auth::attempt(['email' => $existingUser->email, 'password' => $password], $remember)) {
                    $user = Auth::user();
                }
            } elseif ($existingUser->auth_provider === 'ldap') {
                // 2. AKUN LDAP: Wajib diverifikasi langsung melalui LDAP.
                if (!$ldapService->isAvailable()) {
                    $isLdapUnavailable = true;
                } else {
                    $ldapData = $ldapService->authenticate($input, $password);

                    if ($ldapData) {
                        $user = $existingUser;

                        // Pastikan record profil dosen ada jika role adalah dosen, penanggung_jawab, atau tendik
                        if (in_array($user->role, ['dosen', 'penanggung_jawab', 'tendik'], true) && !$user->dosen) {
                            $rawLdapName = $ldapData['name'] ?? $ldapData['username'] ?? 'Dosen';
                            $safeLdapName = is_string($rawLdapName) ? trim($rawLdapName) : 'Dosen';
                            if ($safeLdapName === '') {
                                $safeLdapName = is_string($ldapData['username'] ?? null) && trim($ldapData['username']) !== ''
                                    ? trim($ldapData['username'])
                                    : 'Dosen';
                            }
                            $safeLdapName = mb_substr($safeLdapName, 0, 255);

                            Dosen::create([
                                'user_id' => $user->id,
                                'nama_lengkap' => $safeLdapName,
                                'foto_profile' => 'storage/images/profiles/profile.jpeg',
                            ]);
                        }

                        // PENTING: Password LDAP TIDAK BOLEH disimpan maupun diupdate ke database!
                        Auth::login($user, $remember);
                    } elseif ($ldapService->getLastErrorType() === LdapService::ERROR_UNAVAILABLE) {
                        $isLdapUnavailable = true;
                    }
                }
            }
        } else {
            // 3. Akun belum ada di database: Coba autentikasi via LDAP (First-time LDAP Login)
            if (!$ldapService->isAvailable()) {
                $isLdapUnavailable = true;
            } else {
                $ldapData = $ldapService->authenticate($input, $password);

                if ($ldapData) {
                    $email = strtolower($ldapData['email']);
                    $user = User::where('email', $email)->first();

                    if (!$user) {
                        // Daftarkan pengguna baru dengan auth_provider 'ldap'
                        // Gunakan kredensial acak yang aman untuk users.password, BUKAN password LDAP
                        $user = new User();
                        $user->email = $email;
                        $user->password = Hash::make(Str::random(40));
                        $user->role = 'dosen';
                        $user->auth_provider = 'ldap';
                        $user->save();

                        $rawLdapName = $ldapData['name'] ?? $ldapData['username'] ?? 'Dosen';
                        $safeLdapName = is_string($rawLdapName) ? trim($rawLdapName) : 'Dosen';
                        if ($safeLdapName === '') {
                            $safeLdapName = is_string($ldapData['username'] ?? null) && trim($ldapData['username']) !== ''
                                ? trim($ldapData['username'])
                                : 'Dosen';
                        }
                        $safeLdapName = mb_substr($safeLdapName, 0, 255);

                        Dosen::create([
                            'user_id' => $user->id,
                            'nama_lengkap' => $safeLdapName,
                            'foto_profile' => 'storage/images/profiles/profile.jpeg',
                        ]);

                        Auth::login($user, $remember);
                    } elseif ($user->auth_provider === 'ldap') {
                        Auth::login($user, $remember);
                    } else {
                        // Jika akun di DB adalah lokal, jangan izinkan login lewat penemuan LDAP
                        $user = null;
                    }
                } elseif ($ldapService->getLastErrorType() === LdapService::ERROR_UNAVAILABLE) {
                    $isLdapUnavailable = true;
                }
            }
        }

        // Jika server LDAP mengalami gangguan / tidak dapat dijangkau
        if ($isLdapUnavailable) {
            return response()->json([
                'message' => 'Sistem sedang mengalami gangguan. Silakan coba beberapa saat lagi.',
            ], 503);
        }

        // Jika kredensial salah (Username atau password salah)
        if (!$user) {
            // Catat kegagalan untuk kombinasi username/NPM + IP (berlaku 3 menit)
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);
            SecurityAuditService::logLoginFailed($request, $input, 'invalid_credentials');

            return response()->json([
                'message' => 'Username atau password salah.',
                'errors' => [
                    'email' => ['Username atau password salah.']
                ]
            ], 422);
        }

        // Login berhasil: reset penghitung kegagalan untuk kombinasi ini
        RateLimiter::clear($throttleKey);
        SecurityAuditService::logLoginSuccess($request, $user, $input);

        $request->session()->regenerate();
        $request->session()->put('login_time', now()->timestamp);
        $request->session()->put('active_mode', 'admin');

        if ($user->needsAutoInteractiveTutorial()) {
            $request->session()->put('auto_interactive_tutorial_pending', true);
        } else {
            $request->session()->forget('auto_interactive_tutorial_pending');
        }
        $request->session()->forget(User::ONBOARDING_SESSION_MARKER);

        // Session Limit (Single Active Session):
        // Simpan ID sesi aktif terbaru dan putuskan sesi lain di browser/perangkat berbeda.
        $currentSessionId = $request->session()->getId();
        Cache::forever('active_session_user_' . $user->id, $currentSessionId);

        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        return response()->json([
            'msg' => 'Login berhasil.',
            'user' => $user,
        ], 200);
    }

    public function sessionStatus(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'active' => false,
                'reason' => 'logged_in_elsewhere',
                'message' => 'Sesi Anda telah berakhir karena akun ini login di perangkat atau browser lain.',
            ], 401);
        }

        return response()->json([
            'active' => true,
        ], 200);
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        $userId = $user?->id;
        $currentSessionId = $request->session()->getId();

        SecurityAuditService::logLogout($request, $user);

        if ($userId && Cache::get('active_session_user_' . $userId) === $currentSessionId) {
            Cache::forget('active_session_user_' . $userId);
        }

        $request->session()->forget('auto_interactive_tutorial_pending');
        $request->session()->forget(User::ONBOARDING_SESSION_MARKER);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing.page')->with('msg', 'Anda Telah Berhasil Logout');
    }
}
