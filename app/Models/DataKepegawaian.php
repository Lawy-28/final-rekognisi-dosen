<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DataKepegawaian extends Model
{
    use HasFactory;

    protected $table = 'data_kepegawaian';

    protected $fillable = [
        'dosen_id',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat_rumah',
        'nik',
        'nomor_serdos',
        'jfa_jabatan',
        'jfa_tmt',
        'keterangan',
        'bukti_path',
        'bukti_nama_asli',
        'bukti_mime',
        'bukti_size',
        'foto_path',
        'foto_nama_asli',
        'foto_mime',
        'foto_size',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'jfa_tmt' => 'date',
            'nik' => 'encrypted',
            'bukti_size' => 'integer',
        ];
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function hasBukti(): bool
    {
        return !empty($this->bukti_path);
    }

    public function hasFoto(): bool
    {
        return !empty($this->foto_path);
    }

    /**
     * Daftar nama kolom yang belum terisi agar status kelengkapan informatif.
     *
     * @return array<int, string>
     */
    public function missingFields(?Dosen $dosen = null): array
    {
        $targetDosen = $dosen ?? ($this->relationLoaded('dosen') ? $this->dosen : $this->dosen()->first());
        $missing = [];

        if (trim((string) ($targetDosen?->no_telepon ?? '')) === '') {
            $missing[] = 'No Handphone';
        }
        if (trim((string) ($this->tempat_lahir ?? '')) === '') {
            $missing[] = 'Tempat Lahir';
        }
        if (empty($this->tanggal_lahir)) {
            $missing[] = 'Tanggal Lahir';
        }
        if (trim((string) ($this->alamat_rumah ?? '')) === '') {
            $missing[] = 'Alamat Rumah';
        }
        if (trim((string) ($this->nik ?? '')) === '') {
            $missing[] = 'NIK (KTP)';
        }
        if (trim((string) ($this->nomor_serdos ?? '')) === '') {
            $missing[] = 'Nomor Serdos';
        }
        if (trim((string) ($this->jfa_jabatan ?? '')) === '') {
            $missing[] = 'JFA - Jabatan';
        }
        if (empty($this->jfa_tmt)) {
            $missing[] = 'JFA - TMT';
        }
        if (!$this->hasBukti()) {
            $missing[] = 'Bukti Dokumen';
        }

        return $missing;
    }

    public function isComplete(?Dosen $dosen = null): bool
    {
        return empty($this->missingFields($dosen));
    }

    public static function formatTanggalIndonesia(?\Carbon\CarbonInterface $date): string
    {
        if (!$date) {
            return '';
        }

        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $namaBulan = $bulan[(int) $date->format('n')] ?? $date->format('m');

        return $date->format('d') . ' ' . $namaBulan . ' ' . $date->format('Y');
    }

    public function formattedTempatTanggalLahir(): string
    {
        $tempat = trim((string) ($this->tempat_lahir ?? ''));
        $tgl = self::formatTanggalIndonesia($this->tanggal_lahir);

        if ($tempat !== '' && $tgl !== '') {
            return $tempat . ', ' . $tgl;
        }

        if ($tempat !== '') {
            return $tempat;
        }

        if ($tgl !== '') {
            return $tgl;
        }

        return '-';
    }

    public function formattedTmt(): string
    {
        $tgl = self::formatTanggalIndonesia($this->jfa_tmt);

        return $tgl !== '' ? $tgl : '-';
    }

    public function formattedBuktiSize(): string
    {
        $bytes = (int) ($this->bukti_size ?? 0);
        if ($bytes <= 0) {
            return '';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }

        return number_format($bytes / 1024, 1) . ' KB';
    }
}
