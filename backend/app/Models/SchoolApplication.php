<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;

class SchoolApplication extends Model
{
    protected $fillable = [
        'applicant_name', 'applicant_email', 'applicant_phone', 'school_name',
        'requested_slug', 'status', 'reviewed_by', 'reviewed_at', 'decision_reason', 'school_id',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
