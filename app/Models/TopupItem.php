<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TopupItem extends Model
{
    protected $fillable = ['game_id', 'name', 'price', 'type', 'badge'];

    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }
}
