<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Task\Entities\Task;
use App\Domain\Task\Exceptions\InvalidTaskTitle;
use App\Domain\Task\Exceptions\TaskAlreadyCompleted;
use App\Domain\Task\ValueObjects\TaskId;
use App\Domain\Task\ValueObjects\TaskStatus;
use App\Domain\Task\ValueObjects\TaskTitle;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TaskTest extends TestCase
{
    private function task(): Task
    {
        return Task::create(TaskId::generate(), 7, TaskTitle::fromString('  Write docs  '), '  ', new DateTimeImmutable('2025-02-01T10:00:00Z'));
    }

    public function test_a_new_task_is_open_and_trimmed(): void
    {
        $task = $this->task();

        $this->assertSame('Write docs', $task->title()->value);
        $this->assertNull($task->description());
        $this->assertSame(TaskStatus::Open, $task->status());
        $this->assertNull($task->completedAt());
        $this->assertTrue($task->isOwnedBy(7));
        $this->assertFalse($task->isOwnedBy(8));
    }

    public function test_completing_records_the_time_and_cannot_happen_twice(): void
    {
        $task = $this->task();
        $at = new DateTimeImmutable('2025-02-02T08:30:00Z');

        $task->complete($at);

        $this->assertTrue($task->isCompleted());
        $this->assertEquals($at, $task->completedAt());

        $this->expectException(TaskAlreadyCompleted::class);
        $task->complete($at);
    }

    public function test_reopening_clears_the_completion(): void
    {
        $task = $this->task();
        $task->complete(new DateTimeImmutable);
        $task->reopen();

        $this->assertSame(TaskStatus::Open, $task->status());
        $this->assertNull($task->completedAt());
    }

    public function test_title_rules(): void
    {
        $this->assertSame(TaskTitle::MAX_LENGTH, mb_strlen(TaskTitle::fromString(str_repeat('ą', TaskTitle::MAX_LENGTH))->value));

        $this->expectException(InvalidTaskTitle::class);
        TaskTitle::fromString(str_repeat('a', TaskTitle::MAX_LENGTH + 1));
    }

    public function test_empty_title_is_rejected(): void
    {
        $this->expectException(InvalidTaskTitle::class);
        TaskTitle::fromString('   ');
    }

    public function test_task_ids_are_uuid_v4_and_validated(): void
    {
        $id = TaskId::generate();

        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id->value);
        $this->assertTrue($id->equals(TaskId::fromString(strtoupper($id->value))));

        $this->expectException(InvalidArgumentException::class);
        TaskId::fromString('not-a-uuid');
    }
}
