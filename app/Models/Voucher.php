<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = ['code', 'type', 'value', 'min_amount', 'active', 'used'];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'min_amount' => 'integer',
            'active' => 'boolean',
            'used' => 'integer',
        ];
    }

    public function calculateDiscount(int $subtotal): int
    {
        if (! $this->active || $subtotal < $this->min_amount) {
            return 0;
        }
        if ($this->type === 'percent') {
            return (int) min($subtotal, round($subtotal * ($this->value / 100)));
        }

        return (int) min($subtotal, $this->value);
    }
}
