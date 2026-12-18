<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

class School extends Model
{
    protected $fillable = [
        'name', 'slug', 'status', 'owner_user_id', 'approved_by', 'approved_at', 'status_reason',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(SchoolApplication::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot(['id', 'branch_id', 'role', 'is_active'])->withTimestamps();
    }
}
