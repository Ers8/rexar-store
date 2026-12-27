<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['actor', 'action', 'detail', 'type'];

    public static function record(string $actor, string $action, ?string $detail = null, string $type = 'info'): self
    {
        return static::create([
            'actor' => $actor,
            'action' => $action,
            'detail' => $detail,
            'type' => $type,
        ]);
    }
}
