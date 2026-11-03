<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestLdapCommand extends Command
{
    protected $signature = 'test:ldap {username?} {password?}';
    protected $description = 'Test connection and authentication to LDAP YARSI';

    public function handle()
    {
        $host = env('LDAP_HOSTS', 'pdc.yarsi.ac.id');
        $port = (int) env('LDAP_PORT', 389);
        $baseDn = env('LDAP_BASE_DN', 'dc=yarsi,dc=ac,dc=id');
        $username = $this->argument('username') ?? env('LDAP_USERNAME', 'haikal.kamil');
        $password = $this->argument('password') ?? trim(env('LDAP_PASSWORD', '967042'));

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

        // 2. Cek ldap_connect
        $ldap = @ldap_connect($host, $port);
        if (!$ldap) {
            $this->error("ldap_connect gagal dibuat.");
            return 1;
        }

        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($ldap, LDAP_OPT_NETWORK_TIMEOUT, 5);

        // Active Directory dan OpenLDAP DN format variations
        $rawUser = str_contains($username, '@') ? explode('@', $username)[0] : $username;
        $bindUserFormats = [
            // UserPrincipalName / DOMAIN format (Active Directory)
            str_contains($username, '@') ? $username : $username . '@yarsi.ac.id',
            'YARSI\\' . $rawUser,
            $username,
            // Full DN formats (OpenLDAP / Standard LDAP)
            "uid=$rawUser,$baseDn",
            "cn=$rawUser,$baseDn",
            "uid=$rawUser,ou=People,$baseDn",
            "uid=$rawUser,ou=Users,$baseDn",
            "cn=$rawUser,ou=Users,$baseDn",
            "mail=$rawUser@yarsi.ac.id,$baseDn",
        ];

        $bindSuccess = false;
        foreach (array_unique($bindUserFormats) as $userAttempt) {
            $this->line("Mencoba bind dengan user format: <comment>$userAttempt</comment> ...");
            if (@ldap_bind($ldap, $userAttempt, $password)) {
                $this->info("BERHASIL! Bind sukses menggunakan format: $userAttempt");
                $bindSuccess = true;

                // Ambil data atribut pengguna
                $search = @ldap_search($ldap, "ou=Users,$baseDn", "(uid=$rawUser)");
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
                $this->warn("Gagal bind (" . ldap_error($ldap) . ")");
            }
        }

        if (!$bindSuccess) {
            $this->error("Semua percobaan bind gagal. Periksa username dan password.");
            return 1;
        }

        $this->info("Pengujian LDAP selesai dan sukses!");
        return 0;
    }
}

