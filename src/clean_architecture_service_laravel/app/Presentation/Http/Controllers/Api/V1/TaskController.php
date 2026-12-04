<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers\Api\V1;

use App\Application\Task\Commands\CompleteTask;
use App\Application\Task\Commands\CompleteTaskHandler;
use App\Application\Task\Commands\CreateTask;
use App\Application\Task\Commands\CreateTaskHandler;
use App\Application\Task\Commands\DeleteTask;
use App\Application\Task\Commands\DeleteTaskHandler;
use App\Application\Task\Commands\UpdateTask;
use App\Application\Task\Commands\UpdateTaskHandler;
use App\Application\Task\Queries\GetTask;
use App\Application\Task\Queries\GetTaskHandler;
use App\Application\Task\Queries\ListTasks;
use App\Application\Task\Queries\ListTasksHandler;
use App\Presentation\Http\Controllers\Controller;
use App\Presentation\Http\Requests\Task\StoreTaskRequest;
use App\Presentation\Http\Requests\Task\UpdateTaskRequest;
use App\Presentation\Http\Resources\TaskResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Thin HTTP adapter: validates input, builds a command or query, calls its
 * handler and returns the result. No business rules live here.
 */
class TaskController extends Controller
{
    public function index(Request $request, ListTasksHandler $handler): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['open', 'completed'])],
        ]);

        return TaskResource::collection(
            $handler->handle(new ListTasks($request->user()->id, $validated['status'] ?? null)),
        );
    }

    public function store(StoreTaskRequest $request, CreateTaskHandler $handler): JsonResponse
    {
        $task = $handler->handle(new CreateTask(
            ownerId: $request->user()->id,
            title: $request->string('title')->toString(),
            description: $request->input('description'),
        ));

        return TaskResource::make($task)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, string $task, GetTaskHandler $handler): TaskResource
    {
        return TaskResource::make($handler->handle(new GetTask($request->user()->id, $task)));
    }

    public function update(UpdateTaskRequest $request, string $task, UpdateTaskHandler $handler): TaskResource
    {
        return TaskResource::make($handler->handle(new UpdateTask(
            ownerId: $request->user()->id,
            taskId: $task,
            title: $request->has('title') ? $request->string('title')->toString() : null,
            description: $request->input('description'),
            clearDescription: $request->exists('description') && $request->input('description') === null,
            completed: $request->has('completed') ? $request->boolean('completed') : null,
        )));
    }

    public function complete(Request $request, string $task, CompleteTaskHandler $handler): TaskResource
    {
        return TaskResource::make($handler->handle(new CompleteTask($request->user()->id, $task)));
    }

    public function destroy(Request $request, string $task, DeleteTaskHandler $handler): Response
    {
        $handler->handle(new DeleteTask($request->user()->id, $task));

        return response()->noContent();
    }
}
