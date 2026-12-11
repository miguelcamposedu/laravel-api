<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_cannot_access_posts(): void
    {
        $this->getJson('/api/posts')->assertUnauthorized();
        $this->postJson('/api/posts', ['title' => 'Hello'])->assertUnauthorized();
    }

    public function test_authenticated_user_can_list_all_posts(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Post::factory()->for($user)->create(['title' => 'Own Post']);
        Post::factory()->for($otherUser)->create(['title' => 'Other Post']);

        Sanctum::actingAs($user);

        $this->getJson('/api/posts')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_authenticated_user_can_view_any_post(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $post = Post::factory()->for($owner)->create(['title' => 'Public Detail']);

        Sanctum::actingAs($viewer);

        $this->getJson("/api/posts/{$post->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $post->id)
            ->assertJsonPath('data.title', 'Public Detail')
            ->assertJsonPath('data.user_id', $owner->id);
    }

    public function test_authenticated_user_can_create_post(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/posts', [
            'title' => 'Laravel 13 API',
            'description' => 'Testing post creation.',
            'category_id' => $category->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Laravel 13 API')
            ->assertJsonPath('data.description', 'Testing post creation.')
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.category_id', $category->id);

        $this->assertDatabaseHas('posts', [
            'title' => 'Laravel 13 API',
            'user_id' => $user->id,
            'category_id' => $category->id,
        ]);
    }

    public function test_create_post_requires_valid_category(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/posts', [
            'title' => 'Invalid Category Post',
            'category_id' => 99999,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_owner_can_update_post(): void
    {
        $owner = User::factory()->create();
        $post = Post::factory()->for($owner)->create(['title' => 'Old Title']);

        Sanctum::actingAs($owner);

        $this->putJson("/api/posts/{$post->id}", [
            'title' => 'Updated Title',
            'description' => 'Updated description',
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Title')
            ->assertJsonPath('data.description', 'Updated description');

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Updated Title',
        ]);
    }

    public function test_non_owner_cannot_update_post(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = Post::factory()->for($owner)->create(['title' => 'Original Title']);

        Sanctum::actingAs($otherUser);

        $this->putJson("/api/posts/{$post->id}", ['title' => 'Hacked Title'])
            ->assertForbidden();

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Original Title',
        ]);
    }

    public function test_owner_can_delete_post(): void
    {
        $owner = User::factory()->create();
        $post = Post::factory()->for($owner)->create();

        Sanctum::actingAs($owner);

        $this->deleteJson("/api/posts/{$post->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_non_owner_cannot_delete_post(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = Post::factory()->for($owner)->create();

        Sanctum::actingAs($otherUser);

        $this->deleteJson("/api/posts/{$post->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('posts', ['id' => $post->id]);
    }
}
