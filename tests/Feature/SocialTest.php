<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Comment;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialTest extends TestCase
{
    use RefreshDatabase;

    // создаём альбом с одним треком
    private function makeAlbum(User $owner, string $title = 'Тестовый альбом'): Album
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

    // добавляем дружбу через маршрут (с автоматической обратной связью)
    private function makeFriends(User $a, User $b): void
    {
        $this->actingAs($a)
            ->from('/users')
            ->post('/users/' . $b->username . '/friend')
            ->assertRedirect('/users');
    }

    public function test_authenticated_user_can_comment_on_own_and_foreign_album(): void
    {
        $owner = User::factory()->create(['username' => 'owner', 'name' => 'Владелец']);
        $guest = User::factory()->create(['username' => 'guest', 'name' => 'Гость']);
        $album = $this->makeAlbum($owner, 'Альбом для комментариев');

        $this->actingAs($guest)->post('/albums/' . $album->id . '/comments', [
            'body' => '  Отличный альбом!  ',
        ])->assertRedirect('/albums/' . $album->id);

        $this->assertDatabaseHas('comments', [
            'album_id' => $album->id,
            'user_id' => $guest->id,
            'body' => 'Отличный альбом!',
        ]);

        $this->get('/albums/' . $album->id)
            ->assertOk()
            ->assertSee('Отличный альбом!')
            ->assertSee('Гость');

        $this->actingAs($owner)->post('/albums/' . $album->id . '/comments', [
            'body' => 'Спасибо за отзыв!',
        ])->assertRedirect('/albums/' . $album->id);

        $this->assertSame(2, Comment::where('album_id', $album->id)->count());
    }

    public function test_album_card_shows_comment_count(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $commenter = User::factory()->create(['username' => 'commenter']);
        $album = $this->makeAlbum($owner, 'Карточка со счётчиком');
        $album->comments()->createMany([
            ['user_id' => $commenter->id, 'body' => 'Первый комментарий'],
            ['user_id' => $owner->id, 'body' => 'Второй комментарий'],
        ]);

        $this->get('/albums')
            ->assertOk()
            ->assertSee('Карточка со счётчиком')
            ->assertSee('Комментариев: 2');
    }

    public function test_comment_validation_rejects_invalid_text(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $commenter = User::factory()->create(['username' => 'commenter']);
        $album = $this->makeAlbum($owner);

        $invalidBodies = [
            '   ',
            'Я',
            '@Начинается с символа',
            str_repeat('а', 501),
        ];

        foreach ($invalidBodies as $body) {
            $this->actingAs($commenter)
                ->post('/albums/' . $album->id . '/comments', ['body' => $body])
                ->assertSessionHasErrors('body');
        }

        $this->assertSame(0, Comment::count());
    }

    public function test_guest_cannot_leave_comment(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $album = $this->makeAlbum($owner);

        $this->post('/albums/' . $album->id . '/comments', [
            'body' => 'Комментарий гостя',
        ])->assertRedirect('/login');

        $this->assertSame(0, Comment::count());
    }

    public function test_comment_owner_can_delete_own_comment_and_admin_can_delete_any(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $author = User::factory()->create(['username' => 'author']);
        $otherAuthor = User::factory()->create(['username' => 'other-author']);
        $admin = User::factory()->create(['username' => 'admin', 'is_admin' => true]);
        $album = $this->makeAlbum($owner);
        $ownComment = $album->comments()->create([
            'user_id' => $author->id,
            'body' => 'Свой комментарий',
        ]);
        $otherComment = $album->comments()->create([
            'user_id' => $otherAuthor->id,
            'body' => 'Чужой комментарий',
        ]);

        $this->actingAs($author)
            ->get('/albums/'.$album->id)
            ->assertOk()
            ->assertSee('Свой комментарий')
            ->assertSee('В корзину')
            ->assertDontSee('comments/'.$otherComment->id);

        $this->actingAs($author)
            ->delete('/comments/'.$ownComment->id)
            ->assertRedirect('/albums/'.$album->id)
            ->assertSessionHas('success', 'Комментарий перемещён в корзину.');

        $this->assertSoftDeleted('comments', ['id' => $ownComment->id]);

        $this->actingAs($author)
            ->delete('/comments/'.$otherComment->id)
            ->assertForbidden();

        $this->assertNotSoftDeleted('comments', ['id' => $otherComment->id]);

        $this->actingAs($admin)
            ->get('/albums/'.$album->id)
            ->assertOk()
            ->assertSee('Чужой комментарий')
            ->assertSee('В корзину');

        $this->actingAs($admin)
            ->delete('/comments/'.$otherComment->id)
            ->assertRedirect('/albums/'.$album->id)
            ->assertSessionHas('success', 'Комментарий перемещён в корзину.');

        $this->assertSoftDeleted('comments', ['id' => $otherComment->id]);
    }

    public function test_admin_comment_trash_tab_can_restore_and_permanently_delete_comments(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $author = User::factory()->create(['username' => 'author']);
        $admin = User::factory()->create(['username' => 'admin', 'is_admin' => true]);
        $album = $this->makeAlbum($owner);
        $comment = $album->comments()->create([
            'user_id' => $author->id,
            'body' => 'Комментарий в корзине',
        ]);

        $this->actingAs($author)->delete('/comments/'.$comment->id);
        $this->assertSoftDeleted('comments', ['id' => $comment->id]);

        $this->actingAs($admin)
            ->get('/albums/trash?tab=comments')
            ->assertOk()
            ->assertSee('Альбомы')
            ->assertSee('Комментарии')
            ->assertSee('Комментарий в корзине')
            ->assertSee('Восстановить всё')
            ->assertSee('Удалить всё');

        $this->actingAs($admin)
            ->patch('/comments/'.$comment->id.'/restore')
            ->assertRedirect('/albums/trash?tab=comments')
            ->assertSessionHas('success', 'Комментарий восстановлен.');

        $this->assertNotSoftDeleted('comments', ['id' => $comment->id]);

        $this->actingAs($author)->delete('/comments/'.$comment->id);
        $this->actingAs($admin)
            ->delete('/comments/'.$comment->id.'/force-delete')
            ->assertRedirect('/albums/trash?tab=comments')
            ->assertSessionHas('success', 'Комментарий удалён навсегда.');

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_admin_can_bulk_restore_and_permanently_delete_comments(): void
    {
        $owner = User::factory()->create(['username' => 'owner']);
        $author = User::factory()->create(['username' => 'author']);
        $admin = User::factory()->create(['username' => 'admin', 'is_admin' => true]);
        $album = $this->makeAlbum($owner);
        $comments = $album->comments()->createMany([
            ['user_id' => $author->id, 'body' => 'Первый удалённый комментарий'],
            ['user_id' => $author->id, 'body' => 'Второй удалённый комментарий'],
        ]);

        foreach ($comments as $comment) {
            $this->actingAs($author)->delete('/comments/'.$comment->id);
        }

        $this->actingAs($admin)
            ->patch('/comments/trash/restore-all')
            ->assertRedirect('/albums/trash?tab=comments')
            ->assertSessionHas('success', 'Восстановлено комментариев: 2.');

        foreach ($comments as $comment) {
            $this->assertNotSoftDeleted('comments', ['id' => $comment->id]);
            $this->actingAs($author)->delete('/comments/'.$comment->id);
        }

        $this->actingAs($admin)
            ->delete('/comments/trash/force-delete-all')
            ->assertRedirect('/albums/trash?tab=comments')
            ->assertSessionHas('success', 'Удалено комментариев навсегда: 2.');

        foreach ($comments as $comment) {
            $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
        }
    }

    public function test_friendship_creates_reverse_link_and_removal_deletes_both_directions(): void
    {
        $alice = User::factory()->create(['username' => 'alice']);
        $boris = User::factory()->create(['username' => 'boris']);

        $this->actingAs($alice)
            ->from('/users')
            ->post('/users/boris/friend')
            ->assertRedirect('/users');

        $this->assertDatabaseHas('friendships', [
            'user_id' => $alice->id,
            'friend_id' => $boris->id,
        ]);
        $this->assertDatabaseHas('friendships', [
            'user_id' => $boris->id,
            'friend_id' => $alice->id,
        ]);
        $this->assertTrue($alice->fresh()->isFriendsWith($boris->fresh()));
        $this->assertTrue($boris->fresh()->isFriendsWith($alice->fresh()));

        // повторное добавление не создаёт дубликатов
        $this->actingAs($alice)->post('/users/boris/friend');
        $this->assertSame(2, Friendship::count());

        $this->actingAs($alice)
            ->from('/users')
            ->delete('/users/boris/friend')
            ->assertRedirect('/users');

        $this->assertSame(0, Friendship::count());
        $this->assertFalse($alice->fresh()->isFriendsWith($boris->fresh()));
        $this->assertFalse($boris->fresh()->isFriendsWith($alice->fresh()));
    }

    public function test_user_cannot_friend_self(): void
    {
        $alice = User::factory()->create(['username' => 'alice']);

        $this->actingAs($alice)
            ->from('/users')
            ->post('/users/alice/friend')
            ->assertSessionHasErrors('friend');

        $this->assertSame(0, Friendship::count());
    }

    public function test_friend_comments_are_highlighted_and_creator_link_is_green_for_friend(): void
    {
        $viewer = User::factory()->create(['username' => 'viewer', 'name' => 'Наблюдатель']);
        $friend = User::factory()->create(['username' => 'friend', 'name' => 'Друг']);
        $stranger = User::factory()->create(['username' => 'stranger', 'name' => 'Незнакомец']);

        $this->makeFriends($viewer, $friend);

        $friendAlbum = $this->makeAlbum($friend, 'Альбом друга');
        $strangerAlbum = $this->makeAlbum($stranger, 'Альбом незнакомца');

        $this->actingAs($friend)->post('/albums/' . $strangerAlbum->id . '/comments', [
            'body' => 'Комментарий друга',
        ]);
        $this->actingAs($stranger)->post('/albums/' . $strangerAlbum->id . '/comments', [
            'body' => 'Комментарий незнакомца',
        ]);

        // в карточке друга ссылка на создателя зелёная
        $indexHtml = $this->actingAs($viewer)->get('/albums')->assertOk()->getContent();

        $friendPattern = '/href="[^"]*\/users\/friend"[^>]*class="[^"]*friend-link/s';
        $strangerPattern = '/href="[^"]*\/users\/stranger"[^>]*class="[^"]*friend-link/s';

        $this->assertMatchesRegularExpression($friendPattern, $indexHtml);
        $this->assertDoesNotMatchRegularExpression($strangerPattern, $indexHtml);
        $this->assertStringContainsString('Альбом друга', $indexHtml);

        // комментарий друга выделен цветом, комментарий незнакомца — нет
        $showHtml = $this->actingAs($viewer)
            ->get('/albums/' . $strangerAlbum->id)
            ->assertOk()
            ->assertSee('Комментарий друга')
            ->assertSee('Комментарий незнакомца')
            ->getContent();

        $this->assertStringContainsString('friend-comment', $showHtml);
        $this->assertSame(1, substr_count($showHtml, 'friend-comment'));

        // для незнакомца комментарий друга не подсвечивается
        $strangerHtml = $this->actingAs($stranger)
            ->get('/albums/' . $strangerAlbum->id)
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('friend-comment', $strangerHtml);
        $this->assertStringNotContainsString('friend-link', $strangerHtml);
    }

    public function test_friends_feed_shows_only_friends_activity_in_reverse_chronological_order(): void
    {
        $viewer = User::factory()->create(['username' => 'viewer']);
        $friend = User::factory()->create(['username' => 'friend', 'name' => 'Друг']);
        $stranger = User::factory()->create(['username' => 'stranger', 'name' => 'Незнакомец']);

        $this->makeFriends($viewer, $friend);

        $base = now();

        $this->travelTo($base->copy()->subHour());
        $oldFriendAlbum = $this->makeAlbum($friend, 'Старый альбом друга');

        $strangerAlbum = $this->makeAlbum($stranger, 'Альбом незнакомца');

        $this->travelTo($base->copy()->subMinutes(5));
        $this->actingAs($friend)->post('/albums/' . $strangerAlbum->id . '/comments', [
            'body' => 'Свежий комментарий друга',
        ]);

        $this->travelTo($base->copy()->subMinute());
        $this->actingAs($stranger)->post('/albums/' . $strangerAlbum->id . '/comments', [
            'body' => 'Комментарий незнакомца',
        ]);

        $this->travelTo($base);

        $this->actingAs($viewer)->get('/feed')
            ->assertOk()
            ->assertSee('Старый альбом друга')
            ->assertSee('Свежий комментарий друга')
            ->assertDontSee('Комментарий незнакомца')
            ->assertSeeInOrder(['Свежий комментарий друга', 'Старый альбом друга']);

        $this->assertNotNull($oldFriendAlbum);
    }

    public function test_feed_is_empty_without_friends_activity(): void
    {
        $viewer = User::factory()->create(['username' => 'viewer']);
        $stranger = User::factory()->create(['username' => 'stranger']);
        $this->makeAlbum($stranger, 'Чужой альбом');

        $this->actingAs($viewer)->get('/feed')
            ->assertOk()
            ->assertSee('В ленте пока пусто')
            ->assertDontSee('Чужой альбом');
    }
}
