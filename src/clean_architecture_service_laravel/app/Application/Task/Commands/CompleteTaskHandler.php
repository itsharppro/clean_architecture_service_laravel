<?php

declare(strict_types=1);

namespace App\Application\Task\Commands;

use App\Application\Task\DTO\TaskData;
use App\Application\Task\OwnedTasks;
use App\Domain\Shared\Clock;
use App\Domain\Task\Repositories\TaskRepository;

final readonly class CompleteTaskHandler
{
    public function __construct(
        private TaskRepository $tasks,
        private OwnedTasks $owned,
        private Clock $clock,
    ) {}

    /**
     * @throws \App\Domain\Task\Exceptions\TaskAlreadyCompleted
     */
    public function handle(CompleteTask $command): TaskData
    {
        $task = $this->owned->get($command->taskId, $command->ownerId);
        $task->complete($this->clock->now());
        $this->tasks->save($task);

        return TaskData::fromEntity($task);
    }
}
