<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    const UPDATED_AT = null;

    public const ENTITIES = [
        'shipment' => Shipment::class,
        'carrier' => Carrier::class,
        'location' => Location::class,
        'scenario' => Scenario::class,
        'exception' => ShipmentException::class,
    ];

    protected $guarded = [];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit logs are immutable.'));
        static::deleting(fn () => throw new LogicException('Audit logs cannot be deleted.'));
    }

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entityLabel(): string
    {
        return $this->auditable_type ? class_basename($this->auditable_type) : 'Auth';
    }
}
