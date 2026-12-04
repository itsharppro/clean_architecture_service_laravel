<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Shared\Clock;
use DateTimeImmutable;

final class FixedClock implements Clock
{
    public function __construct(public DateTimeImmutable $now = new DateTimeImmutable('2025-02-01T10:00:00+00:00')) {}

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
