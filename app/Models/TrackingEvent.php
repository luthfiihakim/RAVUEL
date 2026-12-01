<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class TrackingEvent extends Model
{
    use HasFactory;

    const UPDATED_AT = null;

    protected $fillable = [
        'event_type',
        'status_after',
        'location_id',
        'location_name',
        'latitude',
        'longitude',
        'occurred_at',
        'description',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Tracking events are immutable.'));
        static::deleting(fn () => throw new LogicException('Tracking events cannot be deleted.'));
    }

    protected function casts(): array
    {
        return [
            'event_type' => TrackingEventType::class,
            'status_after' => ShipmentStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'occurred_at' => 'datetime',
            'is_exception' => 'boolean',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
