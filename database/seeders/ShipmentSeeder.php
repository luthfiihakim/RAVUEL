<?php

namespace Database\Seeders;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ExceptionService;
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
        $now = now()->startOfMinute();

        foreach ($this->rows() as $row) {
            $this->seedShipment($row, $operator, $now);
        }

        Carbon::setTestNow();
    }

    private function seedShipment(array $row, User $operator, Carbon $now): void
    {
        $shipments = app(ShipmentService::class);
        $tracking = app(TrackingService::class);
        $exceptions = app(ExceptionService::class);

        $progress = $row['progress'];
        $created = $now->copy()->subDays($row['started']);
        $departure = $created->copy()->addDays(2);
        $arrival = $departure->copy()->addDays($row['transit']);

        $origin = Location::where('code', $row['origin'])->firstOrFail();
        $destination = Location::where('code', $row['destination'])->firstOrFail();

        Carbon::setTestNow($created);

        $shipment = $shipments->create([
            'customer_id' => User::where('email', $row['customer'])->value('id'),
            'carrier_id' => Carrier::where('code', $row['carrier'])->value('id'),
            'scenario_id' => Scenario::where('code', $row['scenario'])->value('id'),
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => $row['cargo'],
            'weight_kg' => $row['weight'],
            'volume_cbm' => $row['volume'],
            'expected_departure_at' => $departure,
            'expected_arrival_at' => $arrival,
            'items' => collect($row['items'])->map(fn ($item) => [
                'description' => $item[0],
                'quantity' => $item[1],
                'weight_kg' => $item[2],
                'hs_code' => $item[3],
            ])->all(),
        ], $operator);

        $transitStart = $departure->copy()->addHours(8);
        $deliveryAt = $arrival->copy()->addHours($row['delivery_offset'] ?? -2);
        $transitEnd = $progress >= 4 ? $deliveryAt : $now;

        $steps = [];

        $statusStep = function (Carbon $at, ShipmentStatus $status, string $description, Location $location) use (&$steps, $tracking, $shipment, $operator) {
            $steps[] = [$at, fn () => $tracking->addEvent($shipment, [
                'event_type' => TrackingEventType::StatusChange->value,
                'status' => $status->value,
                'location_id' => $location->id,
                'description' => $description,
                'occurred_at' => $at->toDateTimeString(),
            ], $operator)];
        };

        if ($progress >= 1) {
            $statusStep($created->copy()->addHours(6), ShipmentStatus::Booked, 'Booking confirmed with carrier.', $origin);
        }

        if ($progress >= 2) {
            $statusStep($departure->copy()->addHour(), ShipmentStatus::PickedUp, 'Cargo picked up and gated in at origin.', $origin);
        }

        if ($progress >= 3) {
            $statusStep($transitStart, ShipmentStatus::InTransit, 'Departed origin.', $origin);

            foreach ([0.35, 0.7] as $fraction) {
                $at = $this->at($transitStart, $transitEnd, $fraction);

                $steps[] = [$at, fn () => $tracking->addEvent($shipment, [
                    'event_type' => TrackingEventType::Checkpoint->value,
                    'location_name' => 'En route',
                    'latitude' => round((float) $origin->latitude + ((float) $destination->latitude - (float) $origin->latitude) * $fraction, 7),
                    'longitude' => round((float) $origin->longitude + ((float) $destination->longitude - (float) $origin->longitude) * $fraction, 7),
                    'description' => 'Position update during transit.',
                    'occurred_at' => $at->toDateTimeString(),
                ], $operator)];
            }
        }

        if (isset($row['eta_shift'])) {
            $at = $this->at($transitStart, $transitEnd, 0.5);
            $newEta = $arrival->copy()->addHours($row['eta_shift']);

            $steps[] = [$at, fn () => $shipments->updateEta(
                $shipment,
                $newEta->toDateTimeString(),
                $row['eta_reason'],
                $operator
            )];
        }

        foreach ($row['exceptions'] ?? [] as $spec) {
            $openAt = $this->at($transitStart, $transitEnd, $spec['at']);
            $holder = new \stdClass();

            $steps[] = [$openAt, function () use ($holder, $exceptions, $shipment, $spec, $operator) {
                $holder->exception = $exceptions->open($shipment, [
                    'type' => $spec['type']->value,
                    'severity' => $spec['severity']->value,
                    'description' => $spec['description'],
                ], $operator);
            }];

            $cursor = $openAt;

            foreach ($spec['then'] as [$status, $afterHours, $notes]) {
                $cursor = $cursor->copy()->addHours($afterHours);

                $steps[] = [$cursor, fn () => $exceptions->transition($holder->exception, $status, $notes, $operator)];
            }
        }

        if ($progress >= 4) {
            $statusStep($deliveryAt, ShipmentStatus::Delivered, 'Cargo delivered to consignee.', $destination);
        }

        usort($steps, fn ($a, $b) => $a[0]->getTimestamp() <=> $b[0]->getTimestamp());

        foreach ($steps as [$at, $action]) {
            Carbon::setTestNow($at);

            $action();
        }
    }

    private function at(Carbon $start, Carbon $end, float $fraction): Carbon
    {
        return $start->copy()->addSeconds((int) (($end->getTimestamp() - $start->getTimestamp()) * $fraction));
    }

    private function rows(): array
    {
        return [
            [
                'scenario' => 'A', 'customer' => 'customer1@cargotrace.test', 'carrier' => 'BSF', 'origin' => 'IDJKT', 'destination' => 'NLRTM',
                'cargo' => 'Furniture', 'weight' => 12500, 'volume' => 48.5, 'started' => 12, 'transit' => 30, 'progress' => 3,
                'eta_shift' => 10, 'eta_reason' => 'Vessel schedule changed after port omission.',
                'exceptions' => [[
                    'at' => 0.8, 'type' => ExceptionType::CustomsHold, 'severity' => Severity::Medium,
                    'description' => 'Container selected for customs inspection at transshipment hub.', 'then' => [],
                ]],
                'items' => [['Teak dining sets', 120, 6000, '940360'], ['Rattan chairs', 300, 4500, '940153']],
            ],
            [
                'scenario' => 'A', 'customer' => 'customer2@cargotrace.test', 'carrier' => 'PML', 'origin' => 'SGSIN', 'destination' => 'DEHAM',
                'cargo' => 'Electronics', 'weight' => 4200, 'volume' => 22, 'started' => 45, 'transit' => 28, 'progress' => 4,
                'items' => [['LED monitors', 800, 3000, '852859'], ['Keyboards', 1500, 1200, '847160']],
            ],
            [
                'scenario' => 'A', 'customer' => 'customer1@cargotrace.test', 'carrier' => 'TAL', 'origin' => 'MYPKG', 'destination' => 'GBFXT',
                'cargo' => 'Palm oil derivatives', 'weight' => 20000, 'volume' => 25, 'started' => 4, 'transit' => 33, 'progress' => 2,
                'items' => [['Refined palm oil drums', 100, 20000, '151190']],
            ],
            [
                'scenario' => 'B', 'customer' => 'customer2@cargotrace.test', 'carrier' => 'PML', 'origin' => 'CNSHA', 'destination' => 'USLAX',
                'cargo' => 'Machinery parts', 'weight' => 9800, 'volume' => 40, 'started' => 9, 'transit' => 20, 'progress' => 3,
                'eta_shift' => 20, 'eta_reason' => 'Typhoon rerouting added extra sailing time.',
                'exceptions' => [[
                    'at' => 0.6, 'type' => ExceptionType::WeatherDelay, 'severity' => Severity::High,
                    'description' => 'Vessel slowed down to avoid severe weather on the Pacific route.',
                    'then' => [[ExceptionStatus::Investigating, 6, null]],
                ]],
                'items' => [['CNC spare parts', 500, 9800, '848390']],
            ],
            [
                'scenario' => 'B', 'customer' => 'customer1@cargotrace.test', 'carrier' => 'PML', 'origin' => 'KRPUS', 'destination' => 'USLAX',
                'cargo' => 'Industrial robots', 'weight' => 3500, 'volume' => 18, 'started' => 2, 'transit' => 17, 'progress' => 1,
                'items' => [['Robot arms', 12, 3500, '847950']],
            ],
            [
                'scenario' => 'B', 'customer' => 'customer2@cargotrace.test', 'carrier' => 'BSF', 'origin' => 'IDSUB', 'destination' => 'USLAX',
                'cargo' => 'Coffee beans', 'weight' => 18000, 'volume' => 33, 'started' => 20, 'transit' => 30, 'progress' => 3,
                'eta_shift' => 5, 'eta_reason' => 'Short waiting time for berth at transshipment port.',
                'exceptions' => [[
                    'at' => 0.3, 'type' => ExceptionType::PortCongestion, 'severity' => Severity::Low,
                    'description' => 'Berth queue at transshipment port.',
                    'then' => [
                        [ExceptionStatus::Investigating, 4, null],
                        [ExceptionStatus::Resolved, 20, 'Berth allocated and cargo transferred to the next vessel.'],
                    ],
                ]],
                'items' => [['Arabica coffee bags', 300, 18000, '090111']],
            ],
            [
                'scenario' => 'C', 'customer' => 'customer1@cargotrace.test', 'carrier' => 'ABS', 'origin' => 'SGSIN', 'destination' => 'AUSYD',
                'cargo' => 'Consumer goods', 'weight' => 7600, 'volume' => 30, 'started' => 30, 'transit' => 12, 'progress' => 4,
                'delivery_offset' => 15,
                'eta_shift' => 15, 'eta_reason' => 'Waiting for corrected import documents.',
                'exceptions' => [[
                    'at' => 0.4, 'type' => ExceptionType::DocumentationIssue, 'severity' => Severity::Medium,
                    'description' => 'Commercial invoice did not match the packing list.',
                    'then' => [[ExceptionStatus::Resolved, 10, 'Corrected invoice submitted and accepted by the broker.']],
                ]],
                'items' => [['Kitchenware sets', 2000, 7600, '732393']],
            ],
            [
                'scenario' => 'C', 'customer' => 'customer2@cargotrace.test', 'carrier' => 'BSF', 'origin' => 'IDJKT', 'destination' => 'AUMEL',
                'cargo' => 'Textiles', 'weight' => 5400, 'volume' => 26, 'started' => 1, 'transit' => 15, 'progress' => 0,
                'items' => [['Cotton garments', 5000, 5400, '620520']],
            ],
            [
                'scenario' => 'C', 'customer' => 'customer1@cargotrace.test', 'carrier' => 'ABS', 'origin' => 'MYPKG', 'destination' => 'AUBNE',
                'cargo' => 'Rubber products', 'weight' => 11000, 'volume' => 36, 'started' => 8, 'transit' => 13, 'progress' => 3,
                'eta_shift' => 30, 'eta_reason' => 'Import permit renewal still pending at destination.',
                'exceptions' => [[
                    'at' => 0.5, 'type' => ExceptionType::DocumentationIssue, 'severity' => Severity::High,
                    'description' => 'Import permit expired before arrival.', 'then' => [],
                ]],
                'items' => [['Rubber gaskets', 8000, 11000, '401699']],
            ],
        ];
    }
}
