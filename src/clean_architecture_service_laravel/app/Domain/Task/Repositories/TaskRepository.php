<?php

declare(strict_types=1);

namespace App\Domain\Task\Repositories;

use App\Domain\Task\Entities\Task;
use App\Domain\Task\ValueObjects\TaskId;
use App\Domain\Task\ValueObjects\TaskStatus;

/**
 * Port for task storage. The Infrastructure layer provides the adapter.
 */
interface TaskRepository
{
    public function find(TaskId $id): ?Task;

    /**
     * Tasks of one owner, newest first.
     *
     * @return list<Task>
     */
    public function forOwner(int $ownerId, ?TaskStatus $status = null): array;

    public function save(Task $task): void;

    public function delete(TaskId $id): void;
}
