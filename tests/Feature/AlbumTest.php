<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlbumTest extends TestCase
{
    use RefreshDatabase;

    // пользователь-владелец тестовых альбомов
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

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
        $this->get('/albums')
            ->assertOk()
            ->assertSee('Все альбомы')
            ->assertSee('Общая подборка карточек, созданных всеми зарегистрированными пользователями');
    }

    public function test_album_can_be_created(): void
    {
        $this->post('/albums', $this->payload())->assertRedirect('/albums');

        $this->assertDatabaseHas('albums', ['title' => 'Тестовый сингл']);
        $this->assertDatabaseHas('tracks', ['title' => 'Первый трек', 'duration_seconds' => 120]);
    }

    public function test_track_title_min_length_is_two(): void
    {
        $this->post('/albums', $this->payload([
            'tracks' => [
                [
                    'title' => 'Я',
                    'duration_seconds' => 120,
                    'availability_code' => 0,
                ],
            ],
        ]))->assertSessionHasErrors('tracks.0.title');

        $this->post('/albums', $this->payload([
            'tracks' => [
                [
                    'title' => 'Яд',
                    'duration_seconds' => 120,
                    'availability_code' => 0,
                ],
            ],
        ]))->assertRedirect('/albums');

        $this->assertDatabaseHas('tracks', ['title' => 'Яд']);
    }

    public function test_duplicate_track_titles_are_rejected_within_the_same_album(): void
    {
        $payload = $this->payload([
            'tracks' => [
                ['title' => 'Один трек', 'duration_seconds' => 120, 'availability_code' => 0],
                ['title' => 'Один трек', 'duration_seconds' => 130, 'availability_code' => 0],
            ],
        ]);

        $this->post('/albums', $payload)
            ->assertSessionHasErrors(['tracks.0.title', 'tracks.1.title']);

        $this->assertSame(0, Album::count());
    }

    public function test_track_titles_with_different_case_are_not_duplicates(): void
    {
        $payload = $this->payload([
            'tracks' => [
                ['title' => 'Один трек', 'duration_seconds' => 120, 'availability_code' => 0],
                ['title' => 'один трек', 'duration_seconds' => 130, 'availability_code' => 0],
            ],
        ]);

        $this->post('/albums', $payload)
            ->assertRedirect('/albums');

        $this->assertSame(1, Album::count());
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

    public function test_same_artist_and_title_is_duplicate_regardless_of_other_fields(): void
    {
        $this->post('/albums', $this->payload());

        $this->post('/albums', $this->payload([
            'type' => 'LP Альбом',
            'release_year' => 2020,
            'genre' => 'Джаз',
            'description' => 'Другое описание',
            'tracks' => [
                [
                    'title' => 'Другой трек',
                    'duration_seconds' => 180,
                    'availability_code' => 3,
                ],
            ],
        ]))->assertSessionHasErrors('duplicate');

        $this->assertSame(1, Album::withTrashed()->count());
    }

    public function test_duplicate_ignores_extra_spaces(): void
    {
        $this->post('/albums', $this->payload());

        $this->post('/albums', $this->payload([
            'title' => '  Тестовый   сингл  ',
            'artist' => '  Тестовый   исполнитель ',
        ]))->assertSessionHasErrors('duplicate');

        $this->assertSame(1, Album::withTrashed()->count());
    }

    public function test_duplicate_is_case_sensitive(): void
    {
        $this->post('/albums', $this->payload());

        $this->post('/albums', $this->payload([
            'title' => 'тестовый сингл',
        ]))->assertRedirect('/albums');

        $this->post('/albums', $this->payload([
            'artist' => 'ТЕСТОВЫЙ ИСПОЛНИТЕЛЬ',
        ]))->assertRedirect('/albums');

        $this->assertSame(3, Album::withTrashed()->count());
    }

    public function test_duplicate_is_reported_with_all_other_errors(): void
    {
        $this->post('/albums', $this->payload());

        $response = $this->from('/albums/create')->post('/albums', $this->payload([
            'release_year' => 1800,
            'description' => '@Описание',
            'tracks' => [
                [
                    'title' => '',
                    'duration_seconds' => 0,
                    'availability_code' => 0,
                ],
            ],
        ]));

        $response->assertRedirect('/albums/create');
        $response->assertSessionHasErrors([
            'duplicate',
            'release_year',
            'description',
            'tracks.0.title',
            'tracks.0.duration_seconds',
        ]);
    }

    public function test_different_title_or_artist_is_not_duplicate(): void
    {
        $this->post('/albums', $this->payload());
        $this->post('/albums', $this->payload(['title' => 'Другой сингл']))->assertRedirect('/albums');
        $this->post('/albums', $this->payload(['artist' => 'Другой исполнитель']))->assertRedirect('/albums');

        $this->assertSame(3, Album::withTrashed()->count());
    }

    public function test_names_cannot_start_with_special_characters(): void
    {
        $this->post('/albums', $this->payload(['title' => '@Альбом']))
            ->assertSessionHasErrors('title');

        $this->post('/albums', $this->payload([
            'title' => 'Альбом',
            'artist' => '#Исполнитель',
        ]))->assertSessionHasErrors('artist');

        $this->post('/albums', $this->payload([
            'title' => 'Альбом',
            'tracks' => [
                [
                    'title' => '!Трек',
                    'duration_seconds' => 120,
                    'availability_code' => 0,
                ],
            ],
        ]))->assertSessionHasErrors('tracks.0.title');

        $this->assertSame(0, Album::withTrashed()->count());
    }

    public function test_names_cannot_contain_forbidden_symbols(): void
    {
        $this->post('/albums', $this->payload(['title' => 'Альбом @@@']))
            ->assertSessionHasErrors('title');

        $this->post('/albums', $this->payload([
            'title' => 'Альбом',
            'artist' => 'Исполнитель #1',
        ]))->assertSessionHasErrors('artist');

        $this->post('/albums', $this->payload([
            'title' => 'Альбом',
            'tracks' => [
                [
                    'title' => 'Трек №1',
                    'duration_seconds' => 120,
                    'availability_code' => 0,
                ],
            ],
        ]))->assertSessionHasErrors('tracks.0.title');

        $this->assertSame(0, Album::withTrashed()->count());
    }

    public function test_names_reject_removed_punctuation_and_other_scripts(): void
    {
        foreach (['Альбом;тест', 'Альбом/тест', 'Альбом+тест', 'Альбом «тест»', 'Ωмега', 'Альбом 😀'] as $title) {
            $this->post('/albums', $this->payload(['title' => $title]))
                ->assertSessionHasErrors('title');
        }

        $this->assertSame(0, Album::withTrashed()->count());
    }

    public function test_description_and_fact_must_start_with_letter_or_digit(): void
    {
        $this->post('/albums', $this->payload(['description' => '-Описание']))
            ->assertSessionHasErrors('description');

        $this->post('/albums', $this->payload([
            'description' => 'Нормальное описание',
            'interesting_fact_enabled' => '1',
            'interesting_fact' => '@Факт',
        ]))->assertSessionHasErrors('interesting_fact');

        $this->assertSame(0, Album::withTrashed()->count());
    }

    public function test_valid_punctuation_in_names_is_allowed(): void
    {
        $this->post('/albums', $this->payload([
            'title' => 'AC&DC: $100 "Live" — 2 (Deluxe)',
            'artist' => "Дайте танк (!), Bregan D'Ert - Live",
            'description' => 'Описание с ! знаком.',
            'tracks' => [
                [
                    'title' => "Let's Stay Friends 2?",
                    'duration_seconds' => 120,
                    'availability_code' => 0,
                ],
            ],
        ]))->assertRedirect('/albums');

        $this->assertDatabaseHas('albums', ['title' => 'AC&DC: $100 "Live" — 2 (Deluxe)']);
    }

    public function test_duplicate_from_trash_is_rejected_without_restore_button(): void
    {
        $this->post('/albums', $this->payload());
        $album = Album::firstOrFail();
        $this->delete('/albums/' . $album->id);

        $response = $this->from('/albums/create')->post('/albums', $this->payload());

        $response->assertRedirect('/albums/create');
        $response->assertSessionHasErrors('duplicate');

        $this->get('/albums/create')
            ->assertOk()
            ->assertSee('Данный альбом уже существует!')
            ->assertDontSee('Восстановить из корзины');

        $this->assertSoftDeleted('albums', ['id' => $album->id]);
    }

    public function test_check_duplicate_endpoint_matches_title_and_artist(): void
    {
        $this->post('/albums', $this->payload());
        $album = Album::firstOrFail();

        $this->postJson('/albums/check-duplicate', [
            'title' => '  Тестовый   сингл ',
            'artist' => ' Тестовый исполнитель ',
        ])->assertOk()->assertJson(['duplicate' => true]);

        $this->postJson('/albums/check-duplicate', [
            'title' => 'тестовый сингл',
            'artist' => 'Тестовый исполнитель',
        ])->assertOk()->assertJson(['duplicate' => false]);

        $this->postJson('/albums/check-duplicate', [
            'title' => 'Тестовый сингл',
            'artist' => 'Тестовый исполнитель',
            'ignore' => $album->id,
        ])->assertOk()->assertJson(['duplicate' => false]);

        $this->delete('/albums/' . $album->id);

        $this->postJson('/albums/check-duplicate', [
            'title' => 'Тестовый сингл',
            'artist' => 'Тестовый исполнитель',
        ])->assertOk()->assertJson(['duplicate' => true]);
    }

    public function test_update_rejects_duplicate_and_ignores_itself(): void
    {
        $this->post('/albums', $this->payload());
        $first = Album::firstOrFail();

        $this->post('/albums', $this->payload([
            'title' => 'Второй сингл',
            'artist' => 'Второй исполнитель',
        ]));
        $second = Album::where('title', 'Второй сингл')->firstOrFail();

        $this->put('/albums/' . $second->id, $this->payload([
            'title' => $first->title,
            'artist' => $first->artist,
        ]))->assertSessionHasErrors('duplicate');

        $this->put('/albums/' . $second->id, $this->payload([
            'title' => 'Второй сингл',
            'artist' => 'Второй исполнитель',
            'description' => 'Новое описание',
        ]))->assertRedirect('/albums/' . $second->id);

        $this->assertDatabaseHas('albums', [
            'id' => $second->id,
            'description' => 'Новое описание',
        ]);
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

        $this->user->is_admin = true;
        $this->user->save();

        $this->get('/albums/trash')
            ->assertOk()
            ->assertSee('Тестовый сингл');
    }

    public function test_trashed_album_can_be_restored(): void
    {
        $this->post('/albums', $this->payload());
        $album = Album::firstOrFail();
        $this->delete('/albums/' . $album->id);

        $this->user->is_admin = true;
        $this->user->save();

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

        $this->user->is_admin = true;
        $this->user->save();

        $this->delete('/albums/' . $album->id . '/force-delete')
            ->assertRedirect('/albums/trash');

        $this->assertDatabaseMissing('albums', ['id' => $album->id]);
        $this->assertDatabaseMissing('tracks', ['album_id' => $album->id]);
        $this->assertSame(0, Album::withTrashed()->count());
    }
}
