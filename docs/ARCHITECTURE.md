# Architecture

This document describes how **Clean Architecture Service for Laravel** is organised and why. The project is developed and maintained by the **[IT#Pro Software Development](https://itsharppro.com)** team. Its author and lead developer is **Andrii Voznesenskyi** ([SaintAngeLs](https://github.com/SaintAngeLs)).

## The dependency rule

The application code in `app/` is split into four layers. Source code dependencies point **inwards only**:

```
Presentation ─┐
              ├──▶ Application ──▶ Domain
Infrastructure┘
```

- **Domain** knows nothing about the other layers or about Laravel.
- **Application** knows the Domain and nothing else.
- **Infrastructure** and **Presentation** know the inner layers and the framework. Infrastructure does not know Presentation.

`tests/Architecture/LayerDependenciesTest.php` reads every file in `app/Domain`, `app/Application` and `app/Infrastructure` and fails if a file imports a namespace its layer must not use (`Illuminate\`, `Laravel\`, `Inertia\` or an outer `App\` layer). The rule is checked on every test run, not just written down.

## Layers

### Domain (`app/Domain`)

The business rules, in plain PHP.

- **Entities / aggregates**: `Task\Entities\Task`. State changes go through methods (`rename`, `describe`, `complete`, `reopen`) that keep the invariants. `Task::create()` starts a new task; `Task::reconstitute()` rebuilds one from storage and is used only by repositories.
- **Value objects**: `TaskId` (UUID v4), `TaskTitle` (trimmed, 1–200 characters), `TaskStatus` (enum). They validate themselves on construction, so an invalid value cannot exist.
- **Ports**: `Task\Repositories\TaskRepository` and `Shared\Clock` are interfaces. The domain says *what* it needs; Infrastructure provides *how*.
- **Exceptions**: all extend `Shared\DomainException`: `TaskNotFound`, `TaskAlreadyCompleted`, `InvalidTaskTitle`.

### Application (`app/Application`)

The use cases. Each one is a small, immutable command or query object plus a handler with one `handle()` method.

| Use case | Input | Handler |
|---|---|---|
| Create a task | `Commands\CreateTask` | `CreateTaskHandler` |
| Update title, description or completion | `Commands\UpdateTask` | `UpdateTaskHandler` |
| Complete a task | `Commands\CompleteTask` | `CompleteTaskHandler` |
| Delete a task | `Commands\DeleteTask` | `DeleteTaskHandler` |
| List tasks | `Queries\ListTasks` | `ListTasksHandler` |
| Show a task | `Queries\GetTask` | `GetTaskHandler` |

Handlers return `DTO\TaskData`, a read model with plain strings, so Presentation never touches the entity. `OwnedTasks` loads a task and checks the owner in one place. A task of another user, or a malformed id, raises `TaskNotFound`. That way the API cannot be used to find out which ids exist.

Handlers get their dependencies (the repository, the clock) through the constructor, so they run in unit tests with an in-memory repository and a fixed clock. See `tests/Unit/Application/TaskUseCasesTest.php`.

### Infrastructure (`app/Infrastructure`)

The adapters to the outside world, and everything Laravel-specific that is not HTTP.

- `Persistence/Eloquent/Models`: `User` (the Jetstream/Fortify/Sanctum account) and `TaskModel` (the `tasks` table). Both name their factories explicitly, because they are not in `App\Models`.
- `Persistence/Eloquent/Repositories/EloquentTaskRepository`: implements `TaskRepository` and maps rows to aggregates and back. Saving uses `updateOrCreate`, so one method handles new and existing tasks.
- `Time/SystemClock`: implements `Clock` with Laravel's date factory, so `Carbon::setTestNow()` freezes time in feature tests.
- `Identity/Fortify`, `Identity/Jetstream`: the registration, profile, password and account-deletion actions that Fortify and Jetstream call.
- `Providers/AppServiceProvider`: binds each port to its adapter in `$singletons` and defines the `api` rate limiter. `FortifyServiceProvider` and `JetstreamServiceProvider` configure authentication.

### Presentation (`app/Presentation`)

The HTTP edge.

- `Http/Controllers/Api/V1/TaskController`: thin. It validates input, builds a command or query, calls the handler and returns a resource. No business rules.
- `Http/Requests/Task`: `StoreTaskRequest` and `UpdateTaskRequest` validate the shape of the input. The title limit comes from `TaskTitle::MAX_LENGTH`, so it is defined in one place.
- `Http/Resources/TaskResource`: the JSON shape of a task.
- `Http/DomainExceptionHandler`: registered in `bootstrap/app.php`. For API requests it maps `TaskNotFound` to 404, `TaskAlreadyCompleted` to 409 and `InvalidTaskTitle` to 422.
- `Http/Middleware/HandleInertiaRequests`: shares data with the Inertia/Vue front end.

## A request, end to end

`POST /api/v1/tasks/{id}/complete`:

1. **Routing** (`routes/api.php`): `auth:sanctum` authenticates the token, `throttle:api` applies the rate limit.
2. **Presentation**: `TaskController::complete()` builds `CompleteTask(ownerId, taskId)` and calls `CompleteTaskHandler`.
3. **Application**: the handler loads the task through `OwnedTasks`, which checks the owner, calls `$task->complete($clock->now())` and saves it through the `TaskRepository` port.
4. **Domain**: `Task::complete()` throws `TaskAlreadyCompleted` if the task is already done, otherwise records the status and time.
5. **Infrastructure**: `EloquentTaskRepository::save()` writes the row.
6. **Presentation**: the handler's `TaskData` becomes a `TaskResource` (200). A domain exception becomes 404 or 409 through `DomainExceptionHandler`.

## Design decisions

- **Eloquent stays in Infrastructure.** The domain entity is not an Eloquent model, so the rules can be tested without a database, and the storage can change without touching them. The cost is a mapping step in the repository. For a service with real rules that is worth it.
- **Authentication is an adapter.** Jetstream and Fortify keep their own `User` model and actions in `Infrastructure/Identity`. The domain only refers to the owner by id.
- **Handlers instead of a command bus.** Controllers ask Laravel's container for the handler they need. This keeps the code explicit and needs no extra package. A bus can be added later without changing the handlers.
- **"Not found" for other users' data.** Ownership is checked in the Application layer, not only in the database query, so every use case gets the same protection.
- **Time comes from a port.** Use cases never call `now()` directly, so tests control time.

## Testing strategy

| Suite | What it covers | Needs |
|---|---|---|
| `tests/Unit/Domain` | Entity and value-object rules | PHP only |
| `tests/Unit/Application` | Use cases with an in-memory repository and fixed clock | PHP only |
| `tests/Feature/Api` | The REST API through HTTP, Sanctum and the database | Laravel, SQLite in memory |
| `tests/Feature` | Jetstream registration, login, 2FA, profile, deletion | Laravel, SQLite in memory |
| `tests/Architecture` | The dependency rule | PHP only |

---

Maintained by [IT#Pro Software Development](https://itsharppro.com) ([itsharppro](https://github.com/itsharppro) on GitHub). Questions: [info@itsharppro.com](mailto:info@itsharppro.com) or [voznesenskijandrej5@gmail.com](mailto:voznesenskijandrej5@gmail.com).
