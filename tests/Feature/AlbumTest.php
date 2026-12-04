<?php

namespace Tests\Feature;

use App\Models\Album;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlbumTest extends TestCase
{
    use RefreshDatabase;

    // данные корректного альбома
    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'type' => 'Сингл',
            'title' => 'Тестовый сингл',
            'artist' => 'Тестовый исполнитель',
            'release_year' => 2024,
            'genre' => 'Рок',
            'description' => 'Короткое описание',
            'tracks' => [
                [
                    'title' => 'Первый трек',
                    'duration_seconds' => 120,
                    'availability_code' => 0,
                ],
            ],
        ], $overrides);
    }

    public function test_root_redirects_to_albums(): void
    {
        $this->get('/')->assertRedirect('/albums');
    }

    public function test_albums_index_is_available(): void
    {
        $this->get('/albums')->assertOk();
    }

    public function test_album_can_be_created(): void
    {
        $this->post('/albums', $this->payload())->assertRedirect('/albums');

        $this->assertDatabaseHas('albums', ['title' => 'Тестовый сингл']);
        $this->assertDatabaseHas('tracks', ['title' => 'Первый трек', 'duration_seconds' => 120]);
    }

    public function test_empty_optional_fields_are_allowed(): void
    {
        $payload = $this->payload([
            'genre' => '',
            'description' => '',
        ]);

        $this->post('/albums', $payload)->assertRedirect('/albums');

        $this->assertDatabaseHas('albums', [
            'title' => 'Тестовый сингл',
            'genre' => null,
            'description' => null,
        ]);
    }

    public function test_duplicate_album_is_rejected(): void
    {
        $this->post('/albums', $this->payload());
        $this->post('/albums', $this->payload())->assertSessionHasErrors('duplicate');

        $this->assertSame(1, Album::withTrashed()->count());
    }

    public function test_one_second_difference_is_not_duplicate(): void
    {
        $this->post('/albums', $this->payload());
        $this->post('/albums', $this->payload([
            'tracks' => [
                [
                    'title' => 'Первый трек',
                    'duration_seconds' => 121,
                    'availability_code' => 0,
                ],
            ],
        ]))->assertRedirect('/albums');

        $this->assertSame(2, Album::withTrashed()->count());
    }

    public function test_duplicate_from_trash_offers_quick_restore(): void
    {
        $this->post('/albums', $this->payload());
        $album = Album::firstOrFail();
        $this->delete('/albums/' . $album->id);

        $response = $this->from('/albums/create')->post('/albums', $this->payload());

        $response->assertRedirect('/albums/create');
        $response->assertSessionHasErrors('duplicate');
        $response->assertSessionHas('duplicateAlbum', function (array $data) use ($album) {
            return $data['id'] === $album->id
                && $data['trashed'] === true
                && $data['title'] === 'Тестовый сингл';
        });

        $this->get('/albums/create')
            ->assertOk()
            ->assertSee('Восстановить из корзины');
    }

    public function test_quick_restore_from_duplicate_opens_album(): void
    {
        $this->post('/albums', $this->payload());
        $album = Album::firstOrFail();
        $this->delete('/albums/' . $album->id);

        $this->patch('/albums/' . $album->id . '/restore', ['redirect' => 'album'])
            ->assertRedirect('/albums/' . $album->id)
            ->assertSessionHas('success', 'Альбом восстановлен.');

        $this->assertNotSoftDeleted('albums', ['id' => $album->id]);
        $this->assertSame(1, Album::count());
    }

    public function test_album_can_be_soft_deleted(): void
    {
        $this->post('/albums', $this->payload());

        $album = Album::firstOrFail();
        $this->delete('/albums/' . $album->id)->assertRedirect('/albums');

        $this->assertSoftDeleted('albums', ['id' => $album->id]);
        $this->assertNull(Album::find($album->id));
        $this->assertNotNull(Album::withTrashed()->find($album->id));
    }

    public function test_trash_page_shows_deleted_album(): void
    {
        $this->post('/albums', $this->payload());
        $album = Album::firstOrFail();
        $this->delete('/albums/' . $album->id);

        $this->get('/albums/trash')
            ->assertOk()
            ->assertSee('Тестовый сингл');
    }

    public function test_trashed_album_can_be_restored(): void
    {
        $this->post('/albums', $this->payload());
        $album = Album::firstOrFail();
        $this->delete('/albums/' . $album->id);

        $this->patch('/albums/' . $album->id . '/restore')
            ->assertRedirect('/albums/trash');

        $this->assertNotSoftDeleted('albums', ['id' => $album->id]);
        $this->assertSame(1, Album::count());
    }

    public function test_trashed_album_can_be_force_deleted(): void
    {
        $this->post('/albums', $this->payload());
        $album = Album::firstOrFail();
        $this->delete('/albums/' . $album->id);

        $this->delete('/albums/' . $album->id . '/force-delete')
            ->assertRedirect('/albums/trash');

        $this->assertDatabaseMissing('albums', ['id' => $album->id]);
        $this->assertDatabaseMissing('tracks', ['album_id' => $album->id]);
        $this->assertSame(0, Album::withTrashed()->count());
    }
}
