<?php

declare(strict_types=1);

namespace App\Application\Task\Commands;

final readonly class CreateTask
{
    public function __construct(
        public int $ownerId,
        public string $title,
        public ?string $description = null,
    ) {}
}
