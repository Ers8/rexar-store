<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameAccount extends Model
{
    public const SCREENSHOT_SLOTS = [
        'profil' => 'Screenshot Profil',
        'skin' => 'Koleksi Skin',
        'bind' => 'Status Bind Utama',
        'wr' => 'Informasi Winrate (WR)',
    ];

    public const SCREENSHOT_SHORT_LABELS = [
        'profil' => 'Profil',
        'skin' => 'Skin',
        'bind' => 'Bind',
        'wr' => 'WR',
    ];

    /** Key slot lama yang masih dipakai data tersimpan sebelum slot Unbind diganti WR. */
    public const LEGACY_SCREENSHOT_KEYS = [
        'wr' => 'unbind',
    ];

    protected $fillable = [
        'code', 'game', 'game_code', 'title', 'hero', 'skin', 'wr',
        'tier', 'tier_full', 'bind', 'images', 'price', 'status',
    ];

    protected function casts(): array
    {
        return [
            'hero' => 'integer',
            'skin' => 'integer',
            'price' => 'integer',
            'images' => 'array',
        ];
    }

    /**
     * Daftar screenshot akun yang siap dipakai frontend (urut sesuai slot galeri).
     *
     * @return array<int, array{key: string, label: string, short: string, url: string}>
     */
    public function screenshots(): array
    {
        $images = is_array($this->images) ? $this->images : [];
        $list = [];

        foreach (self::SCREENSHOT_SLOTS as $key => $label) {
            $legacyKey = self::LEGACY_SCREENSHOT_KEYS[$key] ?? null;
            $path = $images[$key] ?? ($legacyKey ? ($images[$legacyKey] ?? null) : null);
            if (is_string($path) && $path !== '') {
                $list[] = [
                    'key' => $key,
                    'label' => $label,
                    'short' => self::SCREENSHOT_SHORT_LABELS[$key] ?? ucfirst($key),
                    'url' => asset('storage/' . ltrim($path, '/')),
                ];
            }
        }

        return $list;
    }
}
