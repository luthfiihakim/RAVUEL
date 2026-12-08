<?php

namespace Tests\Support;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Scenario;
use App\Models\User;

trait CreatesPayloads
{
    protected function shipmentPayload(?User $customer = null, array $override = []): array
    {
        return array_merge([
            'customer_id' => ($customer ?? User::factory()->create())->id,
            'carrier_id' => Carrier::factory()->create(['is_active' => true])->id,
            'scenario_id' => Scenario::factory()->create(['is_active' => true])->id,
            'origin_location_id' => Location::factory()->create()->id,
            'destination_location_id' => Location::factory()->create()->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 1200.5,
            'volume_cbm' => 12.3,
            'expected_departure_at' => now()->addDays(2)->toIso8601String(),
            'expected_arrival_at' => now()->addDays(20)->toIso8601String(),
            'items' => [
                ['description' => 'Laptops', 'quantity' => 10, 'weight_kg' => 50, 'hs_code' => '8471'],
            ],
        ], $override);
    }
}
