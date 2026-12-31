<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const INTERACTIVE_TUTORIAL_STATUS_COMPLETED = 'completed';
    public const INTERACTIVE_TUTORIAL_STATUS_SKIPPED = 'skipped';
    public const AUTO_INTERACTIVE_TUTORIAL_ROLES = ['dosen', 'tendik', 'penanggung_jawab'];
    public const ONBOARDING_SESSION_MARKER = 'onboarding_tutorial_active_user_id';

    private static ?bool $interactiveTutorialColumnsExist = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'password',
        'rememberToken',
        'auth_provider',
    ];

    /**
     * Default role aman untuk pengguna baru (mencegah mass assignment role).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'dosen',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'can_access_super_admin' => 'boolean',
            'interactive_tutorial_completed_at' => 'datetime',
        ];
    }

    public static function hasInteractiveTutorialColumns(): bool
    {
        if (!app()->runningUnitTests() && self::$interactiveTutorialColumnsExist !== null) {
            return self::$interactiveTutorialColumnsExist;
        }

        try {
            $exists = Schema::hasTable('users')
                && Schema::hasColumn('users', 'interactive_tutorial_status')
                && Schema::hasColumn('users', 'interactive_tutorial_completed_at');
        } catch (\Throwable $e) {
            $exists = false;
        }

        self::$interactiveTutorialColumnsExist = $exists;

        return $exists;
    }

    public static function resetInteractiveTutorialSchemaCache(): void
    {
        self::$interactiveTutorialColumnsExist = null;
    }

    public function isEligibleForAutoInteractiveTutorial(): bool
    {
        return !$this->isInSuperAdminMode()
            && in_array($this->role, self::AUTO_INTERACTIVE_TUTORIAL_ROLES, true);
    }

    public function needsAutoInteractiveTutorial(): bool
    {
        if (!self::hasInteractiveTutorialColumns()) {
            return false;
        }

        return $this->isEligibleForAutoInteractiveTutorial()
            && $this->interactive_tutorial_status === null;
    }

    public function markInteractiveTutorialStatus(string $status): void
    {
        if (!in_array($status, [self::INTERACTIVE_TUTORIAL_STATUS_COMPLETED, self::INTERACTIVE_TUTORIAL_STATUS_SKIPPED], true)) {
            throw new \InvalidArgumentException('Status tutorial interaktif tidak valid.');
        }

        if (!self::hasInteractiveTutorialColumns()) {
            throw new \RuntimeException('Kolom status tutorial interaktif belum tersedia di database.');
        }

        $this->interactive_tutorial_status = $status;
        $this->interactive_tutorial_completed_at = now();
        $this->save();
    }

    public function canAccessSuperAdmin(): bool
    {
        return $this->role === 'admin' && (bool) $this->can_access_super_admin;
    }

    public function activeMode(): string
    {
        if ($this->canAccessSuperAdmin() && session('active_mode') === 'super_admin') {
            return 'super_admin';
        }

        return 'admin';
    }

    public function isInSuperAdminMode(): bool
    {
        return $this->canAccessSuperAdmin() && session('active_mode') === 'super_admin';
    }

    public function isLdap(): bool
    {
        return $this->auth_provider === 'ldap';
    }

    public function isLocal(): bool
    {
        return $this->auth_provider === 'local';
    }

    public function isPenanggungJawab(): bool
    {
        return $this->role === 'penanggung_jawab';
    }

    public function isTendik(): bool
    {
        return $this->role === 'tendik';
    }

    public function isVerifier(): bool
    {
        return in_array($this->role, ['admin', 'penanggung_jawab'], true);
    }

    public function isDosenOrPj(): bool
    {
        return in_array($this->role, ['dosen', 'penanggung_jawab'], true);
    }

    /**
     * Hak akses operasional untuk mengakses menu & pengajuan kategori rekognisi dinamis.
     * Mengikuti hak akses aktual 10 kategori bawaan: admin (mode operasional), dosen,
     * penanggung_jawab, dan tendik. Mode Super Admin tetap terisolasi.
     */
    public function canAccessDynamicRekognisi(): bool
    {
        return !$this->isInSuperAdminMode()
            && in_array($this->role, ['admin', 'dosen', 'penanggung_jawab', 'tendik'], true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Admin',
            'penanggung_jawab' => 'Penanggung Jawab',
            'tendik' => 'Tendik',
            default => 'Dosen',
        };
    }

    /**
     * Nama tampilan pengguna untuk notifikasi dan komentar.
     */
    public function displayName(): string
    {
        if ($this->role === 'admin') {
            return $this->admin?->nama_lengkap ?? 'Admin';
        }

        if ($this->role === 'tendik') {
            return $this->dosen?->nama_lengkap ?? 'Tenaga Kependidikan';
        }

        if ($this->role === 'penanggung_jawab') {
            return $this->dosen?->nama_lengkap ?? 'Penanggung Jawab';
        }

        return $this->dosen?->nama_lengkap ?? $this->email ?? 'Pengguna';
    }

    /**
     * Inisial 2 huruf dari nama lengkap (mengabaikan gelar depan dan belakang).
     */
    public static function initialsFromName(?string $name): string
    {
        $rawName = trim((string) $name);
        if ($rawName === '') {
            return 'US';
        }

        $nameNoSuffix = explode(',', $rawName)[0];
        $nameParts = preg_split('/\s+/u', trim($nameNoSuffix), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $titlePrefixes = ['prof.', 'dr.', 'drg.', 'ir.', 'h.', 'hj.', 'drs.', 'dra.', 'kh.', 'ust.'];
        $filteredParts = array_values(array_filter($nameParts, function ($word) use ($titlePrefixes) {
            return !in_array(mb_strtolower($word), $titlePrefixes, true);
        }));
        $effectiveParts = count($filteredParts) > 0 ? $filteredParts : $nameParts;

        if (count($effectiveParts) >= 2) {
            return mb_strtoupper(
                mb_substr($effectiveParts[0], 0, 1) . mb_substr($effectiveParts[1], 0, 1)
            );
        }

        if (count($effectiveParts) === 1) {
            return mb_strtoupper(mb_substr($effectiveParts[0], 0, 2));
        }

        return 'US';
    }

    /**
     * Inisial default avatar untuk pengguna ini.
     */
    public function initials(): string
    {
        return self::initialsFromName($this->displayName());
    }

    /**
     * Daftar ID dosen yang berada dalam kewenangan Program Studi Penanggung Jawab.
     */
    public function accessibleDosenIds(): array
    {
        $myDosen = $this->dosen;
        if (!$myDosen) {
            return Dosen::pluck('id')->all();
        }

        $prodi = trim((string) $myDosen->prodi);
        if ($prodi === '' || in_array(strtolower($prodi), ['semua', 'semua prodi'], true)) {
            return Dosen::pluck('id')->all();
        }

        return Dosen::whereRaw('LOWER(TRIM(prodi)) = ?', [strtolower($prodi)])
            ->pluck('id')
            ->push($myDosen->id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Periksa apakah pengguna berwenang memverifikasi pengajuan milik dosen tertentu.
     */
    public function canVerifyDosenId(?int $targetDosenId): bool
    {
        if ($this->role === 'admin') {
            return true;
        }

        if ($this->role !== 'penanggung_jawab' || !$targetDosenId) {
            return false;
        }

        $myProdi = trim((string) ($this->dosen?->prodi ?? ''));
        if ($myProdi === '' || in_array(strtolower($myProdi), ['semua', 'semua prodi'], true)) {
            return true;
        }

        $targetProdi = trim((string) (Dosen::where('id', $targetDosenId)->value('prodi') ?? ''));

        return $targetProdi !== '' && strcasecmp($myProdi, $targetProdi) === 0;
    }

    /**
     * Periksa apakah pengguna boleh melihat detail pengajuan (milik sendiri, kolaborator, atau prodi kewenangan PJ/Admin).
     */
    public function canAccessSubmission(?int $ownerDosenId, array $collaboratorDosenIds = []): bool
    {
        if (in_array($this->role, ['admin', 'tendik'], true)) {
            return true;
        }

        $myDosenId = $this->dosen?->id;
        if ($myDosenId && ($myDosenId === (int) $ownerDosenId || in_array($myDosenId, array_map('intval', $collaboratorDosenIds), true))) {
            return true;
        }

        if ($this->role === 'penanggung_jawab') {
            return $this->canVerifyDosenId($ownerDosenId);
        }

        return false;
    }

    /**
     * Kirim notifikasi pengajuan baru ke Admin dan seluruh Penanggung Jawab yang satu Prodi dengan dosen pengaju.
     */
    public static function notifyVerifiers(?int $ownerDosenId, ?string $senderName, ?string $senderProfile, string $komentar, string $url): void
    {
        $recipientIds = self::where('role', 'admin')->pluck('id');

        if ($recipientIds->isEmpty()) {
            $recipientIds = collect([2]);
        }

        $ownerProdi = $ownerDosenId
            ? trim((string) (Dosen::where('id', $ownerDosenId)->value('prodi') ?? ''))
            : '';

        $pjQuery = self::where('role', 'penanggung_jawab');
        if ($ownerProdi !== '') {
            $pjQuery->where(function ($q) use ($ownerProdi) {
                $q->whereHas('dosen', function ($sub) use ($ownerProdi) {
                    $sub->whereRaw('LOWER(TRIM(prodi)) = ?', [strtolower($ownerProdi)])
                        ->orWhereNull('prodi')
                        ->orWhereRaw("TRIM(prodi) = ''")
                        ->orWhereRaw("LOWER(TRIM(prodi)) IN ('semua', 'semua prodi')");
                })->orDoesntHave('dosen');
            });
        }

        $pjIds = $pjQuery->pluck('id');
        $allRecipientIds = $recipientIds->merge($pjIds)->unique()->values();

        foreach ($allRecipientIds as $uid) {
            Notifikasi::create([
                'nama_pengirim'    => $senderName ?? 'Dosen',
                'profile_pengirim' => $senderProfile ?? '',
                'user_id'          => $uid,
                'komentar'         => $komentar,
                'created_at'       => now(),
                'url'              => $url,
            ]);
        }
    }

    public function getTableDatabase()
    {
        if ($this->role == 'admin') {
            return $this->admin;
        } elseif ($this->role == 'tendik') {
            return $this->dosen ?? (object) [
                'nama_lengkap' => 'Tenaga Kependidikan',
                'foto_profile' => 'storage/images/profiles/profile.jpeg',
            ];
        } else {
            return $this->dosen;
        }
    }

    public function dosen()
    {
        return $this->hasOne(Dosen::class);
    }

    public function admin()
    {
        return $this->hasOne(Admin::class);
    }

    public function notifikasi()
    {
        return $this->hasOne(Notifikasi::class);
    }

    public function avatars()
    {
        return $this->hasMany(UserAvatar::class);
    }
}
