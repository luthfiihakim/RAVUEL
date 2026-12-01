<?php

namespace Database\Factories;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShipmentExceptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'tracking_event_id' => null,
            'type' => ExceptionType::CustomsHold,
            'severity' => Severity::Medium,
            'status' => ExceptionStatus::Open,
            'description' => fake()->sentence(),
            'detected_at' => now()->subHours(3),
            'reported_by' => User::factory()->operator(),
        ];
    }

    public function status(ExceptionStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
