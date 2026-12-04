# REST API reference

The API of **Clean Architecture Service for Laravel**, by [IT#Pro Software Development](https://itsharppro.com).

- Base URL: `/api/v1`
- Authentication: a Laravel Sanctum token, sent as `Authorization: Bearer <token>`
- Send `Accept: application/json` with every request
- Rate limit: 60 requests per minute per user (`429 Too Many Requests` above that)
- Dates: ISO 8601 with offset, e.g. `2025-02-01T10:00:00+00:00`

## The task object

| Field | Type | Description |
|---|---|---|
| `id` | string (UUID) | Task identifier |
| `title` | string | 1–200 characters, trimmed |
| `description` | string or null | Free text, up to 5000 characters |
| `status` | `open` or `completed` | |
| `created_at` | string (date) | When the task was created |
| `completed_at` | string (date) or null | When the task was completed |

## Endpoints

### List tasks

`GET /api/v1/tasks`

| Query | Description |
|---|---|
| `status` | Optional: `open` or `completed` |

Returns `200` with `{"data": [task, ...]}`, newest first. Only the caller's tasks are returned.

### Create a task

`POST /api/v1/tasks`

```json
{ "title": "Prepare release", "description": "Changelog and tag" }
```

Returns `201` with `{"data": task}`.

### Show a task

`GET /api/v1/tasks/{id}`

Returns `200` with `{"data": task}`.

### Update a task

`PATCH /api/v1/tasks/{id}` (or `PUT`)

All fields are optional; only the fields sent are changed.

```json
{ "title": "Prepare 1.0 release", "description": null, "completed": true }
```

- `description: null` removes the description.
- `completed: true` completes an open task; `completed: false` reopens a completed one.

Returns `200` with `{"data": task}`.

### Complete a task

`POST /api/v1/tasks/{id}/complete`

Returns `200` with `{"data": task}`, or `409` if the task is already completed.

### Delete a task

`DELETE /api/v1/tasks/{id}`

Returns `204` with no body.

## Errors

| Status | When | Body |
|---|---|---|
| `401` | Missing or invalid token | `{"message": "Unauthenticated."}` |
| `404` | Unknown id, malformed id, or a task of another user | `{"message": "Task … was not found."}` |
| `409` | Completing a task that is already completed | `{"message": "Task … is already completed."}` |
| `422` | Invalid input | `{"message": "...", "errors": {"title": ["..."]}}` |
| `429` | Rate limit exceeded | |

## Example session

```bash
TOKEN=...   # e.g. User::first()->createToken('cli')->plainTextToken in php artisan tinker
API=http://localhost:8000/api/v1
H=(-H "Authorization: Bearer $TOKEN" -H "Accept: application/json")

curl "${H[@]}" -X POST "$API/tasks" -d title="Write docs"
curl "${H[@]}" "$API/tasks?status=open"
curl "${H[@]}" -X POST "$API/tasks/<id>/complete"
curl "${H[@]}" -X DELETE "$API/tasks/<id>"
```

---

Questions and requests: [info@itsharppro.com](mailto:info@itsharppro.com) or [voznesenskijandrej5@gmail.com](mailto:voznesenskijandrej5@gmail.com) (Andrii Voznesenskyi, [SaintAngeLs](https://github.com/SaintAngeLs)).
