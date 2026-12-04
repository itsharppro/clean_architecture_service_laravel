<div align="center">

# Clean Architecture Service for Laravel

**A Laravel 11 service template built on Clean Architecture: Domain, Application, Infrastructure and Presentation layers, with a complete example module, a REST API, tests that enforce the layer rules, and Jetstream authentication.**

[![Tests](https://github.com/itsharppro/clean_architecture_service_laravel/actions/workflows/tests.yml/badge.svg)](https://github.com/itsharppro/clean_architecture_service_laravel/actions/workflows/tests.yml)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel 11](https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

Founded, developed and maintained by the **[IT#Pro Software Development](https://itsharppro.com)** team.
Author and lead developer: **Andrii Voznesenskyi** ([@SaintAngeLs](https://github.com/SaintAngeLs) on GitHub).

[itsharppro.com](https://itsharppro.com) · [info@itsharppro.com](mailto:info@itsharppro.com) · GitHub: [itsharppro](https://github.com/itsharppro), [DevITSharpPRO](https://github.com/DevITSharpPRO), [SaintAngeLs](https://github.com/SaintAngeLs)

</div>

---

## Table of Contents

- [Why this template](#why-this-template)
- [Architecture at a glance](#architecture-at-a-glance)
- [Project structure](#project-structure)
- [Getting started](#getting-started)
- [The example module: Tasks](#the-example-module-tasks)
- [REST API](#rest-api)
- [Testing](#testing)
- [Adding your own module](#adding-your-own-module)
- [Technology stack](#technology-stack)
- [Documentation](#documentation)
- [Contributing](#contributing)
- [Authors](#authors)
- [Support and contact](#support-and-contact)
- [License](#license)

---

## Why this template

Most Laravel applications grow around controllers and Eloquent models, and the business rules end up spread across both. This template separates them from the start:

- **Business rules live in plain PHP.** The Domain layer has no Laravel, no Eloquent and no HTTP, so it is fast to test and easy to read.
- **Use cases are explicit.** Every action is a command or query with its own handler in the Application layer.
- **Laravel is an adapter.** Eloquent, Fortify, Jetstream, Sanctum and the HTTP layer sit at the edges and can change without touching the rules.
- **The rules are enforced.** An architecture test fails the build if an inner layer imports an outer one.

It is a starting point for a microservice or a modular monolith in PHP: copy the Task module, rename it, and build your own.

---

## Architecture at a glance

```
            ┌───────────────────────────────────────────────┐
            │  Presentation   HTTP controllers, requests,   │
            │                 resources, Inertia middleware  │
            │  ┌─────────────────────────────────────────┐  │
            │  │ Application   commands, queries,        │  │
            │  │               handlers, DTOs            │  │
            │  │  ┌───────────────────────────────────┐  │  │
            │  │  │ Domain   entities, value objects, │  │  │
            │  │  │          repository interfaces,   │  │  │
            │  │  │          domain exceptions        │  │  │
            │  │  └───────────────────────────────────┘  │  │
            │  └─────────────────────────────────────────┘  │
            │  Infrastructure  Eloquent models and          │
            │                  repositories, clock, Fortify, │
            │                  Jetstream, service providers  │
            └───────────────────────────────────────────────┘
                 dependencies point inwards only
```

| Layer | Namespace | Contains | May depend on |
|---|---|---|---|
| **Domain** | `App\Domain` | Entities, value objects, repository interfaces (ports), domain exceptions | nothing (plain PHP) |
| **Application** | `App\Application` | Commands, queries, their handlers, DTOs | Domain |
| **Infrastructure** | `App\Infrastructure` | Eloquent models, repository implementations (adapters), clock, Fortify/Jetstream actions, service providers | Domain, Application, Laravel |
| **Presentation** | `App\Presentation` | Controllers, form requests, API resources, middleware, domain exception → HTTP mapping | Application, Domain, Laravel |

The full description, with the request flow and design decisions, is in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

---

## Project structure

The Laravel application lives in [`src/clean_architecture_service_laravel`](src/clean_architecture_service_laravel).

```
app/
├── Domain/
│   ├── Shared/                 Clock port, DomainException
│   └── Task/
│       ├── Entities/           Task aggregate
│       ├── ValueObjects/       TaskId, TaskTitle, TaskStatus
│       ├── Repositories/       TaskRepository (port)
│       └── Exceptions/         TaskNotFound, TaskAlreadyCompleted, InvalidTaskTitle
├── Application/
│   └── Task/
│       ├── Commands/           CreateTask, UpdateTask, CompleteTask, DeleteTask + handlers
│       ├── Queries/            ListTasks, GetTask + handlers
│       ├── DTO/                TaskData
│       └── OwnedTasks.php      loads a task for its owner
├── Infrastructure/
│   ├── Persistence/Eloquent/   User and TaskModel, EloquentTaskRepository (adapter)
│   ├── Identity/               Fortify and Jetstream actions (registration, profile, deletion)
│   ├── Time/                   SystemClock (adapter)
│   └── Providers/              AppServiceProvider (port → adapter bindings), Fortify, Jetstream
└── Presentation/
    └── Http/
        ├── Controllers/Api/V1/ TaskController
        ├── Requests/Task/      StoreTaskRequest, UpdateTaskRequest
        ├── Resources/          TaskResource
        ├── Middleware/         HandleInertiaRequests
        └── DomainExceptionHandler.php
tests/
├── Unit/Domain/                the Task aggregate, no framework
├── Unit/Application/           use cases with an in-memory repository and a fixed clock
├── Feature/Api/                the REST API end to end (Sanctum, SQLite in memory)
├── Feature/                    Jetstream authentication and profile flows
└── Architecture/               the dependency rule between layers
```

---

## Getting started

### Requirements

- PHP 8.2 or later with the `pdo_sqlite` (or MySQL/PostgreSQL) extension
- Composer 2
- Node.js 20+ and npm (for the Jetstream/Inertia front end)

### Installation

```bash
git clone https://github.com/itsharppro/clean_architecture_service_laravel.git
cd clean_architecture_service_laravel/src/clean_architecture_service_laravel

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate

npm install
npm run build
```

### Running

```bash
composer run dev        # web server, queue worker, log viewer and Vite together
# or
php artisan serve
```

Open http://localhost:8000, register an account and you are signed in to the Jetstream dashboard.

To call the API, create a Sanctum token, for example in Tinker:

```bash
php artisan tinker
>>> App\Infrastructure\Persistence\Eloquent\Models\User::first()->createToken('cli')->plainTextToken
```

---

## The example module: Tasks

The Task module shows every layer in use. A signed-in user creates, edits, completes and deletes their own tasks.

- **Domain:** `Task` keeps its invariants. A title is trimmed, not empty and at most 200 characters. A completed task records when it was completed and cannot be completed twice.
- **Application:** each action is a command or query with a handler. `OwnedTasks` loads a task only for its owner. Another user's task, or a malformed id, is reported as *not found*, so the API never reveals that it exists.
- **Infrastructure:** `EloquentTaskRepository` maps the `tasks` table to the aggregate and back. `SystemClock` supplies the time, so tests can freeze it.
- **Presentation:** `TaskController` validates input, builds the command, calls the handler and returns a `TaskResource`. `DomainExceptionHandler` turns domain exceptions into 404, 409 or 422 responses.

---

## REST API

All endpoints are under `/api/v1`, need a Sanctum token (`Authorization: Bearer <token>`) and are limited to 60 requests per minute per user.

| Method | Endpoint | Description | Success |
|---|---|---|---|
| `GET` | `/api/v1/tasks?status=open\|completed` | List your tasks, newest first | 200 |
| `POST` | `/api/v1/tasks` | Create a task: `title` (required), `description` | 201 |
| `GET` | `/api/v1/tasks/{id}` | Show one task | 200 |
| `PATCH` | `/api/v1/tasks/{id}` | Change `title`, `description` (null clears it), `completed` (true/false) | 200 |
| `POST` | `/api/v1/tasks/{id}/complete` | Mark as completed | 200 |
| `DELETE` | `/api/v1/tasks/{id}` | Delete | 204 |

Errors: `401` without a token, `404` for an unknown task or another user's task, `409` when completing a completed task, `422` for invalid input.

```bash
curl -X POST http://localhost:8000/api/v1/tasks \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -d title="Prepare release" -d description="Changelog and tag"
```

```json
{
  "data": {
    "id": "3f1c2a8e-5b7d-4e0a-9c41-2d6b8f0e7a15",
    "title": "Prepare release",
    "description": "Changelog and tag",
    "status": "open",
    "created_at": "2025-02-01T10:00:00+00:00",
    "completed_at": null
  }
}
```

Request and response details for every endpoint: [docs/API.md](docs/API.md).

---

## Testing

```bash
php artisan test                       # everything
php artisan test --testsuite=Unit      # Domain and Application, no database
php artisan test --testsuite=Feature   # HTTP API and Jetstream flows
php artisan test --testsuite=Architecture
vendor/bin/pint --test                 # code style
```

Feature tests run against SQLite in memory (see `phpunit.xml`). GitHub Actions runs the tests and Pint on every push and pull request ([`.github/workflows/tests.yml`](.github/workflows/tests.yml)).

---

## Adding your own module

1. **Domain:** add `app/Domain/<Module>/` with the entity, value objects, a repository interface and exceptions. Plain PHP only.
2. **Application:** add commands, queries and handlers in `app/Application/<Module>/`. They use the repository interface and the `Clock`, never Eloquent.
3. **Infrastructure:** add a migration, an Eloquent model and a repository adapter, then bind the interface to the adapter in `AppServiceProvider::$singletons`.
4. **Presentation:** add a controller, form requests and a resource, register the routes, and map new domain exceptions in `DomainExceptionHandler`.
5. **Tests:** unit tests for the domain and use cases, a feature test for the API. The architecture test checks the new layers automatically.

The step-by-step guide with code is in [docs/ADDING_A_MODULE.md](docs/ADDING_A_MODULE.md).

---

## Technology stack

- **Laravel 11**, PHP 8.2+
- **Laravel Sanctum** for API tokens
- **Laravel Jetstream** and **Fortify** for registration, login, two-factor authentication, profile and account deletion
- **Inertia.js** with **Vue 3** and **Tailwind CSS** for the web interface
- **PHPUnit 11** and **Laravel Pint**

---

## Documentation

- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md): the layers, the dependency rule, the request flow and the design decisions
- [docs/API.md](docs/API.md): the REST API reference
- [docs/ADDING_A_MODULE.md](docs/ADDING_A_MODULE.md): adding a new module step by step
- [CONTRIBUTING.md](CONTRIBUTING.md): how to contribute

---

## Contributing

Contributions are welcome. Please read [CONTRIBUTING.md](CONTRIBUTING.md) and open an issue or a pull request on [GitHub](https://github.com/itsharppro/clean_architecture_service_laravel).

---

## Authors

| | |
|---|---|
| **IT#Pro Software Development** | Founder, developer and maintainer: [itsharppro.com](https://itsharppro.com), [info@itsharppro.com](mailto:info@itsharppro.com), GitHub organization [itsharppro](https://github.com/itsharppro) and account [DevITSharpPRO](https://github.com/DevITSharpPRO) |
| **Andrii Voznesenskyi** | Author and lead developer: GitHub [@SaintAngeLs](https://github.com/SaintAngeLs), [voznesenskijandrej5@gmail.com](mailto:voznesenskijandrej5@gmail.com) |

### Find us on GitHub

- **Andrii Voznesenskyi** (SaintAngeLs), author and lead developer, Warsaw, Poland: [https://github.com/SaintAngeLs](https://github.com/SaintAngeLs)
- **IT#Pro Software Development** (itsharppro), the GitHub organization behind this project: [https://github.com/itsharppro](https://github.com/itsharppro)
- **DevITSharpPRO**, the IT#Pro team account: [https://github.com/DevITSharpPRO](https://github.com/DevITSharpPRO)
- **Paralax**, the IT#Pro .NET microservices framework: [https://github.com/itsharppro/Paralax](https://github.com/itsharppro/Paralax)

---

## Support and contact

This project is developed and maintained by the **IT#Pro Software Development** team, led by **Andrii Voznesenskyi** ([SaintAngeLs](https://github.com/SaintAngeLs)).

Please send all inquiries and requests (support, consulting, custom development, partnerships) to:

- **[info@itsharppro.com](mailto:info@itsharppro.com)**
- **[voznesenskijandrej5@gmail.com](mailto:voznesenskijandrej5@gmail.com)** (Andrii Voznesenskyi)

Website: **[itsharppro.com](https://itsharppro.com)**. Bugs and feature requests: [GitHub Issues](https://github.com/itsharppro/clean_architecture_service_laravel/issues).

---

## License

Released under the [MIT License](LICENSE). Copyright © IT#Pro Software Development.

<sub>Keywords: Laravel clean architecture, Laravel DDD, domain-driven design PHP, hexagonal architecture Laravel, ports and adapters, CQRS Laravel, Laravel service template, Laravel microservice, Laravel 11 starter, IT#Pro, itsharppro, Andrii Voznesenskyi, SaintAngeLs.</sub>
