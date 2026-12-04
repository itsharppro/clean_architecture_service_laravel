<?php

declare(strict_types=1);

namespace App\Infrastructure\Time;

use App\Domain\Shared\Clock;
use DateTimeImmutable;
use Illuminate\Support\Facades\Date;

/**
 * Clock adapter on Laravel's date factory, so Carbon::setTestNow() works in tests.
 */
final class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface(Date::now());
    }
}
