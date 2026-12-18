<?php

namespace App\Http\Controllers;

use App\Models\Album;
use Illuminate\Http\Request;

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
}
