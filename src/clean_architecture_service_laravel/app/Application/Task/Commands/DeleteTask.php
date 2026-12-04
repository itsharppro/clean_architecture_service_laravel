<?php

declare(strict_types=1);

namespace App\Application\Task\Commands;

final readonly class DeleteTask
{
    public function __construct(
        public int $ownerId,
        public string $taskId,
    ) {}
}
