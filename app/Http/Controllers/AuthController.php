<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Dosen;
use App\Services\LdapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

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
            return response()->json([
                'message' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam beberapa menit.',
            ], 429)->header('Retry-After', RateLimiter::availableIn($throttleKey));
        }

        // Siapkan kandidat email (jika user menginput username tanpa @yarsi.ac.id)
        $isEmail = filter_var($input, FILTER_VALIDATE_EMAIL);
        $candidateEmails = [$input];
        if (!$isEmail) {
            $candidateEmails[] = $input . '@' . config('ldap.domain', 'yarsi.ac.id');
        }

        $user = null;

        // 1. Coba autentikasi menggunakan database lokal terlebih dahulu
        foreach (array_unique($candidateEmails) as $candEmail) {
            if (Auth::attempt(['email' => $candEmail, 'password' => $password], $remember)) {
                $user = Auth::user();
                break;
            }
        }

        // 2. Jika autentikasi lokal tidak cocok, coba autentikasi via LDAP YARSI
        if (!$user) {
            $ldapData = $ldapService->authenticate($input, $password);

            if ($ldapData) {
                $email = $ldapData['email'];
                $user = User::where('email', $email)->first();

                if (!$user) {
                    // Daftarkan pengguna baru secara otomatis dengan role dosen
                    $user = User::create([
                        'email' => $email,
                        'password' => Hash::make($password),
                        'role' => 'dosen',
                    ]);

                    Dosen::create([
                        'user_id' => $user->id,
                        'nama_lengkap' => $ldapData['name'] ?? $ldapData['username'],
                        'foto_profile' => 'storage/images/profiles/profile.jpeg',
                    ]);
                } else {
                    // Sinkronkan password hash lokal dengan password LDAP terbaru
                    $user->update([
                        'password' => Hash::make($password),
                    ]);

                    // Pastikan record profil dosen ada jika role adalah dosen
                    if ($user->role === 'dosen' && !$user->dosen) {
                        Dosen::create([
                            'user_id' => $user->id,
                            'nama_lengkap' => $ldapData['name'] ?? $ldapData['username'],
                            'foto_profile' => 'storage/images/profiles/profile.jpeg',
                        ]);
                    }
                }

                Auth::login($user, $remember);
            }
        }

        if (!$user) {
            // Catat kegagalan untuk kombinasi username/NPM + IP (berlaku 3 menit)
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

            return response()->json([
                'message' => 'Username atau password yang Anda masukkan salah. Silakan periksa kembali.',
                'errors' => [
                    'email' => ['Username atau password yang Anda masukkan salah. Silakan periksa kembali.']
                ]
            ], 422);
        }

        // Login berhasil: reset penghitung kegagalan untuk kombinasi ini
        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        return response()->json([
            'msg' => 'Login berhasil.',
            'user' => $user,
        ], 200);
    }

    public function logout(Request $request)
    {

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('msg', 'Anda Telah Berhasil Logout');
    }
}
