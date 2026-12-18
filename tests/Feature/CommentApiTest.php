<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class CommentApiTest extends TestCase
{
    use RefreshDatabase;

    private function album(User $owner): Album
    {
        return Album::create([
            'user_id' => $owner->id,
            'type' => 'Сингл',
            'title' => 'Тестовый альбом',
            'artist' => 'Тестовый исполнитель',
            'release_year' => 2024,
            'genre' => 'Рок',
        ]);
    }

    public function test_comment_api_requires_a_bearer_token(): void
    {
        $this->getJson('/api/comments')->assertUnauthorized();
    }

    public function test_comment_api_can_list_create_and_update_comments(): void
    {
        $author = User::factory()->create();
        Passport::actingAs($author, ['comments:read', 'comments:write']);
        $album = $this->album(User::factory()->create());

        $existing = $album->comments()->create([
            'user_id' => $author->id,
            'body' => 'Старый комментарий',
        ]);

        $this->getJson('/api/comments')
            ->assertOk()
            ->assertJsonPath('data.0.body', 'Старый комментарий')
            ->assertJsonPath('data.0.user.id', $author->id)
            ->assertJsonPath('data.0.album.id', $album->id);

        $this->getJson('/api/comments/'.$existing->id)
            ->assertOk()
            ->assertJsonPath('data.id', $existing->id);

        $this->getJson('/api/albums/'.$album->id.'/comments')
            ->assertOk()
            ->assertJsonPath('data.0.id', $existing->id);

        $created = $this->postJson('/api/albums/'.$album->id.'/comments', [
            'body' => '  Новый комментарий через API  ',
            'user_id' => $album->user_id,
        ])->assertCreated()
            ->assertJsonPath('data.body', 'Новый комментарий через API')
            ->assertJsonPath('data.user.id', $author->id)
            ->assertJsonPath('data.album.id', $album->id);

        $commentId = $created->json('data.id');

        $this->putJson('/api/comments/'.$commentId, [
            'body' => 'Обновлённый комментарий через API',
        ])->assertOk()
            ->assertJsonPath('data.body', 'Обновлённый комментарий через API');

        $this->assertDatabaseHas('comments', [
            'id' => $commentId,
            'user_id' => $author->id,
            'album_id' => $album->id,
            'body' => 'Обновлённый комментарий через API',
        ]);
    }

    public function test_only_comment_author_or_admin_can_update_comment(): void
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $album = $this->album($author);
        $comment = $album->comments()->create([
            'user_id' => $author->id,
            'body' => 'Комментарий автора',
        ]);

        Passport::actingAs($otherUser, ['comments:write']);
        $this->putJson('/api/comments/'.$comment->id, [
            'body' => 'Чужое изменение',
        ])->assertForbidden();

        Passport::actingAs($admin, ['comments:write']);
        $this->putJson('/api/comments/'.$comment->id, [
            'body' => 'Изменено администратором',
        ])->assertOk()
            ->assertJsonPath('data.body', 'Изменено администратором');
    }

    public function test_comment_write_scope_is_required(): void
    {
        $user = User::factory()->create();
        $album = $this->album($user);
        Passport::actingAs($user, ['comments:read']);

        $this->postJson('/api/albums/'.$album->id.'/comments', [
            'body' => 'Комментарий без права записи',
        ])->assertForbidden();
    }
}
