<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_cannot_access_categories(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();
        $this->postJson('/api/categories', ['name' => 'Tech'])->assertUnauthorized();
    }

    public function test_authenticated_user_can_list_all_categories(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Category::factory()->for($user)->create(['name' => 'Own Category']);
        Category::factory()->for($otherUser)->create(['name' => 'Other Category']);

        Sanctum::actingAs($user);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_authenticated_user_can_view_any_category(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $category = Category::factory()->for($owner)->create(['name' => 'Shared View']);

        Sanctum::actingAs($viewer);

        $this->getJson("/api/categories/{$category->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $category->id)
            ->assertJsonPath('data.name', 'Shared View')
            ->assertJsonPath('data.user_id', $owner->id);
    }

    public function test_authenticated_user_can_create_category(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/categories', [
            'name' => 'Backend',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Backend')
            ->assertJsonPath('data.user_id', $user->id);

        $this->assertDatabaseHas('categories', [
            'name' => 'Backend',
            'user_id' => $user->id,
        ]);
    }

    public function test_authenticated_user_can_create_category_with_null_name(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/categories', ['name' => null])
            ->assertCreated()
            ->assertJsonPath('data.name', null)
            ->assertJsonPath('data.user_id', $user->id);
    }

    public function test_create_category_validates_name_type(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/categories', ['name' => ['invalid']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_owner_can_update_category(): void
    {
        $owner = User::factory()->create();
        $category = Category::factory()->for($owner)->create(['name' => 'Old Name']);

        Sanctum::actingAs($owner);

        $this->putJson("/api/categories/{$category->id}", ['name' => 'New Name'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'New Name',
        ]);
    }

    public function test_non_owner_cannot_update_category(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::factory()->for($owner)->create(['name' => 'Original']);

        Sanctum::actingAs($otherUser);

        $this->putJson("/api/categories/{$category->id}", ['name' => 'Hacked'])
            ->assertForbidden();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Original',
        ]);
    }

    public function test_owner_can_delete_category(): void
    {
        $owner = User::factory()->create();
        $category = Category::factory()->for($owner)->create();

        Sanctum::actingAs($owner);

        $this->deleteJson("/api/categories/{$category->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_non_owner_cannot_delete_category(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::factory()->for($owner)->create();

        Sanctum::actingAs($otherUser);

        $this->deleteJson("/api/categories/{$category->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
