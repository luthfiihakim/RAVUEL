<?php

namespace Tests\Unit;

use App\Enums\Severity;
use App\Services\EtaService;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EtaCalculationTest extends TestCase
{
    public static function delays(): array
    {
        $hour = 3600;

        return [
            'A early' => [12, -$hour, false, null],
            'A on time' => [12, 0, false, null],
            'A 1 minute' => [12, 60, true, Severity::Low],
            'A exactly 6h' => [12, 6 * $hour, true, Severity::Low],
            'A 6h 1s' => [12, 6 * $hour + 1, true, Severity::Medium],
            'A exactly 12h' => [12, 12 * $hour, true, Severity::Medium],
            'A 12h 1s' => [12, 12 * $hour + 1, true, Severity::High],
            'B 12h 1s' => [18, 12 * $hour + 1, true, Severity::Medium],
            'B exactly 18h' => [18, 18 * $hour, true, Severity::Medium],
            'B 18h 1s' => [18, 18 * $hour + 1, true, Severity::High],
            'C 18h 1s' => [24, 18 * $hour + 1, true, Severity::Medium],
            'C exactly 24h' => [24, 24 * $hour, true, Severity::Medium],
            'C 24h 1s' => [24, 24 * $hour + 1, true, Severity::High],
        ];
    }

    #[DataProvider('delays')]
    public function test_delay_severity_follows_the_scenario_threshold(int $threshold, int $seconds, bool $delayed, ?Severity $severity): void
    {
        $expected = Carbon::parse('2026-12-01 00:00:00');
        $effective = $expected->copy()->addSeconds($seconds);

        $result = (new EtaService())->calculate($expected, $effective, $threshold);

        $this->assertSame($delayed, $result['is_delayed']);
        $this->assertSame($severity, $result['severity']);
    }

    public function test_delay_minutes_are_reported_for_delayed_shipments(): void
    {
        $expected = Carbon::parse('2026-12-01 00:00:00');

        $result = (new EtaService())->calculate($expected, $expected->copy()->addMinutes(90), 12);

        $this->assertSame(90, $result['delay_minutes']);
    }

    public function test_early_arrival_has_zero_delay(): void
    {
        $expected = Carbon::parse('2026-12-01 00:00:00');

        $result = (new EtaService())->calculate($expected, $expected->copy()->subHours(5), 12);

        $this->assertSame(0, $result['delay_minutes']);
    }

    public function test_minutes_are_formatted_for_humans(): void
    {
        $this->assertSame('10 h 05 min', (new EtaService())->formatMinutes(605));
        $this->assertSame('0 h 45 min', (new EtaService())->formatMinutes(45));
    }
}
