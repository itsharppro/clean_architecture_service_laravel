<?php

declare(strict_types=1);

namespace App\Application\Task\DTO;

use App\Domain\Task\Entities\Task;
use DateTimeInterface;

/**
 * Read model returned by the task use cases. Presentation turns it into JSON.
 */
final readonly class TaskData
{
    public function __construct(
        public string $id,
        public string $title,
        public ?string $description,
        public string $status,
        public string $createdAt,
        public ?string $completedAt,
    ) {}

    public static function fromEntity(Task $task): self
    {
        return new self(
            id: $task->id()->value,
            title: $task->title()->value,
            description: $task->description(),
            status: $task->status()->value,
            createdAt: $task->createdAt()->format(DateTimeInterface::ATOM),
            completedAt: $task->completedAt()?->format(DateTimeInterface::ATOM),
        );
    }
}
