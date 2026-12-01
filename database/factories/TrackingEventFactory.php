<?php

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TrackingEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'event_type' => TrackingEventType::Checkpoint,
            'status_after' => ShipmentStatus::InTransit,
            'location_id' => null,
            'location_name' => fake()->city(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'occurred_at' => now()->subHours(2),
            'description' => fake()->sentence(),
            'is_exception' => false,
            'created_by' => User::factory()->operator(),
        ];
    }
}
