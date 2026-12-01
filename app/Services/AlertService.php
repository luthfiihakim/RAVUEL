<?php

namespace App\Services;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Notifications\ShipmentAlert;
use App\Support\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class AlertService
{
    public function delayed(Shipment $shipment, Severity $severity): void
    {
        $this->send($this->recipients($shipment, true), [
            'kind' => 'delayed',
            'severity' => $severity->value,
            'title' => "Shipment {$shipment->shipment_number} is delayed",
            'message' => "Delay is now {$this->minutes($shipment->delay_minutes)} ({$severity->label()} severity).",
        ], $shipment);
    }

    public function exceptionOpened(ShipmentException $exception): void
    {
        $shipment = $exception->shipment;

        $this->send($this->recipients($shipment, true), [
            'kind' => 'exception_opened',
            'severity' => $exception->severity->value,
            'title' => "Exception on {$shipment->shipment_number}",
            'message' => "{$exception->type->label()} ({$exception->severity->label()}): {$exception->description}",
        ], $shipment);
    }

    public function exceptionResolved(ShipmentException $exception): void
    {
        $shipment = $exception->shipment;

        $this->send($this->recipients($shipment, true), [
            'kind' => 'exception_resolved',
            'severity' => null,
            'title' => "Exception resolved on {$shipment->shipment_number}",
            'message' => "{$exception->type->label()} was resolved.",
        ], $shipment);
    }

    public function statusChanged(Shipment $shipment, ShipmentStatus $status): void
    {
        $this->send($this->recipients($shipment, false), [
            'kind' => 'status_changed',
            'severity' => null,
            'title' => "Shipment {$shipment->shipment_number} update",
            'message' => "Status is now {$status->label()}.",
        ], $shipment);
    }

    private function recipients(Shipment $shipment, bool $includeStaff): Collection
    {
        $users = collect([$shipment->customer]);

        if ($includeStaff) {
            $users = $users->merge(
                User::query()->whereIn('role', [UserRole::Admin->value, UserRole::Operator->value])->get()
            );
        }

        return $users->filter()->unique('id')->reject(fn (User $user) => $user->id === Auth::id())->values();
    }

    private function send(Collection $users, array $payload, Shipment $shipment): void
    {
        if (! AuditLogger::enabled()) {
            return;
        }

        $payload['shipment_id'] = $shipment->id;
        $payload['shipment_number'] = $shipment->shipment_number;

        foreach ($users as $user) {
            $user->notify(new ShipmentAlert($payload));
        }
    }

    private function minutes(?int $minutes): string
    {
        $minutes ??= 0;

        return intdiv($minutes, 60).' h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).' min';
    }
}
