<?php

declare(strict_types=1);

namespace App\Application\Task\Commands;

use App\Application\Task\OwnedTasks;
use App\Domain\Task\Repositories\TaskRepository;

final readonly class DeleteTaskHandler
{
    public function __construct(
        private TaskRepository $tasks,
        private OwnedTasks $owned,
    ) {}

    public function handle(DeleteTask $command): void
    {
        $task = $this->owned->get($command->taskId, $command->ownerId);
        $this->tasks->delete($task->id());
    }
}
