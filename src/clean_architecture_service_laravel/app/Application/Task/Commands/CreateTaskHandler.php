<?php

declare(strict_types=1);

namespace App\Application\Task\Commands;

use App\Application\Task\DTO\TaskData;
use App\Domain\Shared\Clock;
use App\Domain\Task\Entities\Task;
use App\Domain\Task\Repositories\TaskRepository;
use App\Domain\Task\ValueObjects\TaskId;
use App\Domain\Task\ValueObjects\TaskTitle;

final readonly class CreateTaskHandler
{
    public function __construct(
        private TaskRepository $tasks,
        private Clock $clock,
    ) {}

    public function handle(CreateTask $command): TaskData
    {
        $task = Task::create(
            TaskId::generate(),
            $command->ownerId,
            TaskTitle::fromString($command->title),
            $command->description,
            $this->clock->now(),
        );

        $this->tasks->save($task);

        return TaskData::fromEntity($task);
    }
}
