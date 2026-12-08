<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\AuditLog;
use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

class TickerService
{
    private const TTL_SECONDS = 60;

    public function for(User $user): array
    {
        return Cache::remember('ticker.'.$user->getKey(), self::TTL_SECONDS, fn () => $this->build($user));
    }

    public function forget(User $user): void
    {
        Cache::forget('ticker.'.$user->getKey());
    }

    private function build(User $user): array
    {
        $items = [$this->welcome($user)];

        $items = array_merge($items, $user->isAdmin() || $user->isOperator()
            ? $this->staffItems($user)
            : $this->customerItems($user));

        $unread = $user->unreadNotifications()->count();
        if ($unread > 0) {
            $items[] = $this->item($unread === 1 ? '1 unread notification is waiting for you' : "{$unread} unread notifications are waiting for you", 'info', 'bell', $this->url('notifications.index'));
        }

        return array_merge($items, $this->generalItems());
    }

    private function welcome(User $user): array
    {
        $role = $user->isAdmin() ? 'Administrator' : ($user->isOperator() ? 'Operator' : 'Customer');
        $first = trim(strtok((string) $user->name, ' ') ?: (string) $user->name);

        return $this->item("Welcome back, {$first} · {$role} workspace", 'info', 'user');
    }

    private function staffItems(User $user): array
    {
        $active = $this->activeStatuses();
        $base = fn () => Shipment::query()->visibleTo($user);

        $activeCount = $base()->whereIn('current_status', $active)->count();
        $delayed = $base()->whereIn('current_status', $active)->where('is_delayed', true)->count();
        $openExceptions = ShipmentException::query()
            ->whereIn('status', [ExceptionStatus::Open->value, ExceptionStatus::Investigating->value])
            ->count();
        $deliveredToday = $base()->where('current_status', ShipmentStatus::Delivered->value)->where('delivered_at', '>=', now()->startOfDay())->count();

        $items = [];
        $items[] = $this->item("Network status: {$activeCount} active · {$delayed} delayed · {$openExceptions} open exception(s)", $delayed > 0 || $openExceptions > 0 ? 'warn' : 'ok', $delayed > 0 || $openExceptions > 0 ? 'alert' : 'check', $this->url('dashboard'));

        $worst = $base()->whereIn('current_status', $active)->where('is_delayed', true)->with('scenario')->orderByDesc('delay_minutes')->first();
        if ($worst) {
            $scenario = $worst->scenario?->code ? ' · Scenario '.$worst->scenario->code : '';
            $items[] = $this->item("Most delayed: {$worst->shipment_number} (+{$this->duration((int) $worst->delay_minutes)}{$scenario})", 'warn', 'alert', $this->url('shipments.show', $worst));
        }

        if ($deliveredToday > 0) {
            $items[] = $this->item("{$deliveredToday} shipment(s) delivered today", 'ok', 'check', $this->url('shipments.index'));
        }

        if ($user->isAdmin()) {
            $events = AuditLog::query()->where('created_at', '>=', now()->subDay())->count();
            $items[] = $this->item("{$events} audit event(s) recorded in the last 24 hours", 'info', 'shield', $this->url('audit.index'));
        }

        return $items;
    }

    private function customerItems(User $user): array
    {
        $active = $this->activeStatuses();
        $mine = fn () => Shipment::query()->where('customer_id', $user->getKey());

        $activeCount = $mine()->whereIn('current_status', $active)->count();
        $items = [];

        $items[] = $this->item(
            $activeCount === 0 ? 'You have no active shipments right now' : ($activeCount === 1 ? 'You have 1 active shipment' : "You have {$activeCount} active shipments"),
            'info',
            'box',
            $this->url('shipments.index')
        );

        $late = $mine()->whereIn('current_status', $active)->where('is_delayed', true)->orderByDesc('delay_minutes')->first();
        if ($late) {
            $items[] = $this->item("Delayed: {$late->shipment_number} is running +{$this->duration((int) $late->delay_minutes)} behind its schedule", 'warn', 'alert', $this->url('shipments.show', $late));
        }

        $next = $mine()->whereIn('current_status', $active)->whereNotNull('estimated_arrival_at')->orderBy('estimated_arrival_at')->first();
        if ($next) {
            $items[] = $this->item("Next arrival: {$next->shipment_number} · ETA {$next->estimated_arrival_at->format('d M, H:i')}", 'info', 'clock', $this->url('shipments.show', $next));
        }

        $delivered = $mine()->where('current_status', ShipmentStatus::Delivered->value)->whereNotNull('delivered_at')->orderByDesc('delivered_at')->first();
        if ($delivered) {
            $items[] = $this->item("Last delivered: {$delivered->shipment_number} on {$delivered->delivered_at->format('d M Y')}", 'ok', 'check', $this->url('shipments.show', $delivered));
        }

        return $items;
    }

    private function generalItems(): array
    {
        $items = [];

        $thresholds = Scenario::query()->where('is_active', true)->orderBy('code')->get(['code', 'delay_threshold_hours']);
        if ($thresholds->isNotEmpty()) {
            $text = $thresholds->map(fn ($s) => "{$s->code} {$s->delay_threshold_hours} h")->implode(' · ');
            $items[] = $this->item("Delay thresholds by scenario: {$text}", 'info', 'sliders', $this->url('scenarios.index'));
        }

        $items[] = $this->item('Tracking events are append-only: every update stays on the shipment timeline', 'info', 'shield');
        $items[] = $this->item('Open the Map to follow planned route, travelled path and current position', 'info', 'map', $this->url('map.index'));

        return $items;
    }

    private function activeStatuses(): array
    {
        return [
            ShipmentStatus::Created->value,
            ShipmentStatus::Booked->value,
            ShipmentStatus::PickedUp->value,
            ShipmentStatus::InTransit->value,
        ];
    }

    private function duration(int $minutes): string
    {
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $mins = $minutes % 60;

        if ($days > 0) {
            return "{$days} d {$hours} h";
        }

        return $hours > 0 ? "{$hours} h {$mins} min" : "{$mins} min";
    }

    private function url(string $name, mixed $parameter = null): ?string
    {
        if (! Route::has($name)) {
            return null;
        }

        return $parameter === null ? route($name) : route($name, $parameter);
    }

    private function item(string $text, string $tone, string $icon, ?string $url = null): array
    {
        return ['text' => $text, 'tone' => $tone, 'icon' => $icon, 'url' => $url];
    }
}
