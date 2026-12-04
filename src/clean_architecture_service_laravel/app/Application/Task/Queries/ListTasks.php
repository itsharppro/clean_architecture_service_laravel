<?php

declare(strict_types=1);

namespace App\Application\Task\Queries;

final readonly class ListTasks
{
    /**
     * @param  'open'|'completed'|null  $status
     */
    public function __construct(
        public int $ownerId,
        public ?string $status = null,
    ) {}
}
