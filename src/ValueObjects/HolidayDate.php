<?php

namespace App\ValueObjects;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

class HolidayDate
{
    private DateTimeImmutable $date;

    private function __construct(DateTimeImmutable $date)
    {
        $this->date = $date;
    }

    public static function fromString(string $date): self
    {
        $dateTime = DateTimeImmutable::createFromFormat('Y-m-d', $date);

        if ($dateTime === false) {
            throw new InvalidArgumentException(sprintf('Invalid date format: %s', $date));
        }

        return new self($dateTime);
    }

    public function toDateTime(): DateTimeImmutable
    {
        return $this->date;
    }

    public function year(): int
    {
        return (int) $this->date->format('Y');
    }

    public function toString(): string
    {
        return $this->date->format('Y-m-d');
    }

    public function isBefore(DateTimeInterface $other): bool
    {
        return $this->date < $other;
    }

    public function isAfter(DateTimeInterface $other): bool
    {
        return $this->date > $other;
    }
}

