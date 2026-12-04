<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Task\Entities\Task;
use App\Domain\Task\Repositories\TaskRepository;
use App\Domain\Task\ValueObjects\TaskId;
use App\Domain\Task\ValueObjects\TaskStatus;

final class InMemoryTaskRepository implements TaskRepository
{
    /** @var array<string, Task> */
    public array $tasks = [];

    public function find(TaskId $id): ?Task
    {
        return $this->tasks[$id->value] ?? null;
    }

    public function forOwner(int $ownerId, ?TaskStatus $status = null): array
    {
        $tasks = array_filter(
            $this->tasks,
            fn (Task $task) => $task->isOwnedBy($ownerId) && ($status === null || $task->status() === $status),
        );
        usort($tasks, fn (Task $a, Task $b) => $b->createdAt() <=> $a->createdAt());

        return array_values($tasks);
    }

    public function save(Task $task): void
    {
        $this->tasks[$task->id()->value] = $task;
    }

    public function delete(TaskId $id): void
    {
        unset($this->tasks[$id->value]);
    }
}
