<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class LdapService
{
    public const ERROR_NONE = null;
    public const ERROR_UNAVAILABLE = 'unavailable';
    public const ERROR_INVALID_CREDENTIALS = 'invalid_credentials';

    protected string $host;
    protected int $port;
    protected string $baseDn;
    protected int $timeout;
    protected bool $useTls;
    protected bool $useSsl;
    protected bool $enabled;
    protected string $domain;
    protected bool $logging;
    protected ?string $lastErrorType = null;

    public function __construct()
    {
        $this->enabled = (bool) config('ldap.enabled', true);
        $this->host = (string) config('ldap.host', 'pdc.yarsi.ac.id');
        $this->port = (int) config('ldap.port', 389);
        $this->baseDn = (string) config('ldap.base_dn', 'dc=yarsi,dc=ac,dc=id');
        $this->timeout = (int) config('ldap.timeout', 3);
        $this->useSsl = (bool) config('ldap.use_ssl', false);
        $this->useTls = (bool) config('ldap.use_tls', false);
        $this->domain = (string) config('ldap.domain', 'yarsi.ac.id');
        $this->logging = (bool) config('ldap.logging', true);

        // Mencegah konflik: Jika LDAPS (use_ssl) aktif, koneksi langsung menggunakan SSL (port 636 default).
        // StartTLS tidak boleh dipanggil pada koneksi yang sudah ber-SSL.
        if ($this->useSsl) {
            $this->useTls = false;
            if ($this->port === 389) {
                $this->port = 636;
            }
        }
    }

    /**
     * Sanitasi nilai untuk filter pencarian LDAP (mencegah LDAP Injection).
     */
    public static function escapeFilter(string $value): string
    {
        if (function_exists('ldap_escape') && defined('LDAP_ESCAPE_FILTER')) {
            return ldap_escape($value, '', LDAP_ESCAPE_FILTER);
        }
        return addcslashes($value, "\\*()\x00");
    }

    /**
     * Sanitasi komponen nilai untuk Distinguished Name (mencegah DN Injection).
     */
    public static function escapeDn(string $value): string
    {
        if (function_exists('ldap_escape') && defined('LDAP_ESCAPE_DN')) {
            return ldap_escape($value, '', LDAP_ESCAPE_DN);
        }
        return addcslashes($value, ',=+<>#;\"');
    }

    /**
     * Memeriksa apakah ekstensi PHP LDAP aktif dan server LDAP dapat dijangkau.
     */
    public function isAvailable(): bool
    {
        if (!$this->enabled || !extension_loaded('ldap')) {
            $this->lastErrorType = self::ERROR_UNAVAILABLE;
            return false;
        }

        $resolvedIp = filter_var($this->host, FILTER_VALIDATE_IP) ? $this->host : @gethostbyname($this->host);
        if (!$resolvedIp || ($resolvedIp === $this->host && !filter_var($this->host, FILTER_VALIDATE_IP))) {
            $this->lastErrorType = self::ERROR_UNAVAILABLE;
            if ($this->logging) {
                Log::info("LDAP server {$this->host}:{$this->port} tidak dapat dijangkau: gagal resolve DNS.");
            }
            return false;
        }

        $timeoutSec = max(1, $this->timeout);
        $socket = @stream_socket_client(
            "tcp://{$resolvedIp}:{$this->port}",
            $errno,
            $errstr,
            $timeoutSec,
            STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT
        );

        if (!$socket) {
            $this->lastErrorType = self::ERROR_UNAVAILABLE;
            if ($this->logging) {
                Log::info("LDAP server {$this->host}:{$this->port} tidak dapat dijangkau: ({$errno}) {$errstr}");
            }
            return false;
        }

        $read = null;
        $write = [$socket];
        $except = [$socket];
        $ready = @stream_select($read, $write, $except, $timeoutSec, 0);

        if ($ready === false || $ready === 0 || !empty($except)) {
            @fclose($socket);
            $this->lastErrorType = self::ERROR_UNAVAILABLE;
            if ($this->logging) {
                Log::info("LDAP server {$this->host}:{$this->port} tidak dapat dijangkau (timeout {$timeoutSec}s).");
            }
            return false;
        }

        $peer = @stream_socket_get_name($socket, true);
        @fclose($socket);
        if ($peer === false) {
            $this->lastErrorType = self::ERROR_UNAVAILABLE;
            if ($this->logging) {
                Log::info("LDAP server {$this->host}:{$this->port} menolak koneksi.");
            }
            return false;
        }

        return true;
    }

    /**
     * Mendapatkan jenis error terakhir yang terjadi.
     */
    public function getLastErrorType(): ?string
    {
        return $this->lastErrorType;
    }

    public function isTlsEnabled(): bool
    {
        return $this->useTls;
    }

    public function isSslEnabled(): bool
    {
        return $this->useSsl;
    }

    /**
     * Autentikasi pengguna menggunakan kredensial LDAP YARSI.
     * Mengembalikan array data pengguna jika berhasil, atau null jika gagal.
     */
    public function authenticate(string $identifier, string $password): ?array
    {
        $this->lastErrorType = self::ERROR_NONE;
        $identifier = trim($identifier);
        $password = trim($password);

        // Jangan izinkan anonymous bind
        if ($identifier === '' || $password === '') {
            $this->lastErrorType = self::ERROR_INVALID_CREDENTIALS;
            return null;
        }

        if (!$this->isAvailable()) {
            $this->lastErrorType = self::ERROR_UNAVAILABLE;
            return null;
        }

        // Tentukan URI koneksi berdasarkan penggunaan SSL (LDAPS)
        $protocol = $this->useSsl ? 'ldaps://' : 'ldap://';
        $connectionUri = "{$protocol}{$this->host}:{$this->port}";

        $ldap = @ldap_connect($connectionUri);
        if (!$ldap) {
            $this->lastErrorType = self::ERROR_UNAVAILABLE;
            if ($this->logging) {
                Log::warning("Koneksi ldap_connect gagal dibuat ke {$connectionUri}");
            }
            return null;
        }

        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($ldap, LDAP_OPT_NETWORK_TIMEOUT, $this->timeout);

        // Jika StartTLS diaktifkan (pada port 389 non-SSL):
        // Jika inisiasi TLS gagal, wajib FAIL-CLOSED (hentikan proses, jangan kirim kredensial tanpa enkripsi).
        if ($this->useTls && !$this->useSsl) {
            if (!@ldap_start_tls($ldap)) {
                $this->lastErrorType = self::ERROR_UNAVAILABLE;
                if ($this->logging) {
                    Log::warning("LDAP StartTLS gagal diinisiasi pada {$this->host}: " . @ldap_error($ldap));
                }
                @ldap_unbind($ldap);
                return null;
            }
        }

        // Ekstraksi komponen akun
        $rawUser = str_contains($identifier, '@') ? explode('@', $identifier)[0] : $identifier;
        $userUpn = str_contains($identifier, '@') ? $identifier : $identifier . '@' . $this->domain;

        // Sanitasi terhadap DN Injection (RFC 4514)
        $escapedRawUserDn = self::escapeDn($rawUser);
        $escapedUserUpnDn = self::escapeDn($userUpn);

        // Format bind yang didukung: UPN, NetBIOS, dan OpenLDAP DN yang telah disanitasi
        $bindFormats = [
            $userUpn,
            'YARSI\\' . $rawUser,
            $identifier,
            "uid={$escapedRawUserDn},{$this->baseDn}",
            "cn={$escapedRawUserDn},{$this->baseDn}",
            "uid={$escapedRawUserDn},ou=Users,{$this->baseDn}",
            "cn={$escapedRawUserDn},ou=Users,{$this->baseDn}",
            "uid={$escapedRawUserDn},ou=People,{$this->baseDn}",
            "mail={$escapedUserUpnDn},{$this->baseDn}",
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
            $this->lastErrorType = self::ERROR_INVALID_CREDENTIALS;
            if ($this->logging) {
                // Catat log tanpa menyertakan password
                Log::info("LDAP bind gagal untuk identifier '{$identifier}': " . @ldap_error($ldap));
            }
            @ldap_unbind($ldap);
            return null;
        }

        // Ambil atribut pengguna dari LDAP dengan search filter yang disanitasi terhadap LDAP Injection
        $fullName = $rawUser;
        $email = $userUpn;

        $escapedRawUserFilter = self::escapeFilter($rawUser);
        $escapedUserUpnFilter = self::escapeFilter($userUpn);

        $searchFilter = "(|(sAMAccountName={$escapedRawUserFilter})(uid={$escapedRawUserFilter})(mail={$escapedUserUpnFilter}))";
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
