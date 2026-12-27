<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = ['slug', 'name', 'type', 'sub', 'icon', 'fee', 'account', 'active'];

    protected function casts(): array
    {
        return [
            'fee' => 'integer',
            'active' => 'boolean',
        ];
    }
}
