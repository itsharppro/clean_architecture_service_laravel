<?php

declare(strict_types=1);

namespace App\Application\Task;

use App\Domain\Task\Entities\Task;
use App\Domain\Task\Exceptions\TaskNotFound;
use App\Domain\Task\Repositories\TaskRepository;
use App\Domain\Task\ValueObjects\TaskId;
use InvalidArgumentException;

/**
 * Loads a task for its owner. Another user's task, or a malformed id, is
 * reported as "not found" so the API never reveals that it exists.
 */
final readonly class OwnedTasks
{
    public function __construct(private TaskRepository $tasks) {}

    public function get(string $taskId, int $ownerId): Task
    {
        try {
            $id = TaskId::fromString($taskId);
        } catch (InvalidArgumentException) {
            throw new TaskNotFound("Task {$taskId} was not found.");
        }

        $task = $this->tasks->find($id);

        if ($task === null || ! $task->isOwnedBy($ownerId)) {
            throw TaskNotFound::withId($id);
        }

        return $task;
    }
}
