<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TrackResource;
use App\Models\Album;
use App\Models\Track;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TrackController extends Controller
{
    // список треков с данными альбома
    public function index(Request $request)
    {
        $this->authorizeScope($request, 'tracks:read');

        return TrackResource::collection(
            Track::with(['album.user'])
                ->orderBy('album_id')
                ->orderBy('track_number')
                ->paginate(30)
        );
    }

    // один трек с данными альбома
    public function show(Request $request, Track $track): TrackResource
    {
        $this->authorizeScope($request, 'tracks:read');

        return new TrackResource($track->load('album.user'));
    }

    // список треков выбранного альбома
    public function albumIndex(Request $request, Album $album)
    {
        $this->authorizeScope($request, 'tracks:read');

        return TrackResource::collection(
            $album->tracks()->with('album.user')->paginate(30)
        );
    }

    // добавление трека к альбому, доступное владельцу или администратору
    public function store(Request $request, Album $album): TrackResource
    {
        $this->authorizeScope($request, 'tracks:write');
        Gate::authorize('update-album', $album);

        $validated = $this->validateTrack($request, $album);
        $trackNumber = (int) ($album->tracks()->max('track_number') ?? 0) + 1;

        if ($trackNumber > 65535) {
            throw ValidationException::withMessages([
                'title' => 'В альбоме достигнут предел количества треков.',
            ]);
        }

        $track = $album->tracks()->create([
            ...$validated,
            'track_number' => $trackNumber,
            'explicit' => $request->boolean('explicit'),
        ]);

        return new TrackResource($track->load('album.user'));
    }

    // изменение трека без возможности перенести его в чужой альбом
    public function update(Request $request, Album $album, Track $track): TrackResource
    {
        $this->authorizeScope($request, 'tracks:write');

        abort_unless((int) $track->album_id === (int) $album->id, 404);
        Gate::authorize('update-album', $album);

        $track->update($this->validateTrack($request, $album, $track));

        return new TrackResource($track->fresh()->load('album.user'));
    }

    // проверяем поля трека и уникальность названия внутри альбома с учётом регистра
    private function validateTrack(Request $request, Album $album, ?Track $ignore = null): array
    {
        $request->merge([
            'title' => preg_replace('/\s+/u', ' ', trim((string) $request->input('title'))),
        ]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:200', 'regex:~^[\p{Cyrillic}\p{Latin}0-9][\p{Cyrillic}\p{Latin}0-9 .,\-–—"\'!:?&()$]*$~u'],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:7200'],
            'availability_code' => ['required', 'integer', Rule::in(array_keys(Track::AVAILABILITY_REASONS))],
            'explicit' => ['sometimes', 'boolean'],
        ]);

        $duplicateExists = $album->tracks()
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
            ->get(['title'])
            ->contains(fn (Track $existing): bool => $existing->title === $validated['title']);

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'title' => 'Название трека с таким написанием уже есть в этом альбоме.',
            ]);
        }

        return $validated;
    }

    // проверяем scope OAuth2 для каждого API-действия
    private function authorizeScope(Request $request, string $scope): void
    {
        abort_unless($request->user()?->tokenCan($scope), 403, 'У токена недостаточно прав.');
    }
}
