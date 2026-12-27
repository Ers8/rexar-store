<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JokiItem extends Model
{
    protected $fillable = ['name', 'price', 'type', 'badge'];

    protected function casts(): array
    {
        return ['price' => 'integer'];
    }
}
