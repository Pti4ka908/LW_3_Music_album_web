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
            ->with('success', 'Комментарий удалён.');
    }
}
