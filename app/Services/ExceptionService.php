<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(private TrackingService $tracking)
    {
    }

    public function open(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $shipment = Shipment::query()->whereKey($shipment->getKey())->lockForUpdate()->firstOrFail();

            if ($shipment->current_status === ShipmentStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'type' => 'Exceptions cannot be opened on a cancelled shipment.',
                ])->errorBag('exception');
            }

            $type = ExceptionType::from($data['type']);
            $severity = Severity::from($data['severity']);

            $event = $this->tracking->recordSystemEvent(
                $shipment,
                TrackingEventType::Exception,
                "Exception opened: {$type->label()} ({$severity->label()}). {$data['description']}",
                $actor,
                true
            );

            $exception = new ShipmentException([
                'type' => $type,
                'severity' => $severity,
                'description' => $data['description'],
            ]);
            $exception->shipment_id = $shipment->id;
            $exception->tracking_event_id = $event->id;
            $exception->status = ExceptionStatus::Open;
            $exception->detected_at = now();
            $exception->reported_by = $actor->id;
            $exception->save();

            app(AlertService::class)->exceptionOpened($exception->setRelation('shipment', $shipment));

            return $exception;
        });
    }

    public function transition(ShipmentException $exception, ExceptionStatus $next, ?string $notes, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $next, $notes, $actor) {
            $exception = ShipmentException::query()->whereKey($exception->getKey())->lockForUpdate()->firstOrFail();

            if (! $exception->status->canTransitionTo($next)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot change exception status from {$exception->status->label()} to {$next->label()}.",
                ])->errorBag('exception');
            }

            if ($next === ExceptionStatus::Resolved && blank($notes)) {
                throw ValidationException::withMessages([
                    'resolution_notes' => 'Resolution notes are required when resolving an exception.',
                ])->errorBag('exception');
            }

            $exception->status = $next;

            if ($next === ExceptionStatus::Resolved) {
                $exception->resolved_at = now();
                $exception->resolved_by = $actor->id;
                $exception->resolution_notes = $notes;
            }

            $exception->save();

            $shipment = Shipment::findOrFail($exception->shipment_id);

            $this->tracking->recordSystemEvent(
                $shipment,
                TrackingEventType::Exception,
                "Exception {$exception->type->label()} is now {$next->label()}."
                    .($next === ExceptionStatus::Resolved ? " Resolution: {$notes}" : ''),
                $actor,
                true
            );

            if ($next === ExceptionStatus::Resolved) {
                app(AlertService::class)->exceptionResolved($exception->setRelation('shipment', $shipment));
            }

            return $exception;
        });
    }
}
