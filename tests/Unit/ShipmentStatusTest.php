<?php

namespace Tests\Unit;

use App\Enums\ShipmentStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ShipmentStatusTest extends TestCase
{
    public static function transitions(): array
    {
        $allowed = [
            'CREATED' => ['BOOKED', 'CANCELLED'],
            'BOOKED' => ['PICKED_UP', 'CANCELLED'],
            'PICKED_UP' => ['IN_TRANSIT'],
            'IN_TRANSIT' => ['DELIVERED'],
            'DELIVERED' => [],
            'CANCELLED' => [],
        ];

        $cases = [];

        foreach (ShipmentStatus::cases() as $from) {
            foreach (ShipmentStatus::cases() as $to) {
                $cases["{$from->value} to {$to->value}"] = [
                    $from,
                    $to,
                    in_array($to->value, $allowed[$from->value], true),
                ];
            }
        }

        return $cases;
    }

    #[DataProvider('transitions')]
    public function test_transition_matrix(ShipmentStatus $from, ShipmentStatus $to, bool $expected): void
    {
        $this->assertSame($expected, $from->canTransitionTo($to));
    }

    public function test_only_delivered_and_cancelled_are_terminal(): void
    {
        $terminal = array_filter(ShipmentStatus::cases(), fn (ShipmentStatus $status) => $status->isTerminal());

        $this->assertEqualsCanonicalizing(
            [ShipmentStatus::Delivered, ShipmentStatus::Cancelled],
            array_values($terminal)
        );
    }
}
