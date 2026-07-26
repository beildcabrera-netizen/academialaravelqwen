<?php

namespace App\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicPromotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'type',
        'value',
        'applies_to',
        'valid_from',
        'valid_until',
        'max_uses',
        'current_uses',
        'min_seniority_months',
        'max_seniority_months',
        'conditions',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'max_uses' => 'integer',
        'current_uses' => 'integer',
        'min_seniority_months' => 'integer',
        'max_seniority_months' => 'integer',
        'conditions' => 'array',
        'is_active' => 'boolean',
    ];

    public function payments(): HasMany
    {
        return $this->hasMany(AcademicPayment::class);
    }

    public function getIsCurrentlyValidAttribute(): bool
    {
        $now = now();
        return $this->is_active
            && $now->between($this->valid_from, $this->valid_until)
            && ($this->max_uses === null || $this->current_uses < $this->max_uses);
    }
}
