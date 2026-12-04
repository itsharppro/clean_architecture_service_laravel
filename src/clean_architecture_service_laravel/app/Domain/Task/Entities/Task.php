<?php

declare(strict_types=1);

namespace App\Domain\Task\Entities;

use App\Domain\Task\Exceptions\TaskAlreadyCompleted;
use App\Domain\Task\ValueObjects\TaskId;
use App\Domain\Task\ValueObjects\TaskStatus;
use App\Domain\Task\ValueObjects\TaskTitle;
use DateTimeImmutable;

/**
 * Task aggregate: plain PHP, no framework, no persistence.
 *
 * Every change goes through a method that keeps the invariants:
 * a completed task has a completion time and cannot be completed again.
 */
final class Task
{
    private function __construct(
        private readonly TaskId $id,
        private readonly int $ownerId,
        private TaskTitle $title,
        private ?string $description,
        private TaskStatus $status,
        private readonly DateTimeImmutable $createdAt,
        private ?DateTimeImmutable $completedAt,
    ) {}

    public static function create(TaskId $id, int $ownerId, TaskTitle $title, ?string $description, DateTimeImmutable $now): self
    {
        return new self($id, $ownerId, $title, self::cleanDescription($description), TaskStatus::Open, $now, null);
    }

    /**
     * Rebuilds a task from storage. Only repositories call this.
     */
    public static function reconstitute(
        TaskId $id,
        int $ownerId,
        TaskTitle $title,
        ?string $description,
        TaskStatus $status,
        DateTimeImmutable $createdAt,
        ?DateTimeImmutable $completedAt,
    ): self {
        return new self($id, $ownerId, $title, $description, $status, $createdAt, $completedAt);
    }

    public function rename(TaskTitle $title): void
    {
        $this->title = $title;
    }

    public function describe(?string $description): void
    {
        $this->description = self::cleanDescription($description);
    }

    public function complete(DateTimeImmutable $now): void
    {
        if ($this->status === TaskStatus::Completed) {
            throw TaskAlreadyCompleted::withId($this->id);
        }

        $this->status = TaskStatus::Completed;
        $this->completedAt = $now;
    }

    public function reopen(): void
    {
        $this->status = TaskStatus::Open;
        $this->completedAt = null;
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->ownerId === $userId;
    }

    public function id(): TaskId
    {
        return $this->id;
    }

    public function ownerId(): int
    {
        return $this->ownerId;
    }

    public function title(): TaskTitle
    {
        return $this->title;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    public function status(): TaskStatus
    {
        return $this->status;
    }

    public function isCompleted(): bool
    {
        return $this->status === TaskStatus::Completed;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function completedAt(): ?DateTimeImmutable
    {
        return $this->completedAt;
    }

    private static function cleanDescription(?string $description): ?string
    {
        $description = $description === null ? null : trim($description);

        return $description === '' ? null : $description;
    }
}
