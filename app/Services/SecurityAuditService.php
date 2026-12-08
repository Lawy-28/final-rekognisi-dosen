<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SecurityAuditService
{
    /**
     * Menyamarkan identifier (NPM / NIP / Email / Username) untuk kepatuhan privasi log keamanan.
     * Contoh:
     * - "1402021001"     -> "14020*****"
     * - "user@yarsi.ac.id" -> "us***@yarsi.ac.id"
     * - "198501012010121001" -> "19850*************"
     */
    public static function maskIdentifier(?string $identifier): string
    {
        if ($identifier === null || trim($identifier) === '') {
            return '-';
        }

        $identifier = trim($identifier);

        // Jika berupa format email
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL) || str_contains($identifier, '@')) {
            $parts = explode('@', $identifier, 2);
            $username = $parts[0];
            $domain = $parts[1] ?? '';

            $len = strlen($username);
            if ($len <= 2) {
                $maskedUser = substr($username, 0, 1) . '*';
            } else {
                $maskedUser = substr($username, 0, 2) . str_repeat('*', max(3, $len - 2));
            }

            return $maskedUser . '@' . $domain;
        }

        // Jika berupa teks/angka (misal NIP atau NPM mahasiswa)
        $len = strlen($identifier);
        if ($len <= 3) {
            return substr($identifier, 0, 1) . str_repeat('*', max(1, $len - 1));
        }

        // Tampilkan 5 karakter pertama (untuk mengenali angkatan/prodi pada NPM/NIP), sisanya disamarkan
        $visibleCount = min(5, (int) ceil($len / 2));
        return substr($identifier, 0, $visibleCount) . str_repeat('*', $len - $visibleCount);
    }

    /**
     * Catat log event keamanan: login_berhasil
     */
    public static function logLoginSuccess(Request $request, User $user, string $identifier): void
    {
        Log::info('SECURITY_AUDIT: login_berhasil', [
            'timestamp'  => now()->toIso8601String(),
            'event'      => 'login_berhasil',
            'ip'         => $request->ip(),
            'identifier' => self::maskIdentifier($identifier),
            'user_id'    => $user->id,
            'role'       => $user->role,
            'action'     => 'LOGIN',
            'status'     => 'SUCCESS',
        ]);
    }

    /**
     * Catat log event keamanan: login_gagal
     */
    public static function logLoginFailed(Request $request, string $identifier, string $reason = 'invalid_credentials'): void
    {
        Log::warning('SECURITY_AUDIT: login_gagal', [
            'timestamp'  => now()->toIso8601String(),
            'event'      => 'login_gagal',
            'ip'         => $request->ip(),
            'identifier' => self::maskIdentifier($identifier),
            'action'     => 'LOGIN',
            'status'     => 'FAILED',
            'reason'     => $reason,
        ]);
    }

    /**
     * Catat log event keamanan: logout
     */
    public static function logLogout(Request $request, ?User $user): void
    {
        Log::info('SECURITY_AUDIT: logout', [
            'timestamp'  => now()->toIso8601String(),
            'event'      => 'logout',
            'ip'         => $request->ip(),
            'user_id'    => $user?->id,
            'identifier' => self::maskIdentifier($user?->email),
            'action'     => 'LOGOUT',
            'status'     => 'SUCCESS',
        ]);
    }

    /**
     * Catat log event keamanan: akses_ditolak (403 Forbidden)
     */
    public static function logAccessDenied(Request $request, ?User $user, array $requiredRoles = []): void
    {
        Log::warning('SECURITY_AUDIT: akses_ditolak', [
            'timestamp'      => now()->toIso8601String(),
            'event'          => 'akses_ditolak',
            'ip'             => $request->ip(),
            'user_id'        => $user?->id,
            'identifier'     => self::maskIdentifier($user?->email),
            'current_role'   => $user?->role ?? 'guest',
            'required_roles' => $requiredRoles,
            'url'            => $request->fullUrl(),
            'action'         => 'ACCESS_DENIED',
            'status'         => 403,
        ]);
    }

    /**
     * Catat log event keamanan: perpindahan mode akses (Admin <-> Super Admin)
     */
    public static function logModeSwitch(Request $request, User $user, string $fromMode, string $toMode): void
    {
        Log::info('SECURITY_AUDIT: mode_switch', [
            'timestamp'  => now()->toIso8601String(),
            'event'      => 'mode_switch',
            'ip'         => $request->ip(),
            'user_id'    => $user->id,
            'identifier' => self::maskIdentifier($user->email),
            'role'       => $user->role,
            'from_mode'  => $fromMode,
            'to_mode'    => $toMode,
            'action'     => 'SWITCH_MODE',
            'status'     => 'SUCCESS',
        ]);
    }

    /**
     * Catat log event keamanan: perubahan_peran
     */
    public static function logRoleChange(Request $request, User $admin, User $targetUser, string $oldRole, string $newRole): void
    {
        Log::info('SECURITY_AUDIT: perubahan_peran', [
            'timestamp'         => now()->toIso8601String(),
            'event'             => 'perubahan_peran',
            'ip'                => $request->ip(),
            'admin_id'          => $admin->id,
            'admin_identifier'  => self::maskIdentifier($admin->email),
            'target_user_id'    => $targetUser->id,
            'target_identifier' => self::maskIdentifier($targetUser->email),
            'old_role'          => $oldRole,
            'new_role'          => $newRole,
            'action'            => 'ROLE_CHANGE',
            'status'            => 'SUCCESS',
        ]);
    }

    /**
     * Catat log event keamanan: input_rekognisi_oleh_tendik
     */
    public static function logTendikInput(Request $request, User $user, string $jenisRekognisi, int $dosenId, int $recordId): void
    {
        Log::info('SECURITY_AUDIT: input_rekognisi_oleh_tendik', [
            'timestamp'      => now()->toIso8601String(),
            'event'          => 'input_rekognisi_oleh_tendik',
            'ip'             => $request->ip(),
            'tendik_user_id' => $user->id,
            'tendik_email'   => self::maskIdentifier($user->email),
            'dosen_id'       => $dosenId,
            'jenis'          => $jenisRekognisi,
            'record_id'      => $recordId,
            'action'         => 'INPUT_ON_BEHALF',
            'status'         => 'SUCCESS',
        ]);
    }

    /**
     * Catat log event keamanan: akses_data_kepegawaian (tanpa mencatat nilai NIK/PII sensitif)
     */
    public static function logKepegawaianAccess(Request $request, User $user, string $action, ?int $targetDosenId = null): void
    {
        Log::info('SECURITY_AUDIT: akses_data_kepegawaian', [
            'timestamp'       => now()->toIso8601String(),
            'event'           => 'akses_data_kepegawaian',
            'ip'              => $request->ip(),
            'user_id'         => $user->id,
            'identifier'      => self::maskIdentifier($user->email),
            'role'            => $user->role,
            'target_dosen_id' => $targetDosenId,
            'action'          => $action,
            'status'          => 'SUCCESS',
        ]);
    }
}
