<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    // комментарий должен начинаться с буквы или цифры
    private const TEXT_START_PATTERN = '~^[\p{Cyrillic}\p{Latin}0-9]~u';

    // добавление комментария к альбому
    public function store(Request $request, Album $album)
    {
        $request->merge([
            'body' => trim((string) $request->input('body')),
        ]);

        $validated = $request->validate([
            'body' => [
                'required',
                'string',
                'min:2',
                'max:500',
                'regex:' . self::TEXT_START_PATTERN,
            ],
        ], [
            'body.required' => 'Напишите текст комментария.',
            'body.min' => 'Комментарий должен содержать минимум 2 символа.',
            'body.max' => 'Комментарий не должен быть длиннее 500 символов.',
            'body.regex' => 'Комментарий должен начинаться с буквы (кириллица или латиница) или цифры.',
        ], [
            'body' => 'комментарий',
        ]);

        $album->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return redirect()
            ->route('albums.show', $album)
            ->with('success', 'Комментарий добавлен.');
    }

    // удаление любого комментария доступно только администратору
    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete-comment', $comment);

        $album = $comment->album;
        $comment->delete();

        return redirect()
            ->route('albums.show', $album)
            ->with('success', 'Комментарий перемещён в корзину.');
    }

    // восстановление комментария из административной корзины
    public function restore(string $id): RedirectResponse
    {
        Gate::authorize('manage-trash');

        Comment::onlyTrashed()->findOrFail($id)->restore();

        return $this->redirectToTrash('Комментарий восстановлен.');
    }

    // окончательное удаление комментария
    public function forceDelete(string $id): RedirectResponse
    {
        Gate::authorize('manage-trash');

        Comment::onlyTrashed()->findOrFail($id)->forceDelete();

        return $this->redirectToTrash('Комментарий удалён навсегда.');
    }

    // восстановление всех удалённых комментариев
    public function restoreAll(): RedirectResponse
    {
        Gate::authorize('manage-trash');

        $comments = Comment::onlyTrashed()->get();
        $count = $comments->count();

        foreach ($comments as $comment) {
            $comment->restore();
        }

        return $this->redirectToTrash(
            $count > 0 ? "Восстановлено комментариев: {$count}." : 'Корзина комментариев уже пуста.'
        );
    }

    // окончательное удаление всех комментариев из корзины
    public function forceDeleteAll(): RedirectResponse
    {
        Gate::authorize('manage-trash');

        $comments = Comment::onlyTrashed()->get();
        $count = $comments->count();

        foreach ($comments as $comment) {
            $comment->forceDelete();
        }

        return $this->redirectToTrash(
            $count > 0 ? "Удалено комментариев навсегда: {$count}." : 'Корзина комментариев уже пуста.'
        );
    }

    private function redirectToTrash(string $message): RedirectResponse
    {
        return redirect()
            ->route('albums.trash', ['tab' => 'comments'])
            ->with('success', $message);
    }
}
