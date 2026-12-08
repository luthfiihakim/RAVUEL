<?php

namespace App\Services;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\Scenario;
use App\Models\Shipment;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class EtaService
{
    public const LOW_LIMIT_HOURS = 6;

    public function calculate(CarbonInterface $expected, CarbonInterface $effective, int $thresholdHours): array
    {
        $seconds = $effective->getTimestamp() - $expected->getTimestamp();

        if ($seconds <= 0) {
            return ['is_delayed' => false, 'delay_minutes' => 0, 'severity' => null];
        }

        $severity = match (true) {
            $seconds > $thresholdHours * 3600 => Severity::High,
            $seconds > self::LOW_LIMIT_HOURS * 3600 => Severity::Medium,
            default => Severity::Low,
        };

        return [
            'is_delayed' => true,
            'delay_minutes' => intdiv($seconds, 60),
            'severity' => $severity,
        ];
    }

    public function evaluate(Shipment $shipment): array
    {
        if ($shipment->current_status === ShipmentStatus::Cancelled) {
            return ['is_delayed' => false, 'delay_minutes' => 0, 'severity' => null];
        }

        return $this->calculate(
            $shipment->expected_arrival_at,
            $shipment->delivered_at ?? $shipment->estimated_arrival_at,
            $shipment->scenario->delay_threshold_hours
        );
    }

    public function refresh(Shipment $shipment): Shipment
    {
        $result = $this->evaluate($shipment);
        $previousRank = $shipment->delay_severity?->rank() ?? 0;

        $shipment->forceFill([
            'is_delayed' => $result['is_delayed'],
            'delay_minutes' => $result['delay_minutes'],
            'delay_severity' => $result['severity'],
        ])->save();

        if ($result['severity'] !== null && $result['severity']->rank() > $previousRank) {
            app(AlertService::class)->delayed($shipment, $result['severity']);
        }

        return $shipment;
    }

    public function refreshScenario(Scenario $scenario): int
    {
        $count = 0;

        Shipment::query()
            ->where('scenario_id', $scenario->id)
            ->with('scenario')
            ->each(function (Shipment $shipment) use (&$count) {
                $this->refresh($shipment);
                $count++;
            });

        return $count;
    }

    public function updateScenario(Scenario $scenario, array $data): int
    {
        return DB::transaction(function () use ($scenario, $data) {
            $scenario->update($data);

            return $this->refreshScenario($scenario);
        });
    }

    public function explain(Shipment $shipment): array
    {
        $result = $this->evaluate($shipment);
        $delivered = $shipment->delivered_at !== null;
        $effective = $shipment->delivered_at ?? $shipment->estimated_arrival_at;
        $label = $delivered ? 'Actual delivery' : 'Estimated arrival';
        $threshold = $shipment->scenario->delay_threshold_hours;
        $format = 'd M Y H:i';
        $cancelled = $shipment->current_status === ShipmentStatus::Cancelled;

        if ($cancelled) {
            $summary = 'The shipment is cancelled, so delay is not evaluated.';
        } elseif (! $result['is_delayed']) {
            $summary = "{$label} ({$effective->format($format)}) is not later than the expected arrival ({$shipment->expected_arrival_at->format($format)}), so the shipment is on time.";
        } else {
            $summary = "{$label} ({$effective->format($format)}) is {$this->formatMinutes($result['delay_minutes'])} later than the expected arrival ({$shipment->expected_arrival_at->format($format)}). "
                ."Scenario {$shipment->scenario->code} rule: up to ".self::LOW_LIMIT_HOURS." h = LOW, up to {$threshold} h = MEDIUM, above {$threshold} h = HIGH. "
                ."Result: {$result['severity']->value}.";
        }

        return [
            'is_delayed' => $result['is_delayed'],
            'severity' => $result['severity'],
            'delay_minutes' => $result['delay_minutes'],
            'delay_human' => $this->formatMinutes($result['delay_minutes']),
            'threshold_hours' => $threshold,
            'effective_label' => $label,
            'effective_at' => $effective,
            'expected_at' => $shipment->expected_arrival_at,
            'cancelled' => $cancelled,
            'summary' => $summary,
        ];
    }

    public function formatMinutes(int $minutes): string
    {
        return intdiv($minutes, 60).' h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).' min';
    }
}
