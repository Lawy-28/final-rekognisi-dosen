<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestLdapCommand extends Command
{
    protected $signature = 'test:ldap {username?} {password?}';
    protected $description = 'Test connection and authentication to LDAP YARSI';

    public function handle()
    {
        $host = (string) config('ldap.host', env('LDAP_HOSTS', 'pdc.yarsi.ac.id'));
        $port = (int) config('ldap.port', env('LDAP_PORT', 389));
        $baseDn = (string) config('ldap.base_dn', env('LDAP_BASE_DN', 'dc=yarsi,dc=ac,dc=id'));
        $domain = (string) config('ldap.domain', env('LDAP_DOMAIN', 'yarsi.ac.id'));
        $useSsl = (bool) config('ldap.use_ssl', env('LDAP_USE_SSL', false));
        $useTls = (bool) config('ldap.use_tls', env('LDAP_USE_TLS', false));

        $username = $this->argument('username') ?? config('ldap.username', env('LDAP_USERNAME'));
        $password = $this->argument('password') ?? config('ldap.password', env('LDAP_PASSWORD'));

        if (empty($username)) {
            $username = $this->ask('Masukkan username/NPM LDAP');
        }

        if (empty($password)) {
            $password = $this->secret('Masukkan password LDAP');
        }

        if (empty($username) || empty($password)) {
            $this->error('Kredensial LDAP (username dan password) wajib diisi untuk pengujian.');
            return 1;
        }

        $this->info("Menghubungi LDAP Server: $host:$port ...");

        // 1. Cek port / socket
        $fp = @fsockopen($host, $port, $errno, $errstr, 5);
        if (!$fp) {
            $this->error("Gagal terhubung ke socket port $port di $host: ($errno) $errstr");
            $this->warn("Pastikan Anda terhubung ke jaringan internal kampus / VPN YARSI!");
            return 1;
        }
        fclose($fp);
        $this->info("Port $port terbuka dan dapat dijangkau.");

        // 2. Inisiasi koneksi LDAP
        $protocol = $useSsl ? 'ldaps://' : 'ldap://';
        $ldapUri = "{$protocol}{$host}:{$port}";
        $ldap = @ldap_connect($ldapUri);
        if (!$ldap) {
            $this->error("ldap_connect gagal dibuat.");
            return 1;
        }

        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($ldap, LDAP_OPT_NETWORK_TIMEOUT, 5);

        // Jika StartTLS diaktifkan (dan tidak menggunakan SSL direct)
        if ($useTls && !$useSsl) {
            if (!@ldap_start_tls($ldap)) {
                $this->error("StartTLS diaktifkan tetapi gagal diinisiasi: " . @ldap_error($ldap));
                $this->error("Koneksi dibatalkan untuk mencegah pengiriman kredensial tanpa enkripsi.");
                @ldap_unbind($ldap);
                return 1;
            }
            $this->info("StartTLS berhasil diinisiasi.");
        }

        // Sanitasi nilai input untuk DN dan filter
        $rawUser = str_contains($username, '@') ? explode('@', $username)[0] : $username;
        $userUpn = str_contains($username, '@') ? $username : $username . '@' . $domain;

        $escapedRawUserDn = function_exists('ldap_escape') ? ldap_escape($rawUser, '', LDAP_ESCAPE_DN) : addcslashes($rawUser, ',=+<>#;\"');
        $escapedUserUpnDn = function_exists('ldap_escape') ? ldap_escape($userUpn, '', LDAP_ESCAPE_DN) : addcslashes($userUpn, ',=+<>#;\"');

        $escapedRawUserFilter = function_exists('ldap_escape') ? ldap_escape($rawUser, '', LDAP_ESCAPE_FILTER) : addcslashes($rawUser, '\\*()\x00');
        $escapedUserUpnFilter = function_exists('ldap_escape') ? ldap_escape($userUpn, '', LDAP_ESCAPE_FILTER) : addcslashes($userUpn, '\\*()\x00');

        $bindUserFormats = [
            $userUpn,
            'YARSI\\' . $rawUser,
            $username,
            "uid={$escapedRawUserDn},{$baseDn}",
            "cn={$escapedRawUserDn},{$baseDn}",
            "uid={$escapedRawUserDn},ou=People,{$baseDn}",
            "uid={$escapedRawUserDn},ou=Users,{$baseDn}",
            "cn={$escapedRawUserDn},ou=Users,{$baseDn}",
            "mail={$escapedUserUpnDn},{$baseDn}",
        ];

        $bindSuccess = false;
        foreach (array_unique($bindUserFormats) as $userAttempt) {
            $this->line("Mencoba bind dengan user format: <comment>$userAttempt</comment> ...");
            if (@ldap_bind($ldap, $userAttempt, $password)) {
                $this->info("BERHASIL! Bind sukses menggunakan format: $userAttempt");
                $bindSuccess = true;

                // Ambil data atribut pengguna dengan filter yang telah disanitasi
                $searchFilter = "(|(sAMAccountName={$escapedRawUserFilter})(uid={$escapedRawUserFilter})(mail={$escapedUserUpnFilter}))";
                $search = @ldap_search($ldap, $baseDn, $searchFilter);
                if ($search) {
                    $entries = @ldap_get_entries($ldap, $search);
                    if ($entries && $entries['count'] > 0) {
                        $this->line("Atribut ditemukan untuk $rawUser:");
                        $entry = $entries[0];
                        foreach (['cn', 'mail', 'displayname', 'givenname', 'sn'] as $attr) {
                            if (isset($entry[$attr][0])) {
                                $this->line(" - $attr: " . $entry[$attr][0]);
                            }
                        }
                    }
                }
                break;
            } else {
                $this->warn("Gagal bind (" . @ldap_error($ldap) . ")");
            }
        }

        @ldap_unbind($ldap);

        if (!$bindSuccess) {
            $this->error("Semua percobaan bind gagal. Periksa username dan password.");
            return 1;
        }

        $this->info("Pengujian LDAP selesai dan sukses!");
        return 0;
    }
}
