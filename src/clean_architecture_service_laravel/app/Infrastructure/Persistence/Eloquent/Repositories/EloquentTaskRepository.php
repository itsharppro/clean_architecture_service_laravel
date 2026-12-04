<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Task\Entities\Task;
use App\Domain\Task\Repositories\TaskRepository;
use App\Domain\Task\ValueObjects\TaskId;
use App\Domain\Task\ValueObjects\TaskStatus;
use App\Domain\Task\ValueObjects\TaskTitle;
use App\Infrastructure\Persistence\Eloquent\Models\TaskModel;
use DateTimeImmutable;

/**
 * TaskRepository adapter on Eloquent: maps rows to the Task aggregate and back.
 */
final class EloquentTaskRepository implements TaskRepository
{
    public function find(TaskId $id): ?Task
    {
        $row = TaskModel::query()->find($id->value);

        return $row === null ? null : $this->toEntity($row);
    }

    public function forOwner(int $ownerId, ?TaskStatus $status = null): array
    {
        return TaskModel::query()
            ->where('user_id', $ownerId)
            ->when($status !== null, fn ($query) => $query->where('status', $status->value))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (TaskModel $row): Task => $this->toEntity($row))
            ->values()
            ->all();
    }

    public function save(Task $task): void
    {
        TaskModel::query()->updateOrCreate(
            ['id' => $task->id()->value],
            [
                'user_id' => $task->ownerId(),
                'title' => $task->title()->value,
                'description' => $task->description(),
                'status' => $task->status()->value,
                'created_at' => $task->createdAt(),
                'completed_at' => $task->completedAt(),
            ],
        );
    }

    public function delete(TaskId $id): void
    {
        TaskModel::query()->whereKey($id->value)->delete();
    }

    private function toEntity(TaskModel $row): Task
    {
        return Task::reconstitute(
            TaskId::fromString($row->id),
            $row->user_id,
            TaskTitle::fromString($row->title),
            $row->description,
            TaskStatus::from($row->status),
            DateTimeImmutable::createFromInterface($row->created_at),
            $row->completed_at === null ? null : DateTimeImmutable::createFromInterface($row->completed_at),
        );
    }
}
