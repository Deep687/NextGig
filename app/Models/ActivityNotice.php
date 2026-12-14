<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityNotice extends Model
{
    protected $fillable = ['user_id', 'body', 'href'];

    public static function send(int $userId, string $body, string $href): void
    {
        self::create(['user_id' => $userId, 'body' => $body, 'href' => $href]);
    }
}
