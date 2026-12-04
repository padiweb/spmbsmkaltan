<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'highlight', 'description', 'benefits', 'is_active', 'sort'])]
class Scholarship extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    public function benefitList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->benefits)), 'strlen'));
    }
}
