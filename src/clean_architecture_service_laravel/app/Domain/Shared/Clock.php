<?php

declare(strict_types=1);

namespace App\Domain\Shared;

use DateTimeImmutable;

/**
 * Source of the current time, so use cases and tests control "now".
 */
interface Clock
{
    public function now(): DateTimeImmutable;
}
