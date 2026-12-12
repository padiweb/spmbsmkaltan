<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class AcademicYear extends Model
{
    protected $fillable = ['name', 'is_active', 'registration_open', 'opens_on', 'closes_on'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'registration_open' => 'boolean', 'opens_on' => 'date', 'closes_on' => 'date'];
    }

    public function waves(): HasMany
    {
        return $this->hasMany(Wave::class)->orderBy('starts_on')->orderBy('sort');
    }

    public function options(): HasMany
    {
        return $this->hasMany(RegistrationOption::class)->orderBy('sort')->orderBy('id');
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

    /**
     * Pendaftaran menerima pendaftar baru? Saklar manual DAN jendela tanggal (bila diisi) harus sama-sama lolos.
     */
    public function acceptsRegistration(?\DateTimeInterface $at = null): bool
    {
        return $this->registrationStatus($at) === 'open';
    }

    /** open | scheduled (belum waktunya) | ended (lewat batas) | closed (saklar manual mati). */
    public function registrationStatus(?\DateTimeInterface $at = null): string
    {
        if (! $this->registration_open) {
            return 'closed';
        }
        $day = ($at ? \Carbon\Carbon::instance($at) : now())->startOfDay();
        if ($this->opens_on && $day->lt($this->opens_on)) {
            return 'scheduled';
        }
        if ($this->closes_on && $day->gt($this->closes_on)) {
            return 'ended';
        }

        return 'open';
    }

    /** Kalimat untuk publik saat pendaftaran tidak menerima pendaftar. */
    public function closedMessage(): string
    {
        return match ($this->registrationStatus()) {
            'scheduled' => 'Pendaftaran dibuka mulai '.$this->opens_on->translatedFormat('j F Y').'.',
            'ended' => 'Pendaftaran sudah ditutup pada '.$this->closes_on->translatedFormat('j F Y').'.',
            default => 'Pendaftaran saat ini ditutup.',
        };
    }

    /** Menjadikan tahun ini aktif; pendaftaran tahun sebelumnya otomatis ditutup (data tetap aman). */
    public function activate(): void
    {
        DB::transaction(function () {
            static::query()->whereKeyNot($this->getKey())->update(['is_active' => false, 'registration_open' => false]);
            $this->update(['is_active' => true]);
        });
    }

    /** Gelombang yang sedang berjalan pada tanggal tertentu, atau null bila tutup. */
    public function waveOn(?\DateTimeInterface $date = null): ?Wave
    {
        if (! $this->acceptsRegistration($date)) {
            return null;
        }
        $day = ($date ? \Carbon\Carbon::instance($date) : now())->toDateString();

        return $this->waves()
            ->whereDate('starts_on', '<=', $day)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $day))
            ->orderByDesc('starts_on')
            ->first();
    }

    /** Pilihan pendaftaran bawaan (FIKS & CADANGAN) bila tahun ini belum punya. */
    public function seedDefaultOptions(): void
    {
        if ($this->options()->exists()) {
            return;
        }
        $this->options()->createMany([
            ['code' => 'fiks', 'label' => 'FIKS', 'description' => 'Yakin mendaftar — biaya dikunci di gelombang awal (Khusus).', 'wave_rule' => 'first', 'sort' => 1],
            ['code' => 'cadangan', 'label' => 'CADANGAN', 'description' => 'Belum yakin — masuk gelombang yang sedang berjalan saat Anda mendaftar.', 'wave_rule' => 'current_optional', 'sort' => 2],
        ]);
    }

    public function copyOptionsFrom(self $source, int $yearShift = 1): void
    {
        foreach ($source->options as $o) {
            $data = $o->only(['code', 'label', 'description', 'wave_rule', 'discount_type', 'discount_value', 'scholarship_id', 'voucher_code', 'is_active', 'sort']);
            if ($o->wave_rule === 'specific') {
                // gelombang tertentu dicari lagi berdasarkan nama di tahun baru; bila tidak ada, jadi manual
                $target = $o->wave_id ? $this->waves()->where('name', $o->wave?->name)->first() : null;
                $data['wave_id'] = $target?->id;
                $data['wave_rule'] = $target ? 'specific' : 'none';
            }
            $data['opens_on'] = $o->opens_on?->copy()->addYears($yearShift);
            $data['closes_on'] = $o->closes_on?->copy()->addYears($yearShift);
            $this->options()->create($data);
        }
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
