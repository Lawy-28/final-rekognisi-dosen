<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class AuditLdapAccountsCommand extends Command
{
    protected $signature = 'auth:audit-accounts {--apply : Terapkan perubahan klasifikasi hanya untuk pemetaan akun yang terverifikasi}';
    protected $description = 'Audit klasifikasi akun lokal vs LDAP untuk memastikan integritas akun lama';

    public function handle()
    {
        $this->info("=== AUDIT KLASIFIKASI AKUN LOKAL VS LDAP ===");

        $users = User::all();

        $adminCount = 0;
        $localDummyCount = 0;
        $campusReviewAccounts = [];
        $ldapCount = 0;

        foreach ($users as $user) {
            $email = strtolower($user->email);

            if ($user->role === 'admin') {
                $adminCount++;
                continue;
            }

            if (str_ends_with($email, '@example.test')) {
                $localDummyCount++;
                continue;
            }

            if ($user->auth_provider === 'ldap') {
                $ldapCount++;
                continue;
            }

            // Akun dengan domain kampus yang masih bertipe 'local'
            if (str_ends_with($email, '@yarsi.ac.id') || str_ends_with($email, '@students.yarsi.ac.id')) {
                $domainPart = explode('@', $email)[1] ?? 'unknown';
                $campusReviewAccounts[] = [
                    'id' => $user->id,
                    'domain' => '@' . $domainPart,
                    'role' => $user->role,
                    'current_provider' => $user->auth_provider,
                    'status' => 'Perlu Verifikasi Admin Kampus',
                ];
            }
        }

        $this->line("1. Akun Admin Lokal terverifikasi: <comment>{$adminCount}</comment>");
        $this->line("2. Akun Dummy Pengujian (@example.test): <comment>{$localDummyCount}</comment>");
        $this->line("3. Akun Terklasifikasi LDAP ('ldap'): <comment>{$ldapCount}</comment>");
        $this->line("4. Akun Kampus yang Perlu Ditinjau: <comment>" . count($campusReviewAccounts) . "</comment>");

        if (!empty($campusReviewAccounts)) {
            $this->newLine();
            $this->warn("Daftar akun berdomain kampus yang saat ini masih berstatus 'local':");
            $this->table(
                ['User ID', 'Domain', 'Role', 'Provider Saat Ini', 'Status Verifikasi'],
                $campusReviewAccounts
            );

            $this->newLine();
            $this->line("<info>Catatan Keamanan:</info>");
            $this->line("- Akun di atas TIDAK diubah secara otomatis demi mencegah terkuncinya akun pengguna jika belum terdaftar di LDAP kampus.");
            $this->line("- Perubahan auth_provider ke 'ldap' hanya boleh dilakukan setelah administrator kampus mengonfirmasi bahwa akun bersangkutan valid di server direktori LDAP.");
        } else {
            $this->info("Semua akun telah terklasifikasi dengan benar.");
        }

        return 0;
    }
}

