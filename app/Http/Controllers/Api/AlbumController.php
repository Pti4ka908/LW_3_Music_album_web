<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AlbumResource;
use App\Models\Album;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AlbumController extends Controller
{
    // список альбомов с пагинацией
    public function index(Request $request)
    {
        $this->authorizeScope($request, 'albums:read');

        $albums = Album::with(['user', 'tracks'])
            ->withCount(['tracks', 'comments'])
            ->orderByDesc('created_at')
            ->paginate(15);

        return AlbumResource::collection($albums);
    }

    // один альбом
    public function show(Request $request, Album $album): AlbumResource
    {
        $this->authorizeScope($request, 'albums:read');

        return new AlbumResource(
            $album->load(['user', 'tracks'])->loadCount(['tracks', 'comments'])
        );
    }

    // создание альбома от имени владельца токена
    public function store(Request $request): AlbumResource
    {
        $this->authorizeScope($request, 'albums:write');

        $validated = $this->validateAlbum($request, creating: true);
        $validated['user_id'] = $request->user()->id;

        $album = Album::create($validated);

        return new AlbumResource($album->load('user')->loadCount(['tracks', 'comments']));
    }

    // обновление альбома с проверкой владельца или администратора
    public function update(Request $request, Album $album): AlbumResource
    {
        $this->authorizeScope($request, 'albums:write');
        Gate::authorize('update-album', $album);

        $album->update($this->validateAlbum($request, creating: false));

        return new AlbumResource(
            $album->fresh()->load('user')->loadCount(['tracks', 'comments'])
        );
    }

    // в API принимаются только поля альбома, владелец назначается сервером
    private function validateAlbum(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';
        $namePattern = '~^[\p{Cyrillic}\p{Latin}0-9][\p{Cyrillic}\p{Latin}0-9 .,\-–—"\'!:?&()$]*$~u';

        return $request->validate([
            'type' => [$required, 'string', Rule::in(Album::TYPES)],
            'title' => [$required, 'string', 'min:2', 'max:150', 'regex:'.$namePattern],
            'artist' => [$required, 'string', 'min:2', 'max:200', 'regex:'.$namePattern],
            'release_year' => [$required, 'integer', 'min:1860', 'max:'.now()->year],
            'genre' => ['sometimes', 'nullable', 'string', Rule::in(Album::GENRES)],
            'description' => ['sometimes', 'nullable', 'string', 'min:2', 'max:500'],
            'interesting_fact' => ['sometimes', 'nullable', 'string', 'min:2', 'max:1000'],
        ]);
    }

    // проверяем OAuth2 scope перед операцией
    private function authorizeScope(Request $request, string $scope): void
    {
        abort_unless($request->user()?->tokenCan($scope), 403, 'У токена недостаточно прав.');
    }
}
