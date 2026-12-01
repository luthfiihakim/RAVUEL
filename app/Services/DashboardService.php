<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Models\Scenario;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class DashboardService
{
    private const STATUS_COLORS = [
        'CREATED' => '#C3CDDA',
        'BOOKED' => '#56B4E9',
        'PICKED_UP' => '#CC79A7',
        'IN_TRANSIT' => '#0A64A8',
        'DELIVERED' => '#009E73',
        'CANCELLED' => '#46566D',
    ];

    public function summary(User $user): array
    {
        $statusCounts = Shipment::query()
            ->visibleTo($user)
            ->selectRaw('current_status, COUNT(*) AS aggregate')
            ->groupBy('current_status')
            ->pluck('aggregate', 'current_status')
            ->map(fn ($count) => (int) $count);

        $scenarios = $this->scenarios($user);
        $delivered = (int) ($statusCounts[ShipmentStatus::Delivered->value] ?? 0);
        $deliveredOnTime = (int) Shipment::query()
            ->visibleTo($user)
            ->where('current_status', ShipmentStatus::Delivered->value)
            ->where('is_delayed', false)
            ->count();

        $activeStatuses = [
            ShipmentStatus::Created->value,
            ShipmentStatus::Booked->value,
            ShipmentStatus::PickedUp->value,
            ShipmentStatus::InTransit->value,
        ];

        return [
            'kpis' => [
                'total' => (int) $statusCounts->sum(),
                'active' => (int) collect($activeStatuses)->sum(fn ($status) => $statusCounts[$status] ?? 0),
                'delivered' => $delivered,
                'delayed_active' => Shipment::query()->visibleTo($user)->whereIn('current_status', $activeStatuses)->where('is_delayed', true)->count(),
                'open_exceptions' => $this->exceptionsFor($user)->whereIn('status', [ExceptionStatus::Open->value, ExceptionStatus::Investigating->value])->count(),
                'on_time_rate' => $delivered > 0 ? round($deliveredOnTime / $delivered * 100, 1) : null,
            ],
            'scenarios' => $scenarios,
            'charts' => [
                'status' => $this->statusChart($statusCounts),
                'monthly' => $this->monthlyChart($user),
                'exceptions' => $this->exceptionChart($user),
            ],
            'attention' => Shipment::query()
                ->visibleTo($user)
                ->whereIn('current_status', $activeStatuses)
                ->where('is_delayed', true)
                ->with(['customer', 'scenario'])
                ->orderByDesc('delay_minutes')
                ->limit(5)
                ->get(),
        ];
    }

    private function scenarios(User $user): array
    {
        $stats = Shipment::query()
            ->visibleTo($user)
            ->selectRaw(
                "scenario_id,
                COUNT(*) AS total,
                SUM(CASE WHEN current_status = 'DELIVERED' THEN 1 ELSE 0 END) AS delivered,
                SUM(CASE WHEN current_status = 'DELIVERED' AND is_delayed = 0 THEN 1 ELSE 0 END) AS delivered_on_time,
                SUM(CASE WHEN is_delayed = 1 THEN 1 ELSE 0 END) AS delayed_count,
                AVG(CASE WHEN is_delayed = 1 THEN delay_minutes END) AS avg_delay"
            )
            ->groupBy('scenario_id')
            ->get()
            ->keyBy('scenario_id');

        $resolution = $this->exceptionsFor($user)
            ->whereNotNull('resolved_at')
            ->with('shipment:id,scenario_id')
            ->get(['id', 'shipment_id', 'detected_at', 'resolved_at'])
            ->groupBy(fn (ShipmentException $e) => $e->shipment->scenario_id)
            ->map(fn ($group) => (int) round($group->avg(fn ($e) => $e->detected_at->diffInMinutes($e->resolved_at, true))));

        $rows = Scenario::query()->orderBy('code')->get()->map(function (Scenario $scenario) use ($stats, $resolution) {
            $row = $stats->get($scenario->id);
            $delivered = (int) ($row->delivered ?? 0);
            $avgDelay = $row?->avg_delay !== null ? (int) round((float) $row->avg_delay) : null;
            $avgResolution = $resolution->get($scenario->id);

            return [
                'code' => $scenario->code,
                'name' => $scenario->name,
                'route_label' => $scenario->route_label,
                'threshold_hours' => $scenario->delay_threshold_hours,
                'kpi' => $scenario->kpi->value,
                'kpi_label' => $scenario->kpi->label(),
                'total' => (int) ($row->total ?? 0),
                'delivered' => $delivered,
                'delayed' => (int) ($row->delayed_count ?? 0),
                'on_time_rate' => $delivered > 0 ? round(((int) $row->delivered_on_time) / $delivered * 100, 1) : null,
                'avg_delay_minutes' => $avgDelay,
                'avg_delay_human' => $avgDelay === null ? null : $this->human($avgDelay),
                'avg_resolution_minutes' => $avgResolution,
                'avg_resolution_human' => $avgResolution === null ? null : $this->human($avgResolution),
            ];
        });

        if (! $user->isAdmin() && ! $user->isOperator()) {
            $rows = $rows->filter(fn ($row) => $row['total'] > 0);
        }

        return $rows->values()->all();
    }

    private function statusChart($counts): array
    {
        $labels = [];
        $values = [];
        $colors = [];

        foreach (ShipmentStatus::cases() as $status) {
            $labels[] = $status->label();
            $values[] = (int) ($counts[$status->value] ?? 0);
            $colors[] = self::STATUS_COLORS[$status->value];
        }

        return compact('labels', 'values', 'colors');
    }

    private function monthlyChart(User $user): array
    {
        $start = now()->startOfMonth()->subMonths(5);

        $counts = Shipment::query()
            ->visibleTo($user)
            ->where('created_at', '>=', $start)
            ->pluck('created_at')
            ->countBy(fn ($date) => Carbon::parse($date)->format('Y-m'));

        $labels = [];
        $values = [];

        for ($i = 0; $i < 6; $i++) {
            $month = $start->copy()->addMonths($i);
            $labels[] = $month->format('M Y');
            $values[] = (int) ($counts[$month->format('Y-m')] ?? 0);
        }

        return compact('labels', 'values');
    }

    private function exceptionChart(User $user): array
    {
        $counts = $this->exceptionsFor($user)
            ->selectRaw('type, COUNT(*) AS aggregate')
            ->groupBy('type')
            ->pluck('aggregate', 'type');

        $labels = [];
        $values = [];

        foreach (ExceptionType::cases() as $type) {
            $labels[] = $type->label();
            $values[] = (int) ($counts[$type->value] ?? 0);
        }

        return compact('labels', 'values');
    }

    private function exceptionsFor(User $user): Builder
    {
        return ShipmentException::query()->whereHas('shipment', fn (Builder $q) => $q->visibleTo($user));
    }

    private function human(int $minutes): string
    {
        return intdiv($minutes, 60).' h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).' min';
    }
}
