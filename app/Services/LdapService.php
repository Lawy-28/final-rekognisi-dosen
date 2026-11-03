<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class LdapService
{
    protected string $host;
    protected int $port;
    protected string $baseDn;
    protected int $timeout;
    protected bool $useTls;
    protected bool $enabled;
    protected string $domain;

    public function __construct()
    {
        $this->enabled = (bool) config('ldap.enabled', true);
        $this->host = (string) config('ldap.host', 'pdc.yarsi.ac.id');
        $this->port = (int) config('ldap.port', 389);
        $this->baseDn = (string) config('ldap.base_dn', 'dc=yarsi,dc=ac,dc=id');
        $this->timeout = (int) config('ldap.timeout', 3);
        $this->useTls = (bool) config('ldap.use_tls', false);
        $this->domain = (string) config('ldap.domain', 'yarsi.ac.id');
    }

    /**
     * Memeriksa apakah ekstensi PHP LDAP aktif dan server LDAP dapat dijangkau.
     */
    public function isAvailable(): bool
    {
        if (!$this->enabled || !extension_loaded('ldap')) {
            return false;
        }

        $fp = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);
        if (!$fp) {
            if (config('ldap.logging', true)) {
                Log::info("LDAP server {$this->host}:{$this->port} tidak dapat dijangkau: ({$errno}) {$errstr}");
            }
            return false;
        }

        fclose($fp);
        return true;
    }

    /**
     * Autentikasi pengguna menggunakan kredensial LDAP YARSI.
     * Mengembalikan array data pengguna jika berhasil, atau null jika gagal.
     */
    public function authenticate(string $identifier, string $password): ?array
    {
        $identifier = trim($identifier);
        $password = trim($password);

        // Jangan izinkan anonymous bind
        if ($identifier === '' || $password === '') {
            return null;
        }

        if (!$this->isAvailable()) {
            return null;
        }

        $ldap = @ldap_connect($this->host, $this->port);
        if (!$ldap) {
            return null;
        }

        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($ldap, LDAP_OPT_NETWORK_TIMEOUT, $this->timeout);

        if ($this->useTls) {
            @ldap_start_tls($ldap);
        }

        $rawUser = str_contains($identifier, '@') ? explode('@', $identifier)[0] : $identifier;
        $userUpn = str_contains($identifier, '@') ? $identifier : $identifier . '@' . $this->domain;

        $bindFormats = [
            $userUpn,
            'YARSI\\' . $rawUser,
            $identifier,
            "uid={$rawUser},{$this->baseDn}",
            "cn={$rawUser},{$this->baseDn}",
            "uid={$rawUser},ou=Users,{$this->baseDn}",
            "cn={$rawUser},ou=Users,{$this->baseDn}",
            "uid={$rawUser},ou=People,{$this->baseDn}",
            "mail={$userUpn},{$this->baseDn}",
        ];

        $bound = false;
        $usedFormat = null;
        foreach (array_unique($bindFormats) as $format) {
            if (@ldap_bind($ldap, $format, $password)) {
                $bound = true;
                $usedFormat = $format;
                break;
            }
        }

        if (!$bound) {
            if (config('ldap.logging', true)) {
                Log::info("LDAP bind gagal untuk identifier '{$identifier}': " . @ldap_error($ldap));
            }
            @ldap_unbind($ldap);
            return null;
        }

        // Ambil atribut pengguna dari LDAP jika tersedia
        $fullName = $rawUser;
        $email = $userUpn;

        $searchFilter = "(|(sAMAccountName={$rawUser})(uid={$rawUser})(mail={$userUpn}))";
        $search = @ldap_search($ldap, $this->baseDn, $searchFilter);
        if ($search) {
            $entries = @ldap_get_entries($ldap, $search);
            if ($entries && isset($entries[0])) {
                $entry = $entries[0];
                if (!empty($entry['displayname'][0])) {
                    $fullName = $entry['displayname'][0];
                } elseif (!empty($entry['cn'][0])) {
                    $fullName = $entry['cn'][0];
                } elseif (!empty($entry['givenname'][0])) {
                    $fullName = $entry['givenname'][0] . (!empty($entry['sn'][0]) ? ' ' . $entry['sn'][0] : '');
                }

                if (!empty($entry['mail'][0])) {
                    $email = strtolower($entry['mail'][0]);
                }
            }
        }

        @ldap_unbind($ldap);

        return [
            'username' => $rawUser,
            'email' => strtolower($email),
            'name' => $fullName,
            'bind_format' => $usedFormat,
        ];
    }
}

