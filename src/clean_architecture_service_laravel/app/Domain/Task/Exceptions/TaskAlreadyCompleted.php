<?php

declare(strict_types=1);

namespace App\Domain\Task\Exceptions;

use App\Domain\Shared\DomainException;
use App\Domain\Task\ValueObjects\TaskId;

final class TaskAlreadyCompleted extends DomainException
{
    public static function withId(TaskId $id): self
    {
        return new self("Task {$id} is already completed.");
    }
}
