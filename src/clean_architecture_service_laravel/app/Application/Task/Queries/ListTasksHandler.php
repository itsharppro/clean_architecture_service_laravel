<?php

declare(strict_types=1);

namespace App\Application\Task\Queries;

use App\Application\Task\DTO\TaskData;
use App\Domain\Task\Repositories\TaskRepository;
use App\Domain\Task\ValueObjects\TaskStatus;

final readonly class ListTasksHandler
{
    public function __construct(private TaskRepository $tasks) {}

    /**
     * @return list<TaskData>
     */
    public function handle(ListTasks $query): array
    {
        $status = $query->status === null ? null : TaskStatus::from($query->status);

        return array_map(
            TaskData::fromEntity(...),
            $this->tasks->forOwner($query->ownerId, $status),
        );
    }
}
