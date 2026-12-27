<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = [
        'name', 'tagline', 'whatsapp', 'email', 'address', 'hours',
        'instagram', 'tiktok', 'announcement', 'maintenance',
    ];

    protected function casts(): array
    {
        return ['maintenance' => 'boolean'];
    }

    public static function current(): self
    {
        return static::first() ?? static::create([
            'name' => 'REXAR STORE',
            'tagline' => 'Digital Gaming Store',
            'whatsapp' => '6281234567890',
            'email' => 'cs@rexarstore.id',
            'address' => 'Majalengka, Jawa Barat',
            'hours' => '08.00 – 23.00 WIB',
            'instagram' => 'https://instagram.com',
            'tiktok' => 'https://tiktok.com',
            'announcement' => 'Layanan Top Up Otomatis 24 Jam & Marketplace Akun Game Bergaransi Anti-HB',
            'maintenance' => false,
        ]);
    }
}
