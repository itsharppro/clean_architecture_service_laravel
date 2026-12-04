<?php

namespace Tests\Feature\Api;

use App\Infrastructure\Persistence\Eloquent\Models\TaskModel;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_get_401(): void
    {
        $this->getJson('/api/v1/tasks')->assertUnauthorized();
    }

    public function test_full_task_lifecycle(): void
    {
        Carbon::setTestNow('2025-02-01 10:00:00');
        Sanctum::actingAs($user = User::factory()->create());

        $id = $this->postJson('/api/v1/tasks', ['title' => '  Prepare release  ', 'description' => 'Changelog and tag'])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Prepare release')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.created_at', '2025-02-01T10:00:00+00:00')
            ->json('data.id');

        $this->assertDatabaseHas('tasks', ['id' => $id, 'user_id' => $user->id, 'status' => 'open']);

        $this->getJson("/api/v1/tasks/{$id}")->assertOk()->assertJsonPath('data.description', 'Changelog and tag');

        $this->patchJson("/api/v1/tasks/{$id}", ['title' => 'Prepare 1.0 release', 'description' => null])
            ->assertOk()
            ->assertJsonPath('data.title', 'Prepare 1.0 release')
            ->assertJsonPath('data.description', null);

        Carbon::setTestNow('2025-02-02 09:15:00');
        $this->postJson("/api/v1/tasks/{$id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.completed_at', '2025-02-02T09:15:00+00:00');

        $this->postJson("/api/v1/tasks/{$id}/complete")->assertStatus(409);

        $this->getJson('/api/v1/tasks?status=completed')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/tasks?status=open')->assertOk()->assertJsonCount(0, 'data');

        $this->deleteJson("/api/v1/tasks/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('tasks', ['id' => $id]);
        $this->getJson("/api/v1/tasks/{$id}")->assertNotFound();
    }

    public function test_validation_errors(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/tasks', ['title' => ''])->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->postJson('/api/v1/tasks', ['title' => str_repeat('x', 201)])->assertUnprocessable();
        $this->postJson('/api/v1/tasks', ['title' => '   '])->assertUnprocessable();
        $this->getJson('/api/v1/tasks?status=archived')->assertUnprocessable();
    }

    public function test_users_only_see_their_own_tasks(): void
    {
        $other = TaskModel::factory()->create(['title' => 'Not yours']);
        $mine = TaskModel::factory()->create(['title' => 'Mine']);
        Sanctum::actingAs($mine->owner);

        $this->getJson('/api/v1/tasks')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Mine');
        $this->getJson("/api/v1/tasks/{$other->id}")->assertNotFound();
        $this->patchJson("/api/v1/tasks/{$other->id}", ['title' => 'Hacked'])->assertNotFound();
        $this->deleteJson("/api/v1/tasks/{$other->id}")->assertNotFound();
        $this->getJson('/api/v1/tasks/not-a-uuid')->assertNotFound();

        $this->assertDatabaseHas('tasks', ['id' => $other->id, 'title' => 'Not yours']);
    }

    public function test_deleting_a_user_deletes_their_tasks(): void
    {
        $task = TaskModel::factory()->create();
        $task->owner->delete();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }
}
