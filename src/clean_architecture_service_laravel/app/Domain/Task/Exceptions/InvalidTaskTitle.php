<?php

declare(strict_types=1);

namespace App\Domain\Task\Exceptions;

use App\Domain\Shared\DomainException;

final class InvalidTaskTitle extends DomainException
{
    public static function empty(): self
    {
        return new self('The task title must not be empty.');
    }

    public static function tooLong(int $max): self
    {
        return new self("The task title must not be longer than {$max} characters.");
    }
}
