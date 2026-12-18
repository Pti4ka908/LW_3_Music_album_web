<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Models\Album;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    private const TEXT_START_PATTERN = '~^[\p{Cyrillic}\p{Latin}0-9]~u';

    // список комментариев
    public function index(Request $request)
    {
        $this->authorizeScope($request, 'comments:read');

        return CommentResource::collection(
            Comment::with(['user', 'album'])
                ->orderByDesc('created_at')
                ->paginate(30)
        );
    }

    // один комментарий
    public function show(Request $request, Comment $comment): CommentResource
    {
        $this->authorizeScope($request, 'comments:read');

        return new CommentResource($comment->load(['user', 'album']));
    }

    // комментарии конкретного альбома
    public function albumIndex(Request $request, Album $album)
    {
        $this->authorizeScope($request, 'comments:read');

        return CommentResource::collection(
            $album->comments()->with(['user', 'album'])->paginate(30)
        );
    }

    // добавить комментарий от имени пользователя, которому выдан токен
    public function store(Request $request, Album $album)
    {
        $this->authorizeScope($request, 'comments:write');
        $validated = $this->validateComment($request);

        $comment = $album->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return (new CommentResource($comment->load(['user', 'album'])))
            ->response()
            ->setStatusCode(201);
    }

    // изменить комментарий может его автор или администратор
    public function update(Request $request, Comment $comment): CommentResource
    {
        $this->authorizeScope($request, 'comments:write');
        Gate::authorize('update-comment', $comment);

        $validated = $this->validateComment($request);
        $comment->update(['body' => $validated['body']]);

        return new CommentResource($comment->fresh()->load(['user', 'album']));
    }

    // правила совпадают с проверками комментариев в Web-интерфейсе
    private function validateComment(Request $request): array
    {
        $request->merge([
            'body' => trim((string) $request->input('body')),
        ]);

        return $request->validate([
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
        ]);
    }

    private function authorizeScope(Request $request, string $scope): void
    {
        abort_unless($request->user()?->tokenCan($scope), 403, 'У токена недостаточно прав.');
    }
}
