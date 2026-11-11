<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Dosen;
use App\Services\LdapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{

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
            return response()->json([
                'message' => 'Username atau password yang Anda masukkan salah. Silakan periksa kembali.',
                'errors' => [
                    'email' => ['Username atau password yang Anda masukkan salah. Silakan periksa kembali.']
                ]
            ], 422);
        }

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
