<?php

namespace Database\Seeders;

use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ShipmentSeeder extends Seeder
{
    public function run(): void
    {
        if (Shipment::query()->exists()) {
            return;
        }

        $operator = User::where('email', 'operator@cargotrace.test')->firstOrFail();
        $shipments = app(ShipmentService::class);
        $tracking = app(TrackingService::class);
        $now = now()->startOfMinute();

        foreach ($this->rows() as $row) {
            $this->seedShipment($row, $operator, $shipments, $tracking, $now);
        }

        Carbon::setTestNow();
    }

    private function seedShipment(array $row, User $operator, ShipmentService $shipments, TrackingService $tracking, Carbon $now): void
    {
        [$scenario, $email, $carrier, $originCode, $destinationCode, $cargo, $weight, $volume, $startDaysAgo, $transitDays, $progress, $items] = $row;

        $created = $now->copy()->subDays($startDaysAgo);
        $departure = $created->copy()->addDays(2);
        $arrival = $departure->copy()->addDays($transitDays);

        $origin = Location::where('code', $originCode)->firstOrFail();
        $destination = Location::where('code', $destinationCode)->firstOrFail();

        Carbon::setTestNow($created);

        $shipment = $shipments->create([
            'customer_id' => User::where('email', $email)->value('id'),
            'carrier_id' => Carrier::where('code', $carrier)->value('id'),
            'scenario_id' => Scenario::where('code', $scenario)->value('id'),
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => $cargo,
            'weight_kg' => $weight,
            'volume_cbm' => $volume,
            'expected_departure_at' => $departure,
            'expected_arrival_at' => $arrival,
            'items' => collect($items)->map(fn ($item) => [
                'description' => $item[0],
                'quantity' => $item[1],
                'weight_kg' => $item[2],
                'hs_code' => $item[3],
            ])->all(),
        ], $operator);

        $transitStart = $departure->copy()->addHours(8);
        $transitEnd = $progress >= 4 ? $arrival->copy()->subHours(2) : $now;

        $steps = [];

        if ($progress >= 1) {
            $steps[] = $this->statusStep($created->copy()->addHours(6), ShipmentStatus::Booked, 'Booking confirmed with carrier.', $origin);
        }

        if ($progress >= 2) {
            $steps[] = $this->statusStep($departure->copy()->addHour(), ShipmentStatus::PickedUp, 'Cargo picked up and gated in at origin.', $origin);
        }

        if ($progress >= 3) {
            $steps[] = $this->statusStep($transitStart, ShipmentStatus::InTransit, 'Departed origin.', $origin);

            foreach ([0.35, 0.7] as $fraction) {
                $at = $transitStart->copy()->addSeconds((int) (($transitEnd->getTimestamp() - $transitStart->getTimestamp()) * $fraction));

                $steps[] = [
                    $at,
                    [
                        'event_type' => TrackingEventType::Checkpoint->value,
                        'location_name' => 'En route',
                        'latitude' => round((float) $origin->latitude + ((float) $destination->latitude - (float) $origin->latitude) * $fraction, 7),
                        'longitude' => round((float) $origin->longitude + ((float) $destination->longitude - (float) $origin->longitude) * $fraction, 7),
                        'description' => 'Position update during transit.',
                    ],
                ];
            }
        }

        if ($progress >= 4) {
            $steps[] = $this->statusStep($arrival->copy()->subHours(2), ShipmentStatus::Delivered, 'Cargo delivered to consignee.', $destination);
        }

        foreach ($steps as [$at, $data]) {
            Carbon::setTestNow($at);

            $tracking->addEvent($shipment, array_merge($data, ['occurred_at' => $at->toDateTimeString()]), $operator);
        }
    }

    private function statusStep(Carbon $at, ShipmentStatus $status, string $description, Location $location): array
    {
        return [
            $at,
            [
                'event_type' => TrackingEventType::StatusChange->value,
                'status' => $status->value,
                'location_id' => $location->id,
                'description' => $description,
            ],
        ];
    }

    private function rows(): array
    {
        return [
            ['A', 'customer1@cargotrace.test', 'BSF', 'IDJKT', 'NLRTM', 'Furniture', 12500, 48.5, 12, 30, 3, [['Teak dining sets', 120, 6000, '940360'], ['Rattan chairs', 300, 4500, '940153']]],
            ['A', 'customer2@cargotrace.test', 'PML', 'SGSIN', 'DEHAM', 'Electronics', 4200, 22, 45, 28, 4, [['LED monitors', 800, 3000, '852859'], ['Keyboards', 1500, 1200, '847160']]],
            ['A', 'customer1@cargotrace.test', 'TAL', 'MYPKG', 'GBFXT', 'Palm oil derivatives', 20000, 25, 4, 33, 2, [['Refined palm oil drums', 100, 20000, '151190']]],
            ['B', 'customer2@cargotrace.test', 'PML', 'CNSHA', 'USLAX', 'Machinery parts', 9800, 40, 9, 20, 3, [['CNC spare parts', 500, 9800, '848390']]],
            ['B', 'customer1@cargotrace.test', 'PML', 'KRPUS', 'USLAX', 'Industrial robots', 3500, 18, 2, 17, 1, [['Robot arms', 12, 3500, '847950']]],
            ['B', 'customer2@cargotrace.test', 'BSF', 'IDSUB', 'USLAX', 'Coffee beans', 18000, 33, 20, 30, 3, [['Arabica coffee bags', 300, 18000, '090111']]],
            ['C', 'customer1@cargotrace.test', 'ABS', 'SGSIN', 'AUSYD', 'Consumer goods', 7600, 30, 30, 12, 4, [['Kitchenware sets', 2000, 7600, '732393']]],
            ['C', 'customer2@cargotrace.test', 'BSF', 'IDJKT', 'AUMEL', 'Textiles', 5400, 26, 1, 15, 0, [['Cotton garments', 5000, 5400, '620520']]],
            ['C', 'customer1@cargotrace.test', 'ABS', 'MYPKG', 'AUBNE', 'Rubber products', 11000, 36, 8, 13, 3, [['Rubber gaskets', 8000, 11000, '401699']]],
        ];
    }
}
