<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'title', 'message', 'type', 'is_read'])]
class Notification extends Model
{
    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }

    /** Cara singkat membuat notifikasi untuk seorang pengguna. */
    public static function notify(int $userId, string $title, string $message, string $type = 'general'): self
    {
        return static::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
