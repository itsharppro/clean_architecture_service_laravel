# Adding a module

This guide adds a new module next to the example `Task` module, layer by layer. The example is a small **Note** module: a user writes notes and can pin them.

Every step lists the files to create. The Task module contains a complete, working version of each file to copy from.

## 1. Domain: the rules (`app/Domain/Note`)

Plain PHP only: no `Illuminate\`, no Eloquent. The architecture test fails if you import them.

```php
// app/Domain/Note/ValueObjects/NoteId.php        same as TaskId (UUID)
// app/Domain/Note/Entities/Note.php
final class Note
{
    private function __construct(
        private readonly NoteId $id,
        private readonly int $ownerId,
        private string $body,
        private bool $pinned,
        private readonly DateTimeImmutable $createdAt,
    ) {}

    public static function write(NoteId $id, int $ownerId, string $body, DateTimeImmutable $now): self
    {
        $body = trim($body);
        if ($body === '') {
            throw EmptyNote::create();
        }

        return new self($id, $ownerId, $body, false, $now);
    }

    public function pin(): void { $this->pinned = true; }
    // getters ...
}

// app/Domain/Note/Repositories/NoteRepository.php (the port)
interface NoteRepository
{
    public function find(NoteId $id): ?Note;
    /** @return list<Note> */
    public function forOwner(int $ownerId): array;
    public function save(Note $note): void;
}

// app/Domain/Note/Exceptions/EmptyNote.php        extends App\Domain\Shared\DomainException
```

## 2. Application: the use cases (`app/Application/Note`)

One command or query object and one handler per action. Handlers receive ports through the constructor.

```php
final readonly class WriteNote
{
    public function __construct(public int $ownerId, public string $body) {}
}

final readonly class WriteNoteHandler
{
    public function __construct(private NoteRepository $notes, private Clock $clock) {}

    public function handle(WriteNote $command): NoteData
    {
        $note = Note::write(NoteId::generate(), $command->ownerId, $command->body, $this->clock->now());
        $this->notes->save($note);

        return NoteData::fromEntity($note);
    }
}
```

Check ownership in the Application layer (like `OwnedTasks`) so every use case is protected.

## 3. Infrastructure: storage and wiring

1. A migration: `php artisan make:migration create_notes_table`.
2. An Eloquent model in `app/Infrastructure/Persistence/Eloquent/Models/NoteModel.php`, with `newFactory()` if you add a factory.
3. The adapter `app/Infrastructure/Persistence/Eloquent/Repositories/EloquentNoteRepository.php` implementing `NoteRepository`, mapping rows with `Note::reconstitute()`.
4. Bind the port to the adapter in `AppServiceProvider`:

```php
public array $singletons = [
    TaskRepository::class => EloquentTaskRepository::class,
    NoteRepository::class => EloquentNoteRepository::class,
    Clock::class => SystemClock::class,
];
```

## 4. Presentation: HTTP

1. `app/Presentation/Http/Requests/Note/StoreNoteRequest.php`: input validation.
2. `app/Presentation/Http/Resources/NoteResource.php`: the JSON shape.
3. `app/Presentation/Http/Controllers/Api/V1/NoteController.php`: builds the command, calls the handler, returns the resource.
4. Routes in `routes/api.php`, inside the `v1` group:

```php
Route::apiResource('notes', NoteController::class)->only(['index', 'store']);
Route::post('notes/{note}/pin', [NoteController::class, 'pin'])->name('notes.pin');
```

5. Map new domain exceptions to HTTP statuses in `app/Presentation/Http/DomainExceptionHandler.php`:

```php
EmptyNote::class => Response::HTTP_UNPROCESSABLE_ENTITY,
```

## 5. Tests

- `tests/Unit/Domain/NoteTest.php`: the entity rules, with PHPUnit's `TestCase` (no Laravel).
- `tests/Unit/Application/NoteUseCasesTest.php`: handlers with an in-memory repository and `Tests\Support\FixedClock`.
- `tests/Feature/Api/NoteApiTest.php`: the endpoints with `Sanctum::actingAs()` and `RefreshDatabase`.

Run `php artisan test` and `vendor/bin/pint --test`. The architecture test covers the new folders automatically.

---

Part of **Clean Architecture Service for Laravel** by [IT#Pro Software Development](https://itsharppro.com) and Andrii Voznesenskyi ([SaintAngeLs](https://github.com/SaintAngeLs)).
