<?php

declare(strict_types=1);

namespace App\Application\Task\Queries;

final readonly class GetTask
{
    public function __construct(
        public int $ownerId,
        public string $taskId,
    ) {}
}
