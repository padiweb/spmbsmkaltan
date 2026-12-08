<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Applicant extends Authenticatable
{
    public const DRAFT = 'draft';
    public const SUBMITTED = 'submitted';
    public const VERIFIED = 'verified';

    public const CHECKLIST = [
        'skl' => 'Ijazah SD/MI atau SKL SMP/MTs asli',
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
            'reenrolled_at' => 'datetime',
            'checklist' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $a) {
            $a->verify_token ??= Str::random(32);
        });
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(RegistrationOption::class, 'registration_option_id');
    }

    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    /** "Budi Santoso" → "Budi S*******" — untuk halaman verifikasi publik. */
    public function maskedName(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))->map(
            fn ($w, $i) => $i === 0 ? $w : mb_substr($w, 0, 1).str_repeat('*', max(2, mb_strlen($w) - 1))
        )->implode(' ');
    }

    /** Tautan yang ditanam di QR bukti pendaftaran. */
    public function verifyUrl(): string
    {
        return route('verify', $this->verify_token);
    }

    /** Total biaya setelah potongan. Null bila belum punya gelombang. */
    public function feeAfterDiscount(): ?int
    {
        return $this->wave ? max(0, $this->wave->totalFee() - (int) $this->discount_amount) : null;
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
        return $this->option?->label ?? ($this->selection ? strtoupper($this->selection) : '-');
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
