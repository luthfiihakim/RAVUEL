<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Shipment extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    public const SORTABLE = ['created_at', 'expected_arrival_at', 'shipment_number', 'delay_minutes'];

    protected $fillable = [
        'customer_id',
        'carrier_id',
        'scenario_id',
        'origin_location_id',
        'destination_location_id',
        'cargo_type',
        'weight_kg',
        'volume_cbm',
        'expected_departure_at',
        'expected_arrival_at',
    ];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:2',
            'volume_cbm' => 'decimal:3',
            'expected_departure_at' => 'datetime',
            'expected_arrival_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'delivered_at' => 'datetime',
            'current_status' => ShipmentStatus::class,
            'is_delayed' => 'boolean',
            'delay_minutes' => 'integer',
            'delay_severity' => Severity::class,
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return $query;
        }

        return $query->where('customer_id', $user->id);
    }

    public function scopeApplyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn (Builder $q, $value) => $q->where('current_status', $value))
            ->when($filters['carrier_id'] ?? null, fn (Builder $q, $value) => $q->where('carrier_id', $value))
            ->when($filters['scenario_id'] ?? null, fn (Builder $q, $value) => $q->where('scenario_id', $value))
            ->when($filters['origin_location_id'] ?? null, fn (Builder $q, $value) => $q->where('origin_location_id', $value))
            ->when($filters['destination_location_id'] ?? null, fn (Builder $q, $value) => $q->where('destination_location_id', $value))
            ->when(
                array_key_exists('is_delayed', $filters) && $filters['is_delayed'] !== null,
                fn (Builder $q) => $q->where('is_delayed', (bool) $filters['is_delayed'])
            )
            ->when($filters['search'] ?? null, function (Builder $q, $value) {
                $like = '%'.addcslashes($value, '%_\\').'%';

                $q->where(function (Builder $inner) use ($like) {
                    $inner->where('shipment_number', 'like', $like)
                        ->orWhere('cargo_type', 'like', $like)
                        ->orWhereHas('customer', fn (Builder $customer) => $customer
                            ->where('name', 'like', $like)
                            ->orWhere('company_name', 'like', $like));
                });
            })
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $q, $value) => $q->where('expected_arrival_at', '>=', Carbon::parse($value)->startOfDay())
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $q, $value) => $q->where('expected_arrival_at', '<=', Carbon::parse($value)->endOfDay())
            );
    }

    public function scopeApplySort(Builder $query, ?string $sort): Builder
    {
        $sort = $sort ?: '-created_at';
        $column = ltrim($sort, '-');

        if (! in_array($column, self::SORTABLE, true)) {
            $column = 'created_at';
        }

        return $query
            ->orderBy($column, str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->orderByDesc('id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(Scenario::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->orderByDesc('detected_at')->orderByDesc('id');
    }

    public function currentLocationEvent(): ?TrackingEvent
    {
        return $this->trackingEvents()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->reorder()
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->first();
    }
}
