<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Audit log entries are append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Audit log entries are append-only.');
        });
    }

    protected $fillable = [
        'actor_user_id', 'school_id', 'branch_id', 'event', 'subject_type',
        'subject_id', 'metadata', 'ip_address', 'user_agent', 'created_at',
    ];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'created_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
