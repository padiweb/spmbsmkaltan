<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wave extends Model
{
    protected $fillable = ['academic_year_id', 'name', 'badge', 'note', 'starts_on', 'ends_on', 'fees', 'sort'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'fees' => 'array'];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /** upcoming | open | closed — dihitung dari tanggal, bukan disimpan. */
    public function stateOn(?\DateTimeInterface $date = null): string
    {
        $day = ($date ? \Carbon\Carbon::instance($date) : now())->startOfDay();
        if ($day->lt($this->starts_on)) {
            return 'upcoming';
        }
        if ($this->ends_on && $day->gt($this->ends_on)) {
            return 'closed';
        }

        return 'open';
    }

    public function periodLabel(): string
    {
        $from = $this->starts_on->translatedFormat('j F Y');
        if (! $this->ends_on) {
            return $from.' – Penutupan';
        }

        return $this->starts_on->translatedFormat('j F').' – '.$this->ends_on->translatedFormat('j F Y');
    }

    public function totalFee(): int
    {
        return (int) collect($this->fees ?? [])->sum(fn ($f) => (int) ($f['amount'] ?? 0));
    }
}
