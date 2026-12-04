<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'message', 'status', 'total', 'created_by'])]
class Broadcast extends Model
{
    public function messages(): HasMany
    {
        return $this->hasMany(BroadcastMessage::class);
    }
}
