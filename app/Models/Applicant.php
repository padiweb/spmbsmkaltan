<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;

class Applicant extends Authenticatable
{
    public const DRAFT = 'draft';
    public const SUBMITTED = 'submitted';
    public const VERIFIED = 'verified';

    public const CHECKLIST = [
        'skl' => 'Ijazah / SKL asli',
        'foto' => 'Pas foto',
        'kk' => 'Fotokopi Kartu Keluarga',
        'akte' => 'Fotokopi Akte Kelahiran',
        'copy_ijazah' => 'Fotokopi Ijazah',
    ];

    protected $guarded = ['id'];
    protected $attributes = ['status' => self::DRAFT];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'birth_date' => 'date',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'checklist' => 'array',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function wave(): BelongsTo
    {
        return $this->belongsTo(Wave::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function isVerified(): bool
    {
        return $this->status === self::VERIFIED;
    }

    public function statusLabel(): string
    {
        return ['draft' => 'Belum melengkapi formulir', 'submitted' => 'Menunggu verifikasi', 'verified' => 'Terverifikasi'][$this->status] ?? $this->status;
    }

    public function selectionLabel(): string
    {
        return ['fiks' => 'FIKS', 'cadangan' => 'CADANGAN'][$this->selection] ?? '-';
    }

    /** Nomor pendaftaran berurutan per tahun ajaran, mis. 2027-0001. */
    public static function nextRegistrationNo(AcademicYear $year): string
    {
        $prefix = substr($year->name, 0, 4);
        $last = static::query()->where('academic_year_id', $year->id)
            ->where('registration_no', 'like', $prefix.'-%')
            ->orderByDesc('registration_no')->value('registration_no');
        $n = $last ? ((int) substr($last, 5)) + 1 : 1;

        return sprintf('%s-%04d', $prefix, $n);
    }

    public function deleteFiles(): void
    {
        foreach ([$this->photo_path, $this->diploma_path] as $p) {
            if ($p) {
                Storage::disk('private')->delete($p);
            }
        }
    }
}
