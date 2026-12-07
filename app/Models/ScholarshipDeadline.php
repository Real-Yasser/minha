<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipDeadline extends Model
{
    public const TYPES = ['application_opens', 'application', 'offer_required', 'documents', 'scholarship_form', 'results', 'other'];

    protected $guarded = ['id', 'scholarship_id'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'is_estimated' => 'boolean'];
    }

    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    public function dependsOn(): BelongsTo
    {
        return $this->belongsTo(self::class, 'depends_on_id');
    }

    public function label(): string
    {
        return (app()->getLocale() === 'ar' ? $this->label_ar : $this->label_en) ?: ($this->label_en ?: $this->label_ar);
    }
}
