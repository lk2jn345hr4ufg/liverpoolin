<?php

namespace App\Models;

use App\Support\Loc;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    public const STATUSES = ['pending' => 'На модерации', 'approved' => 'Одобрен', 'spam' => 'Спам'];

    protected $fillable = [
        'commentable_type', 'commentable_id', 'parent_id', 'name', 'email', 'body',
        'status', 'is_admin', 'locale', 'ip', 'user_agent', 'approved_at',
    ];

    protected $casts = [
        'is_admin'    => 'boolean',
        'approved_at' => 'datetime',
    ];

    public function commentable()
    {
        return $this->morphTo();
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(self::class, 'parent_id')->where('status', 'approved')->oldest();
    }

    public function scopeApproved($q)
    {
        return $q->where('status', 'approved');
    }

    public function scopePending($q)
    {
        return $q->where('status', 'pending');
    }

    public function approve(): void
    {
        $this->forceFill(['status' => 'approved', 'approved_at' => $this->approved_at ?? now()])->save();
    }

    public static function pendingCount(): int
    {
        try {
            return static::pending()->count();
        } catch (\Throwable $e) {
            return 0; // таблицы ещё нет (до migrate)
        }
    }

    /** Заголовок материала (русский) — для админки. */
    public function targetTitle(): string
    {
        $t = $this->commentable;

        if (! $t) {
            return '— материал удалён —';
        }

        return (string) ($t instanceof Article
            ? ($t->getRawOriginal('edited_title') ?: $t->getRawOriginal('original_title'))
            : $t->getRawOriginal('title'));
    }

    /** Ссылка на комментарий на сайте (на языке, с которого он оставлен). */
    public function publicUrl(): ?string
    {
        $t = $this->commentable;

        if (! $t || $t->status !== 'published') {
            return null;
        }

        $name = $t instanceof Article ? 'article.show' : 'posts.show';

        return Loc::route($name, $t, $this->locale) . '#comment-' . $this->id;
    }
}
