<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    protected $fillable = [
        'slug', 'code', 'name', 'publisher', 'category', 'icon', 'badge',
        'image', 'has_zone', 'uid_label', 'zone_label', 'uid_placeholder',
        'zone_placeholder', 'description', 'guide', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'has_zone' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(TopupItem::class)->orderBy('price');
    }
}
