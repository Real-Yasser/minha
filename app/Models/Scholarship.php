<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Scholarship extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const LEVELS = ['bachelor', 'master', 'phd', 'other'];

    protected $guarded = ['id', 'status', 'submitted_by'];

    protected function casts(): array
    {
        return [
            // true = covered, false = stated as not covered, null = unknown
            'covers_tuition' => 'boolean',
            'covers_stipend' => 'boolean',
            'covers_housing' => 'boolean',
            'covers_flights' => 'boolean',
            'deadline' => 'date',
            'eligible_nationalities' => 'array',
            'min_average_percent' => 'decimal:2',
            'requires_english_proof' => 'boolean',
            'accepts_moi' => 'boolean',
            'last_verified_at' => 'date',
        ];
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function deadlines(): HasMany
    {
        return $this->hasMany(ScholarshipDeadline::class)->orderByRaw('due_on IS NULL')->orderBy('due_on')->orderBy('id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** Not verified for 180+ days (or never): the page should say so. */
    public function isStale(): bool
    {
        return $this->last_verified_at === null || $this->last_verified_at->lt(now()->subDays(180));
    }

    public function countryLabel(): string
    {
        return \App\Support\Countries::label($this->country) ?? __('Several countries');
    }

    /** Title in the current app locale, falling back to the other language. */
    public function title(): string
    {
        return (app()->getLocale() === 'ar' ? $this->title_ar : $this->title_en) ?: ($this->title_en ?: $this->title_ar);
    }
}
