<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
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

    // создаём альбом напрямую для проверки прав
    private function makeAlbum(User $owner, string $title = 'Альбом'): Album
    {
        $album = Album::create([
            'user_id' => $owner->id,
            'type' => 'Сингл',
            'title' => $title,
            'artist' => 'Исполнитель',
            'release_year' => 2024,
        ]);

        $album->tracks()->create([
            'track_number' => 1,
            'title' => 'Трек',
            'duration_seconds' => 100,
            'availability_code' => 0,
        ]);

        return $album;
    }

    public function test_guest_can_open_login_and_register_and_password_reset_is_replaced_with_rickroll(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Забыли пароль?')
            ->assertSee('Вспоминай')
            ->assertSee('video/rickroll.mp4', false)
            ->assertSee('<video', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('Регистрация');

        $this->get('/forgot-password')->assertNotFound();
        $this->post('/forgot-password')->assertNotFound();
    }

    public function test_user_can_register_and_password_is_stored_hashed(): void
    {
        $response = $this->post('/register', [
            'name' => '  нОВЫЙ   пользователь  ',
            'username' => 'newuser',
            'email' => 'NewUser@Example.com',
            'password' => 'secret12345',
            'password_confirmation' => 'secret12345',
        ]);

        $response->assertRedirect('/albums');
        $this->assertAuthenticated();

        $user = User::where('username', 'newuser')->firstOrFail();

        $this->assertSame('newuser@example.com', $user->email);
        $this->assertSame('Новый Пользователь', $user->name);
        $this->assertNotSame('secret12345', $user->password);
        $this->assertTrue(Hash::check('secret12345', $user->password));
        $this->assertDatabaseMissing('users', ['password' => 'secret12345']);
    }

    public function test_registration_validates_unique_fields_and_password_confirmation(): void
    {
        User::factory()->create([
            'username' => 'taken',
            'email' => 'taken@example.com',
        ]);

        $this->post('/register', [
            'name' => 'Ещё Один',
            'username' => 'taken',
            'email' => 'taken@example.com',
            'password' => 'secret12345',
            'password_confirmation' => 'other12345',
        ])->assertSessionHasErrors(['username', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_registration_rejects_invalid_name_username_email_and_password_length(): void
    {
        $this->post('/register', [
            'name' => '-Невалидное Имя',
            'username' => '.bad_name',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['name', 'username', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
        ]);

        $this->post('/login', [
            'email' => 'login@example.com',
            'password' => 'password',
        ])->assertRedirect('/albums');

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/albums');
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_email_is_case_insensitive(): void
    {
        $user = User::factory()->create([
            'email' => 'mixed@example.com',
        ]);

        $this->post('/login', [
            'email' => '  Mixed@Example.COM  ',
            'password' => 'password',
        ])->assertRedirect('/albums');

        $this->assertAuthenticatedAs($user);
    }

    public function test_profile_password_change_stores_new_password_as_hash(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile/password', [
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect('/profile');

        $user->refresh();

        $this->assertTrue(Hash::check('newpassword123', $user->password));
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertNotSame('newpassword123', $user->password);
    }

    public function test_profile_can_be_updated_with_username_and_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Новое Имя',
            'username' => 'new_login',
            'email' => 'new@example.com',
        ])->assertRedirect('/profile');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Новое Имя',
            'username' => 'new_login',
            'email' => 'new@example.com',
        ]);
    }

    public function test_guest_cannot_modify_albums_or_use_social_features(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $album = $this->makeAlbum($owner);

        $this->get('/albums')->assertOk()->assertSee($album->title)->assertDontSee('Загрузить');
        $this->get('/users')->assertRedirect('/login');
        $this->get('/users/owner')->assertRedirect('/login');
        $this->get('/albums/' . $album->id)->assertOk();

        $this->get('/albums/create')->assertRedirect('/login');
        $this->post('/albums', $this->payload())->assertRedirect('/login');
        $this->get('/albums/' . $album->id . '/edit')->assertRedirect('/login');
        $this->put('/albums/' . $album->id, $this->payload())->assertRedirect('/login');
        $this->delete('/albums/' . $album->id)->assertRedirect('/login');
        $this->post('/albums/' . $album->id . '/comments', ['body' => 'Комментарий'])->assertRedirect('/login');
        $this->post('/users/owner/friend')->assertRedirect('/login');
        $this->get('/feed')->assertRedirect('/login');
        $this->get('/albums/trash')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_store_saves_current_user_id_and_common_page_shows_all_users_albums(): void
    {
        $alice = User::factory()->create(['username' => 'alice', 'name' => 'Алиса']);
        $boris = User::factory()->create(['username' => 'boris', 'name' => 'Борис']);

        $this->actingAs($alice)->post('/albums', $this->payload([
            'title' => 'Альбом Алисы',
        ]))->assertRedirect('/albums');

        $this->assertDatabaseHas('albums', [
            'title' => 'Альбом Алисы',
            'user_id' => $alice->id,
        ]);

        $this->makeAlbum($boris, 'Альбом Бориса');

        $this->get('/albums')
            ->assertOk()
            ->assertSee('Альбом Алисы')
            ->assertSee('Альбом Бориса')
            ->assertSee('Добавил(а):')
            ->assertSee(route('users.show', 'alice'), false)
            ->assertSee(route('users.show', 'boris'), false);
    }

    public function test_users_page_and_profiles_use_username_links(): void
    {
        $alice = User::factory()->create(['username' => 'alice', 'name' => 'Алиса']);
        $boris = User::factory()->create(['username' => 'boris', 'name' => 'Борис']);

        $this->makeAlbum($alice, 'Альбом Алисы');
        $this->makeAlbum($boris, 'Альбом Бориса');

        $this->actingAs($alice)->get('/users')
            ->assertOk()
            ->assertSee(route('users.show', 'alice'), false)
            ->assertSee(route('users.show', 'boris'), false)
            ->assertDontSee('/users/' . $alice->id . '"', false);

        $this->actingAs($alice)->get('/users/alice')
            ->assertOk()
            ->assertSee('Альбом Алисы')
            ->assertDontSee('Альбом Бориса');

        $this->actingAs($alice)->get('/users/' . $alice->id)->assertNotFound();
    }

    public function test_only_owner_or_admin_can_edit_and_soft_delete_album(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $other = User::factory()->create(['username' => 'other']);
        $admin = User::factory()->create(['username' => 'adminer', 'is_admin' => true]);
        $album = $this->makeAlbum($owner, 'Альбом владельца');

        // владелец может редактировать и мягко удалять
        $this->actingAs($owner)->get('/albums/' . $album->id . '/edit')->assertOk();
        $this->actingAs($owner)->put('/albums/' . $album->id, $this->payload([
            'title' => 'Альбом владельца',
        ]))->assertRedirect('/albums/' . $album->id);
        $this->actingAs($owner)->delete('/albums/' . $album->id)->assertRedirect('/albums');
        $this->assertSoftDeleted('albums', ['id' => $album->id]);

        // вернуть из корзины владелец не может
        $this->actingAs($owner)->patch('/albums/' . $album->id . '/restore')->assertForbidden();
        $this->actingAs($owner)->get('/albums/trash')->assertForbidden();

        // администратор восстанавливает и редактирует чужой альбом
        $this->actingAs($admin)->patch('/albums/' . $album->id . '/restore')->assertRedirect('/albums/trash');
        $this->assertNotSoftDeleted('albums', ['id' => $album->id]);

        $this->actingAs($admin)->get('/albums/' . $album->id . '/edit')->assertOk();
        $this->actingAs($admin)->put('/albums/' . $album->id, $this->payload([
            'title' => 'Альбом владельца',
            'artist' => 'Новый исполнитель',
            'description' => 'Изменено администратором',
            'tracks' => [
                [
                    'title' => 'Первый трек',
                    'duration_seconds' => 120,
                    'availability_code' => 0,
                ],
            ],
        ]))->assertRedirect('/albums/' . $album->id);
        $this->assertDatabaseHas('albums', [
            'id' => $album->id,
            'description' => 'Изменено администратором',
            'user_id' => $owner->id,
        ]);

        // администратор может мягко удалить любой альбом
        $this->actingAs($admin)->delete('/albums/' . $album->id)->assertRedirect('/albums');
        $this->assertSoftDeleted('albums', ['id' => $album->id]);

        // посторонний пользователь не может редактировать и удалять чужой альбом
        $otherAlbum = $this->makeAlbum($owner, 'Второй альбом владельца');
        $this->actingAs($other)->get('/albums/' . $otherAlbum->id . '/edit')->assertForbidden();
        $this->actingAs($other)->put('/albums/' . $otherAlbum->id, $this->payload([
            'title' => 'Второй альбом владельца',
        ]))->assertForbidden();
        $this->actingAs($other)->delete('/albums/' . $otherAlbum->id)->assertForbidden();
        $this->assertNotSoftDeleted('albums', ['id' => $otherAlbum->id]);
    }

    public function test_interface_hides_actions_for_foreign_albums(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $other = User::factory()->create(['username' => 'other']);
        $admin = User::factory()->create(['username' => 'adminer', 'is_admin' => true]);
        $album = $this->makeAlbum($owner, 'Альбом для кнопок');

        $this->actingAs($other)->get('/albums')
            ->assertOk()
            ->assertDontSee(route('albums.edit', $album), false)
            ->assertDontSee('Изменить')
            ->assertDontSee('value="DELETE"', false);

        $this->actingAs($owner)->get('/albums')
            ->assertOk()
            ->assertSee(route('albums.edit', $album), false)
            ->assertSee('Изменить')
            ->assertSee('value="DELETE"', false);

        $this->actingAs($admin)->get('/albums')
            ->assertOk()
            ->assertSee(route('albums.edit', $album), false)
            ->assertSee('Изменить')
            ->assertSee('value="DELETE"', false);

        // гость не видит кнопок добавления и корзины
        auth()->logout();
        $this->get('/albums')
            ->assertOk()
            ->assertDontSee(route('albums.create'), false)
            ->assertDontSee(route('albums.trash'), false)
            ->assertSee(route('login'), false);
    }

    public function test_admin_sees_deleted_albums_in_user_profile_but_other_users_do_not(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $other = User::factory()->create(['username' => 'other']);
        $admin = User::factory()->create(['username' => 'adminer', 'is_admin' => true]);
        $album = $this->makeAlbum($owner, 'Удалённый альбом владельца');

        $this->actingAs($owner)->delete('/albums/' . $album->id);

        $this->actingAs($admin)->get('/users/owner')
            ->assertOk()
            ->assertSee('Удалённый альбом владельца')
            ->assertSee('В корзине')
            ->assertSee('Восстановить');

        $this->actingAs($other)->get('/users/owner')
            ->assertOk()
            ->assertDontSee('Удалённый альбом владельца');

        auth()->logout();
        $this->get('/users/owner')->assertRedirect('/login');
    }

    public function test_admin_trash_bulk_restore_and_bulk_force_delete(): void
    {
        $alice = User::factory()->create(['username' => 'alice']);
        $boris = User::factory()->create(['username' => 'boris']);
        $admin = User::factory()->create(['username' => 'adminer', 'is_admin' => true]);

        $albumA = $this->makeAlbum($alice, 'Альбом Алисы');
        $albumB = $this->makeAlbum($boris, 'Альбом Бориса');

        $this->actingAs($alice)->delete('/albums/' . $albumA->id);
        $this->actingAs($boris)->delete('/albums/' . $albumB->id);

        $this->actingAs($admin)->get('/albums/trash')
            ->assertOk()
            ->assertSee('Альбом Алисы')
            ->assertSee('Альбом Бориса')
            ->assertSee('Восстановить всё')
            ->assertSee('Удалить всё');

        $this->actingAs($admin)->patch('/albums/trash/restore-all')
            ->assertRedirect('/albums/trash');

        $this->assertNotSoftDeleted('albums', ['id' => $albumA->id]);
        $this->assertNotSoftDeleted('albums', ['id' => $albumB->id]);

        $this->actingAs($alice)->delete('/albums/' . $albumA->id);
        $this->actingAs($boris)->delete('/albums/' . $albumB->id);

        $this->actingAs($alice)->delete('/albums/trash/force-delete-all')->assertForbidden();

        $this->actingAs($admin)->delete('/albums/trash/force-delete-all')
            ->assertRedirect('/albums/trash');

        $this->assertDatabaseMissing('albums', ['id' => $albumA->id]);
        $this->assertDatabaseMissing('albums', ['id' => $albumB->id]);
        $this->assertDatabaseMissing('tracks', ['album_id' => $albumA->id]);
        $this->assertSame(0, Album::withTrashed()->count());
    }

    public function test_model_events_block_foreign_update_and_delete(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $other = User::factory()->create(['username' => 'other']);
        $album = $this->makeAlbum($owner, 'Защищённый альбом');

        $this->actingAs($other);

        try {
            $album->update(['title' => 'Чужое изменение']);
            $this->fail('Ожидалось исключение прав доступа при обновлении.');
        } catch (AuthorizationException $exception) {
            $this->assertStringContainsString('редактирования', $exception->getMessage());
        }

        $this->assertDatabaseHas('albums', ['id' => $album->id, 'title' => 'Защищённый альбом']);

        $this->expectException(AuthorizationException::class);
        $album->delete();
    }

    public function test_model_events_block_changes_without_authenticated_user(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $album = $this->makeAlbum($owner, 'Альбом без пользователя');

        auth()->logout();

        try {
            $album->update(['title' => 'Изменение без входа']);
            $this->fail('Ожидалось исключение прав доступа при обновлении гостем.');
        } catch (AuthorizationException $exception) {
            $this->assertStringContainsString('редактирования', $exception->getMessage());
        }

        $this->expectException(AuthorizationException::class);
        $album->delete();
    }

    public function test_model_events_block_owner_restore_and_non_admin_force_delete(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $album = $this->makeAlbum($owner, 'Удалённый альбом');

        $this->actingAs($owner)->delete('/albums/' . $album->id);
        $trashed = Album::withTrashed()->findOrFail($album->id);

        $this->actingAs($owner);

        try {
            $trashed->restore();
            $this->fail('Ожидалось исключение прав доступа при восстановлении.');
        } catch (AuthorizationException $exception) {
            $this->assertStringContainsString('восстановления', $exception->getMessage());
        }

        $this->assertSoftDeleted('albums', ['id' => $album->id]);

        $this->expectException(AuthorizationException::class);
        $trashed->forceDelete();
    }

    public function test_database_seeder_creates_hashed_users_admin_and_assigns_albums(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);

        $admin = User::where('username', 'admin')->firstOrFail();

        $this->assertTrue($admin->is_admin);
        $this->assertNotSame('password', $admin->password);
        $this->assertTrue(Hash::check('password', $admin->password));
        $this->assertSame(7, User::count());
        $this->assertSame(12, Album::count());
        $this->assertSame(8, \App\Models\Friendship::count());
        $this->assertSame(9, \App\Models\Comment::count());
        $this->assertSame(0, Album::whereNull('user_id')->count());
    }
}
