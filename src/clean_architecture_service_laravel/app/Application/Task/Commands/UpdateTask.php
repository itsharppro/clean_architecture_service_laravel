<?php

declare(strict_types=1);

namespace App\Application\Task\Commands;

/**
 * Changes only the fields that are not null; $clearDescription removes the description.
 */
final readonly class UpdateTask
{
    public function __construct(
        public int $ownerId,
        public string $taskId,
        public ?string $title = null,
        public ?string $description = null,
        public bool $clearDescription = false,
        public ?bool $completed = null,
    ) {}
}
