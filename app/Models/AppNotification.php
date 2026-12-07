<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function text(): string
    {
        return app()->getLocale() === 'ar' ? $this->message_ar : $this->message_en;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
