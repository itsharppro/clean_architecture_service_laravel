<?php

declare(strict_types=1);

namespace App\Application\Task\Queries;

use App\Application\Task\DTO\TaskData;
use App\Application\Task\OwnedTasks;

final readonly class GetTaskHandler
{
    public function __construct(private OwnedTasks $owned) {}

    public function handle(GetTask $query): TaskData
    {
        return TaskData::fromEntity($this->owned->get($query->taskId, $query->ownerId));
    }
}
