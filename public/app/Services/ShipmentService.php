<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    private const DATE_FIELDS = ['expected_departure_at', 'expected_arrival_at'];

    public function __construct(private TrackingService $tracking, private EtaService $eta)
    {
    }

    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $data = $this->normalizeDates($data);
            $items = $data['items'];
            unset($data['items']);

            $shipment = new Shipment($data);
            $shipment->shipment_number = $this->generateNumber();
            $shipment->created_by = $actor->id;
            $shipment->current_status = ShipmentStatus::Created;
            $shipment->estimated_arrival_at = $data['expected_arrival_at'];
            $shipment->save();

            $shipment->items()->createMany($items);

            $this->tracking->recordCreated($shipment, $actor);

            return $shipment;
        });
    }

    public function update(Shipment $shipment, array $data): Shipment
    {
        return DB::transaction(function () use ($shipment, $data) {
            $data = $this->normalizeDates($data);
            $items = $data['items'] ?? null;
            unset($data['items']);

            $shipment->update($data);

            if ($items !== null) {
                $shipment->items()->delete();
                $shipment->items()->createMany($items);
            }

            $this->eta->refresh($shipment->load('scenario'));

            return $shipment;
        });
    }

    public function updateEta(Shipment $shipment, string $newEta, string $reason, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $newEta, $reason, $actor) {
            $shipment = Shipment::query()->whereKey($shipment->getKey())->lockForUpdate()->firstOrFail();

            if ($shipment->current_status->isTerminal()) {
                throw ValidationException::withMessages([
                    'estimated_arrival_at' => "ETA cannot be changed for a {$shipment->current_status->label()} shipment.",
                ]);
            }

            $new = Carbon::parse($newEta)->setTimezone(config('app.timezone'))->startOfSecond();
            $old = $shipment->estimated_arrival_at;

            if ($new->lte($shipment->expected_departure_at)) {
                throw ValidationException::withMessages([
                    'estimated_arrival_at' => 'Estimated arrival must be after the expected departure.',
                ]);
            }

            if ($new->equalTo($old)) {
                throw ValidationException::withMessages([
                    'estimated_arrival_at' => 'The new ETA is the same as the current ETA.',
                ]);
            }

            $shipment->estimated_arrival_at = $new;
            $shipment->save();

            $this->eta->refresh($shipment);

            $this->tracking->recordSystemEvent(
                $shipment,
                TrackingEventType::EtaUpdate,
                "ETA changed from {$old->format('d M Y H:i')} to {$new->format('d M Y H:i')}. Reason: {$reason}",
                $actor
            );

            return $shipment;
        });
    }

    private function normalizeDates(array $data): array
    {
        foreach (self::DATE_FIELDS as $field) {
            if (isset($data[$field])) {
                $data[$field] = Carbon::parse($data[$field])->setTimezone(config('app.timezone'));
            }
        }

        return $data;
    }

    private function generateNumber(): string
    {
        do {
            $number = 'CT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (Shipment::withTrashed()->where('shipment_number', $number)->exists());

        return $number;
    }
}
