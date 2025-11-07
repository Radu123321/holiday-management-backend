<?php

namespace App\ValueObjects;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;

class Entitlement
{
    public function __construct(private float $annualEntitlement)
    {
    }

    public function annual(): float
    {
        return $this->annualEntitlement;
    }

    public function prorate(DateTimeInterface $periodStart, DateTimeInterface $periodEnd): float
    {
        $start = DateTimeImmutable::createFromInterface($periodStart);
        $end = DateTimeImmutable::createFromInterface($periodEnd);

        if ($end < $start) {
            return 0.0;
        }

        $days = (float) ($start->diff($end)->days + 1);

        return ($this->annualEntitlement * $days) / 365.0;
    }

    public function remaining(float $proratedEntitlement, int $usedDays): float
    {
        return $proratedEntitlement - $usedDays;
    }
}

