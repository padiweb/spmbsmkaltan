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
        'current' => 'Gelombang saat mendaftar (wajib ada, jika tidak pendaftaran ditolak)',
        'current_optional' => 'Gelombang saat mendaftar, jika ada (jika tidak, ditetapkan panitia)',
        'previous' => 'Gelombang sebelum yang sedang berjalan (jika sedang di gelombang pertama, ikut gelombang berjalan)',
        'first' => 'Selalu gelombang pertama tahun ini (mis. Gelombang Khusus)',
        'cheapest' => 'Gelombang dengan biaya paling murah',
        'specific' => 'Gelombang tertentu (pilih sendiri)',
        'none' => 'Tidak otomatis — ditetapkan panitia nanti',
    ];

    public const DISCOUNT_TYPES = ['none' => 'Tanpa potongan', 'amount' => 'Potongan nominal (Rp)', 'percent' => 'Potongan persen (%)'];

    protected $fillable = ['academic_year_id', 'code', 'label', 'description', 'wave_rule', 'discount_type', 'discount_value', 'scholarship_id', 'voucher_code', 'is_active', 'sort', 'wave_id', 'opens_on', 'closes_on'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'discount_value' => 'integer', 'opens_on' => 'date', 'closes_on' => 'date'];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function wave(): BelongsTo
    {
        return $this->belongsTo(Wave::class);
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
            'previous' => $this->previousWave($date),
            'cheapest' => $year->waves()->get()->sortBy(fn (Wave $w) => $w->totalFee())->first(),
            'specific' => $this->wave_id ? $year->waves()->find($this->wave_id) : null,
            default => null,
        };
    }

    private function previousWave(?\DateTimeInterface $date): ?Wave
    {
        $current = $this->academicYear->waveOn($date);
        if (! $current) {
            return null;
        }
        $before = $this->academicYear->waves()->where('starts_on', '<', $current->starts_on)->reorder('starts_on', 'desc')->first();

        return $before ?? $current;
    }

    /** Pilihan ini sedang berlaku (aktif dan di dalam masa berlakunya, bila diatur). */
    public function isAvailable(?\DateTimeInterface $date = null): bool
    {
        $day = ($date ? \Carbon\Carbon::instance($date) : now())->startOfDay();

        return $this->is_active
            && (! $this->opens_on || $day->gte($this->opens_on))
            && (! $this->closes_on || $day->lte($this->closes_on));
    }

    public function scopeAvailable($query)
    {
        $today = now()->toDateString();

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('opens_on')->orWhereDate('opens_on', '<=', $today))
            ->where(fn ($q) => $q->whereNull('closes_on')->orWhereDate('closes_on', '>=', $today));
    }

    /** Opsi ini menolak pendaftaran bila tidak ada gelombang yang cocok. */
    public function requiresWave(): bool
    {
        return in_array($this->wave_rule, ['current', 'first', 'previous', 'cheapest', 'specific'], true);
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

    /** Ringkasan singkat aturan gelombang untuk daftar di admin. */
    public function ruleShort(): string
    {
        return match ($this->wave_rule) {
            'current' => 'Gelombang saat mendaftar',
            'current_optional' => 'Gelombang saat mendaftar',
            'previous' => 'Gelombang sebelumnya',
            'first' => 'Gelombang pertama',
            'cheapest' => 'Gelombang termurah',
            'specific' => $this->wave?->name ?? 'Gelombang tertentu (belum dipilih)',
            default => 'Ditetapkan panitia',
        };
    }

    public function needsVoucher(): bool
    {
        return filled($this->voucher_code);
    }
}
