<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pilihan pendaftaran yang dilihat calon siswa (mis. FIKS, CADANGAN, Voucher).
 * Aturan gelombang & potongan dibaca dari sini — tidak ada yang di-hardcode.
 */
class RegistrationOption extends Model
{
    public const WAVE_RULES = [
        'current' => 'Gelombang yang sedang berjalan (wajib ada, jika tidak pendaftaran ditolak)',
        'current_optional' => 'Gelombang yang sedang berjalan, jika ada (jika tidak, ditetapkan panitia)',
        'first' => 'Selalu gelombang pertama tahun ini',
        'none' => 'Tidak otomatis — ditetapkan panitia nanti',
    ];

    public const DISCOUNT_TYPES = ['none' => 'Tanpa potongan', 'amount' => 'Potongan nominal (Rp)', 'percent' => 'Potongan persen (%)'];

    protected $fillable = ['academic_year_id', 'code', 'label', 'description', 'wave_rule', 'discount_type', 'discount_value', 'scholarship_id', 'voucher_code', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'discount_value' => 'integer'];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    /** Gelombang untuk pendaftar yang memilih opsi ini pada tanggal hari ini (server). */
    public function resolveWave(?\DateTimeInterface $date = null): ?Wave
    {
        $year = $this->academicYear;

        return match ($this->wave_rule) {
            'current', 'current_optional' => $year->waveOn($date),
            'first' => $year->waves()->first(),
            default => null,
        };
    }

    /** Opsi ini menolak pendaftaran bila tidak ada gelombang yang cocok. */
    public function requiresWave(): bool
    {
        return in_array($this->wave_rule, ['current', 'first'], true);
    }

    public function discountFor(?Wave $wave): int
    {
        if ($this->discount_type === 'amount') {
            return min((int) $this->discount_value, $wave?->totalFee() ?? PHP_INT_MAX);
        }
        if ($this->discount_type === 'percent' && $wave) {
            return (int) round($wave->totalFee() * min(100, (int) $this->discount_value) / 100);
        }

        return 0;
    }

    public function discountLabel(): ?string
    {
        return match ($this->discount_type) {
            'amount' => 'Potongan Rp '.number_format($this->discount_value, 0, ',', '.'),
            'percent' => 'Potongan '.$this->discount_value.'%',
            default => null,
        };
    }

    public function needsVoucher(): bool
    {
        return filled($this->voucher_code);
    }
}
