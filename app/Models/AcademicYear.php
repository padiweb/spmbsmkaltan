<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class AcademicYear extends Model
{
    protected $fillable = ['name', 'is_active', 'registration_open'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'registration_open' => 'boolean'];
    }

    public function waves(): HasMany
    {
        return $this->hasMany(Wave::class)->orderBy('starts_on')->orderBy('sort');
    }

    public function applicants(): HasMany
    {
        return $this->hasMany(Applicant::class);
    }

    /** Tahun ajaran yang sedang menerima pendaftaran. */
    public static function active(): ?self
    {
        return static::query()->where('is_active', true)->first()
            ?? static::query()->latest('id')->first();
    }

    public function activate(): void
    {
        DB::transaction(function () {
            static::query()->update(['is_active' => false]);
            $this->update(['is_active' => true]);
        });
    }

    /** Gelombang yang sedang berjalan pada tanggal tertentu, atau null bila tutup. */
    public function waveOn(?\DateTimeInterface $date = null): ?Wave
    {
        if (! $this->registration_open) {
            return null;
        }
        $day = ($date ? \Carbon\Carbon::instance($date) : now())->toDateString();

        return $this->waves()
            ->whereDate('starts_on', '<=', $day)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $day))
            ->orderByDesc('starts_on')
            ->first();
    }

    /**
     * Salin gelombang dari tahun lain dengan tanggal digeser sejumlah tahun.
     */
    public function copyWavesFrom(self $source, int $yearShift = 1): void
    {
        foreach ($source->waves as $w) {
            $this->waves()->create([
                'name' => $w->name,
                'badge' => $w->badge,
                'note' => $w->note,
                'starts_on' => $w->starts_on->copy()->addYears($yearShift),
                'ends_on' => $w->ends_on?->copy()->addYears($yearShift),
                'fees' => $w->fees,
                'sort' => $w->sort,
            ]);
        }
    }
}
