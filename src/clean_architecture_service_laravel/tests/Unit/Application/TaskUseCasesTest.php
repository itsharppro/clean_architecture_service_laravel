<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Task\Commands\CompleteTask;
use App\Application\Task\Commands\CompleteTaskHandler;
use App\Application\Task\Commands\CreateTask;
use App\Application\Task\Commands\CreateTaskHandler;
use App\Application\Task\Commands\DeleteTask;
use App\Application\Task\Commands\DeleteTaskHandler;
use App\Application\Task\Commands\UpdateTask;
use App\Application\Task\Commands\UpdateTaskHandler;
use App\Application\Task\OwnedTasks;
use App\Application\Task\Queries\GetTask;
use App\Application\Task\Queries\GetTaskHandler;
use App\Application\Task\Queries\ListTasks;
use App\Application\Task\Queries\ListTasksHandler;
use App\Domain\Task\Exceptions\TaskNotFound;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Support\FixedClock;
use Tests\Support\InMemoryTaskRepository;

/**
 * The use cases run with an in-memory repository and a fixed clock: no Laravel, no database.
 */
class TaskUseCasesTest extends TestCase
{
    private InMemoryTaskRepository $tasks;

    private FixedClock $clock;

    protected function setUp(): void
    {
        $this->tasks = new InMemoryTaskRepository;
        $this->clock = new FixedClock;
    }

    private function create(int $owner, string $title): string
    {
        return (new CreateTaskHandler($this->tasks, $this->clock))->handle(new CreateTask($owner, $title, 'details'))->id;
    }

    public function test_create_and_list_newest_first(): void
    {
        $this->create(1, 'First');
        $this->clock->now = new DateTimeImmutable('2025-02-01T11:00:00Z');
        $this->create(1, 'Second');
        $this->create(2, 'Someone else');

        $list = (new ListTasksHandler($this->tasks))->handle(new ListTasks(1));

        $this->assertSame(['Second', 'First'], array_map(fn ($t) => $t->title, $list));
        $this->assertSame('open', $list[0]->status);
        $this->assertSame('2025-02-01T11:00:00+00:00', $list[0]->createdAt);
    }

    public function test_complete_then_filter_by_status(): void
    {
        $id = $this->create(1, 'Ship it');
        $owned = new OwnedTasks($this->tasks);

        $done = (new CompleteTaskHandler($this->tasks, $owned, $this->clock))->handle(new CompleteTask(1, $id));

        $this->assertSame('completed', $done->status);
        $this->assertSame('2025-02-01T10:00:00+00:00', $done->completedAt);
        $this->assertCount(1, (new ListTasksHandler($this->tasks))->handle(new ListTasks(1, 'completed')));
        $this->assertCount(0, (new ListTasksHandler($this->tasks))->handle(new ListTasks(1, 'open')));
    }

    public function test_update_renames_clears_description_and_reopens(): void
    {
        $id = $this->create(1, 'Draft');
        $owned = new OwnedTasks($this->tasks);
        $update = new UpdateTaskHandler($this->tasks, $owned, $this->clock);

        $update->handle(new UpdateTask(1, $id, completed: true));
        $task = $update->handle(new UpdateTask(1, $id, title: 'Final', clearDescription: true, completed: false));

        $this->assertSame('Final', $task->title);
        $this->assertNull($task->description);
        $this->assertSame('open', $task->status);
        $this->assertNull($task->completedAt);
    }

    public function test_other_users_tasks_are_not_found(): void
    {
        $id = $this->create(1, 'Private');
        $owned = new OwnedTasks($this->tasks);

        $this->expectException(TaskNotFound::class);
        (new GetTaskHandler($owned))->handle(new GetTask(2, $id));
    }

    public function test_delete_removes_only_own_task(): void
    {
        $id = $this->create(1, 'Temporary');
        $owned = new OwnedTasks($this->tasks);

        try {
            (new DeleteTaskHandler($this->tasks, $owned))->handle(new DeleteTask(2, $id));
            $this->fail('Another user deleted the task.');
        } catch (TaskNotFound) {
        }

        (new DeleteTaskHandler($this->tasks, $owned))->handle(new DeleteTask(1, $id));
        $this->assertSame([], $this->tasks->tasks);
    }

    public function test_malformed_id_is_not_found(): void
    {
        $this->expectException(TaskNotFound::class);
        (new GetTaskHandler(new OwnedTasks($this->tasks)))->handle(new GetTask(1, 'abc'));
    }
}
