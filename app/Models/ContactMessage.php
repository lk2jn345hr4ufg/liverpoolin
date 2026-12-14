<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'subject', 'message', 'locale', 'ip', 'user_agent', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function scopeUnread($q)
    {
        return $q->whereNull('read_at');
    }

    public static function unreadCount(): int
    {
        try {
            return static::unread()->count();
        } catch (\Throwable $e) {
            return 0; // таблица ещё не создана (до migrate)
        }
    }
}
