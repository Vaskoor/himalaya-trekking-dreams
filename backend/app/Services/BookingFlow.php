<?php

namespace App\Services;

// Booking state machine: pending -> confirmed -> in_progress -> completed
// with cancellation rules that respect the permit deadline.

class BookingFlow
{
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['in_progress', 'cancelled'],
        'in_progress' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public function apply(array $booking, string $to, string $today): array
    {
        if (! $this->canTransition($booking['status'], $to)) {
            return ['ok' => false, 'error' => "cannot move {$booking['status']} to $to"];
        }

        if ($to === 'cancelled') {
            $days = (strtotime($booking['start_date']) - strtotime($today)) / 86400;
            if ($days < 7 && $booking['status'] !== 'pending') {
                return ['ok' => false, 'error' => 'free cancellation closes 7 days before the start date'];
            }
            $booking['refund_percent'] = $days >= 30 ? 90 : ($days >= 7 ? 70 : 0);
        }

        if ($to === 'in_progress' && ! ($booking['permit_number'] ?? false)) {
            return ['ok' => false, 'error' => 'permit number required before the trek starts'];
        }

        $booking['status'] = $to;
        $booking['updated_at'] = $today;
        return ['ok' => true, 'booking' => $booking];
    }
}
