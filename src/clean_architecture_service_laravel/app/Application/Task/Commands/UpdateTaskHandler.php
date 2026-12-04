<?php

declare(strict_types=1);

namespace App\Application\Task\Commands;

use App\Application\Task\DTO\TaskData;
use App\Application\Task\OwnedTasks;
use App\Domain\Shared\Clock;
use App\Domain\Task\Repositories\TaskRepository;
use App\Domain\Task\ValueObjects\TaskTitle;

final readonly class UpdateTaskHandler
{
    public function __construct(
        private TaskRepository $tasks,
        private OwnedTasks $owned,
        private Clock $clock,
    ) {}

    public function handle(UpdateTask $command): TaskData
    {
        $task = $this->owned->get($command->taskId, $command->ownerId);

        if ($command->title !== null) {
            $task->rename(TaskTitle::fromString($command->title));
        }

        if ($command->clearDescription) {
            $task->describe(null);
        } elseif ($command->description !== null) {
            $task->describe($command->description);
        }

        if ($command->completed === true && ! $task->isCompleted()) {
            $task->complete($this->clock->now());
        } elseif ($command->completed === false && $task->isCompleted()) {
            $task->reopen();
        }

        $this->tasks->save($task);

        return TaskData::fromEntity($task);
    }
}
