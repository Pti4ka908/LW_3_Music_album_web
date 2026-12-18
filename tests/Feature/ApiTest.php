<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function userWithScopes(array $scopes): User
    {
        $user = User::factory()->create();
        Passport::actingAs($user, $scopes);

        return $user;
    }

    private function album(User $owner, array $overrides = []): Album
    {
        return Album::create(array_replace([
            'user_id' => $owner->id,
            'type' => 'Сингл',
            'title' => 'Тестовый альбом',
            'artist' => 'Тестовый исполнитель',
            'release_year' => 2024,
            'genre' => 'Рок',
        ], $overrides));
    }

    public function test_api_requires_a_bearer_token(): void
    {
        $this->getJson('/api/albums')->assertUnauthorized();
    }

    public function test_album_api_returns_friend_flag_and_tracks(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create();
        $viewer->friends()->attach($owner);
        $album = $this->album($owner);
        $album->tracks()->create([
            'track_number' => 1,
            'title' => 'Первый трек',
            'duration_seconds' => 125,
            'availability_code' => 0,
        ]);
        Passport::actingAs($viewer, ['albums:read']);

        $this->getJson('/api/albums/'.$album->id)
            ->assertOk()
            ->assertJsonPath('data.is_friend', true)
            ->assertJsonPath('data.tracks.0.title', 'Первый трек')
            ->assertJsonPath('data.tracks.0.album.title', 'Тестовый альбом');
    }

    public function test_api_can_create_and_update_album(): void
    {
        $owner = $this->userWithScopes(['albums:read', 'albums:write']);

        $response = $this->postJson('/api/albums', [
            'type' => 'Сингл',
            'title' => 'Новый альбом',
            'artist' => 'Новый исполнитель',
            'release_year' => 2025,
            'genre' => 'Рок',
        ])->assertCreated()
            ->assertJsonPath('data.user.id', $owner->id);

        $albumId = $response->json('data.id');

        $this->putJson('/api/albums/'.$albumId, [
            'title' => 'Обновлённый альбом',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Обновлённый альбом');
    }

    public function test_api_can_add_and_update_track_with_related_album(): void
    {
        $owner = $this->userWithScopes(['tracks:read', 'tracks:write']);
        $album = $this->album($owner);

        $response = $this->postJson('/api/albums/'.$album->id.'/tracks', [
            'title' => 'Первый трек',
            'duration_seconds' => 180,
            'availability_code' => 0,
            'explicit' => false,
        ])->assertCreated()
            ->assertJsonPath('data.track_number', 1)
            ->assertJsonPath('data.album.id', $album->id)
            ->assertJsonPath('data.is_friend', false);

        $trackId = $response->json('data.id');

        $this->putJson('/api/albums/'.$album->id.'/tracks/'.$trackId, [
            'title' => 'Переименованный трек',
            'duration_seconds' => 200,
            'availability_code' => 0,
        ])->assertOk()
            ->assertJsonPath('data.title', 'Переименованный трек');

        $this->assertDatabaseHas('tracks', [
            'id' => $trackId,
            'album_id' => $album->id,
            'title' => 'Переименованный трек',
        ]);
    }

    public function test_api_write_scope_is_required(): void
    {
        $this->userWithScopes(['albums:read']);

        $this->postJson('/api/albums', [
            'type' => 'Сингл',
            'title' => 'Новый альбом',
            'artist' => 'Новый исполнитель',
            'release_year' => 2025,
        ])->assertForbidden();
    }
}
