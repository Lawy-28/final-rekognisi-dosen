<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class DynamicRekognisiCollaborator extends Model
{
    protected $table = 'dynamic_rekognisi_collaborators';

    /**
     * Seluruh kolom relasi kolaborator ditetapkan secara eksplisit untuk mencegah manipulasi mass assignment.
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'submission_id' => 'integer',
            'user_id' => 'integer',
            'dosen_id' => 'integer',
            'added_by' => 'integer',
            'claimed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Jaga konsistensi mutlak antara user_id dan dosen_id kolaborator.
        static::saving(function (self $collaborator): void {
            $user = $collaborator->user_id
                ? User::with('dosen')->find($collaborator->user_id)
                : null;

            if (!$user) {
                throw new LogicException('User kolaborator tidak ditemukan.');
            }

            $expectedDosenId = $user->dosen?->id;

            if ($expectedDosenId === null) {
                if ($collaborator->dosen_id !== null) {
                    throw new LogicException(
                        'User kolaborator tidak memiliki profil Dosen sehingga dosen_id harus bernilai null.'
                    );
                }

                return;
            }

            if ($collaborator->dosen_id === null) {
                $collaborator->dosen_id = (int) $expectedDosenId;

                return;
            }

            if ((int) $collaborator->dosen_id !== (int) $expectedDosenId) {
                throw new LogicException(
                    'dosen_id kolaborator tidak sesuai dengan profil Dosen milik user tersebut.'
                );
            }
        });
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(DynamicRekognisiSubmission::class, 'submission_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
