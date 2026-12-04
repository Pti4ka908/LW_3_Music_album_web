<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Track;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class AlbumController extends Controller
{
    // список альбомов
    public function index()
    {
        $albums = Album::with('tracks')
            ->orderByDesc('release_year')
            ->orderBy('title')
            ->get();

        return view('albums.index', compact('albums'));
    }

    // форма добавления
    public function create()
    {
        return view('albums.create', $this->formData(new Album()));
    }

    // сохранение нового альбома
    public function store(Request $request)
    {
        $validated = $this->validateAlbum($request);

        $attributes = $this->albumAttributes($validated, $request);
        $tracks = $this->normalizeTracks($validated['tracks']);
        $imageHash = $this->uploadedImageHash($request);

        // проверяем полный дубликат
        $duplicate = $this->findDuplicate($attributes, $tracks, $imageHash);

        if ($duplicate !== null) {
            return back()
                ->withInput()
                ->withErrors(['duplicate' => 'Данный альбом уже существует!'])
                ->with('duplicateAlbum', $this->duplicateAlbumData($duplicate));
        }

        $storedImagePath = null;

        try {
            if ($request->hasFile('image')) {
                $storedImagePath = $this->storeResizedImage($request->file('image'));
            }

            $attributes['image_path'] = $storedImagePath;
            $attributes['image_hash'] = $imageHash;

            DB::transaction(function () use ($attributes, $tracks) {
                $album = Album::create($attributes);
                $this->saveTracks($album, $tracks);
            });
        } catch (Throwable $exception) {
            // если что-то сломалось, удаляем уже сохранённую картинку
            if ($storedImagePath !== null) {
                Storage::disk('public')->delete($storedImagePath);
            }

            throw $exception;
        }

        return redirect()
            ->route('albums.index')
            ->with('success', 'Альбом успешно добавлен.');
    }

    // подробная страница альбома
    public function show(string $id)
    {
        $album = Album::with('tracks')->findOrFail($id);

        return view('albums.show', compact('album'));
    }

    // форма редактирования
    public function edit(string $id)
    {
        $album = Album::with('tracks')->findOrFail($id);

        return view('albums.edit', $this->formData($album));
    }

    // обновление альбома
    public function update(Request $request, string $id)
    {
        $album = Album::findOrFail($id);

        $validated = $this->validateAlbum($request);

        $attributes = $this->albumAttributes($validated, $request);
        $tracks = $this->normalizeTracks($validated['tracks']);

        // если новую обложку не загружали, берём старый хеш
        $imageHash = $request->hasFile('image')
            ? $this->uploadedImageHash($request)
            : $album->image_hash;

        // проверяем дубликат, кроме самого себя
        $duplicate = $this->findDuplicate($attributes, $tracks, $imageHash, $album->id);

        if ($duplicate !== null) {
            return back()
                ->withInput()
                ->withErrors(['duplicate' => 'Данный альбом уже существует!'])
                ->with('duplicateAlbum', $this->duplicateAlbumData($duplicate));
        }

        $oldImagePath = $album->image_path;
        $newImagePath = null;

        try {
            if ($request->hasFile('image')) {
                $newImagePath = $this->storeResizedImage($request->file('image'));

                $attributes['image_path'] = $newImagePath;
                $attributes['image_hash'] = $imageHash;
            }

            DB::transaction(function () use ($album, $attributes, $tracks) {
                $album->fill($attributes);
                $album->save();

                // старые треки заменяем новыми
                $album->tracks()->delete();
                $this->saveTracks($album, $tracks);
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        // старую обложку удаляем только после успешного сохранения
        if (
            $newImagePath !== null
            && $oldImagePath !== null
            && $oldImagePath !== $newImagePath
        ) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('albums.show', $album)
            ->with('success', 'Изменения успешно сохранены.');
    }

    // мягкое удаление альбома
    public function destroy(string $id)
    {
        $album = Album::findOrFail($id);
        $album->delete();

        return redirect()
            ->route('albums.index')
            ->with('success', 'Альбом перемещён в корзину.');
    }

    // список удалённых альбомов
    public function trash()
    {
        $albums = Album::onlyTrashed()
            ->with('tracks')
            ->orderByDesc('deleted_at')
            ->get();

        return view('albums.trash', compact('albums'));
    }

    // восстановление альбома из корзины
    public function restore(Request $request, string $id)
    {
        $album = Album::onlyTrashed()->findOrFail($id);
        $album->restore();

        // из формы дубликата возвращаем пользователя сразу к восстановленному альбому
        if ($request->input('redirect') === 'album') {
            return redirect()
                ->route('albums.show', $album)
                ->with('success', 'Альбом восстановлен.');
        }

        return redirect()
            ->route('albums.trash')
            ->with('success', 'Альбом восстановлен.');
    }

    // окончательное удаление альбома
    public function forceDelete(string $id)
    {
        $album = Album::onlyTrashed()->findOrFail($id);

        // удаляем обложку, чтобы не оставлять мусор в storage
        if ($album->image_path) {
            Storage::disk('public')->delete($album->image_path);
        }

        // треки удалятся каскадом на уровне базы
        $album->forceDelete();

        return redirect()
            ->route('albums.trash')
            ->with('success', 'Альбом удалён навсегда.');
    }

    // данные для формы
    private function formData(Album $album): array
    {
        return [
            'album' => $album,
            'types' => Album::TYPES,
            'typeDescriptions' => Album::TYPE_DESCRIPTIONS,
            'genres' => Album::GENRES,
            'availabilityReasons' => Track::AVAILABILITY_REASONS,
            'minYear' => 1860,
            'maxYear' => (int) now()->year,
        ];
    }

    // серверная валидация
    private function validateAlbum(Request $request): array
    {
        $this->prepareInput($request);

        $maxYear = (int) now()->year;
        $factEnabled = $request->boolean('interesting_fact_enabled');

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(Album::TYPES)],
            'title' => ['required', 'string', 'min:2', 'max:150'],
            'artist' => ['required', 'string', 'min:2', 'max:200'],
            'release_year' => ['required', 'integer', 'min:1860', 'max:' . $maxYear],
            'genre' => ['nullable', 'string', Rule::in(Album::GENRES)],
            'description' => ['nullable', 'string', 'min:2', 'max:500'],
            'interesting_fact' => [
                $factEnabled ? 'required' : 'nullable',
                'string',
                'min:2',
                'max:1000',
            ],
            'image' => [
                'nullable',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'max:5120',
            ],
            'tracks' => ['required', 'array', 'min:1', 'max:50'],
            'tracks.*.title' => ['required', 'string', 'min:1', 'max:200'],
            'tracks.*.duration_seconds' => ['required', 'integer', 'min:1', 'max:7200'],
            'tracks.*.explicit' => ['sometimes', 'boolean'],
            'tracks.*.availability_code' => [
                'required',
                'integer',
                Rule::in(array_keys(Track::AVAILABILITY_REASONS)),
            ],
        ], [
            'type.required' => 'Выберите тип релиза.',
            'type.in' => 'Выбран недопустимый тип релиза.',
            'title.required' => 'Укажите название альбома.',
            'title.min' => 'Название должно содержать минимум 2 символа.',
            'title.max' => 'Название не должно быть длиннее 150 символов.',
            'artist.required' => 'Укажите исполнителя.',
            'artist.min' => 'Имя исполнителя должно содержать минимум 2 символа.',
            'artist.max' => 'Имя исполнителя не должно быть длиннее 200 символов.',
            'release_year.required' => 'Укажите год выпуска.',
            'release_year.integer' => 'Год выпуска должен быть числом.',
            'release_year.min' => 'Год выпуска не может быть раньше 1860.',
            'release_year.max' => 'Год выпуска не может быть в будущем.',
            'genre.in' => 'Выбран недопустимый жанр.',
            'description.min' => 'Описание должно содержать минимум 2 символа.',
            'description.max' => 'Описание не должно быть длиннее 500 символов.',
            'interesting_fact.required' => 'Заполните интересный факт или выключите его.',
            'interesting_fact.min' => 'Интересный факт должен содержать минимум 2 символа.',
            'interesting_fact.max' => 'Интересный факт не должен быть длиннее 1000 символов.',
            'image.image' => 'Файл должен быть изображением.',
            'image.mimes' => 'Поддерживаются только JPEG, PNG и WebP.',
            'image.max' => 'Размер изображения не должен превышать 5 МБ.',
            'tracks.required' => 'Добавьте хотя бы один трек.',
            'tracks.min' => 'Добавьте хотя бы один трек.',
            'tracks.max' => 'В альбоме не может быть больше 50 треков.',
            'tracks.*.title.required' => 'Укажите название трека.',
            'tracks.*.title.max' => 'Название трека не должно быть длиннее 200 символов.',
            'tracks.*.duration_seconds.required' => 'Укажите длительность трека.',
            'tracks.*.duration_seconds.integer' => 'Длительность должна быть числом.',
            'tracks.*.duration_seconds.min' => 'Длительность должна быть больше нуля.',
            'tracks.*.duration_seconds.max' => 'Длительность не должна превышать 2 часа.',
            'tracks.*.availability_code.in' => 'Выбрана недопустимая причина блокировки.',
        ], [
            'type' => 'тип релиза',
            'title' => 'название альбома',
            'artist' => 'исполнитель',
            'release_year' => 'год выпуска',
            'genre' => 'жанр',
            'description' => 'описание',
            'interesting_fact' => 'интересный факт',
            'image' => 'обложка',
            'tracks' => 'треки',
            'tracks.*.title' => 'название трека',
            'tracks.*.duration_seconds' => 'длительность трека',
            'tracks.*.availability_code' => 'доступность трека',
        ]);

        return $validated;
    }

    // убираем пробелы до валидации
    private function prepareInput(Request $request): void
    {
        // пустые необязательные поля превращаем в null, иначе nullable не сработает
        $request->merge([
            'title' => $this->trimOrNull($request->input('title')),
            'artist' => $this->trimOrNull($request->input('artist')),
            'genre' => $this->trimOrNull($request->input('genre')),
            'description' => $this->trimOrNull($request->input('description')),
            'interesting_fact' => $this->trimOrNull($request->input('interesting_fact')),
        ]);

        $tracks = $request->input('tracks');

        if (!is_array($tracks)) {
            return;
        }

        foreach ($tracks as $index => $track) {
            $tracks[$index]['title'] = $this->trimOrNull($track['title'] ?? null);
        }

        $request->merge(['tracks' => $tracks]);
    }

    // обрезаем строку и возвращаем null для пустого значения
    private function trimOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    // оставляем только поля альбома
    private function albumAttributes(array $validated, Request $request): array
    {
        $attributes = Arr::only($validated, [
            'type',
            'title',
            'artist',
            'release_year',
            'genre',
            'description',
        ]);

        // факт сохраняем только если переключатель включён
        $attributes['interesting_fact'] = $request->boolean('interesting_fact_enabled')
            ? ($validated['interesting_fact'] ?? null)
            : null;

        return $attributes;
    }

    // приводим треки к одному виду
    private function normalizeTracks(array $tracks): array
    {
        $result = [];

        foreach (array_values($tracks) as $index => $track) {
            $result[] = [
                'track_number' => $index + 1,
                'title' => trim((string) $track['title']),
                'duration_seconds' => (int) $track['duration_seconds'],
                'explicit' => (bool) ($track['explicit'] ?? false),
                'availability_code' => (int) $track['availability_code'],
            ];
        }

        return $result;
    }

    // создаём треки альбома
    private function saveTracks(Album $album, array $tracks): void
    {
        foreach ($tracks as $track) {
            $album->tracks()->create($track);
        }
    }

    // хеш загруженной картинки
    private function uploadedImageHash(Request $request): ?string
    {
        if (!$request->hasFile('image')) {
            return null;
        }

        $hash = hash_file('sha256', $request->file('image')->getRealPath());

        if ($hash === false) {
            throw new RuntimeException('Не удалось вычислить хеш изображения');
        }

        return $hash;
    }

    // ищем полный дубликат
    private function findDuplicate(
        array $attributes,
        array $tracks,
        ?string $imageHash,
        ?int $ignoreId = null
    ): ?Album {
        $existingAlbums = Album::withTrashed()->with('tracks')->get();

        // эти поля заполняет пользователь
        $fields = [
            'type',
            'title',
            'artist',
            'release_year',
            'genre',
            'description',
            'interesting_fact',
        ];

        foreach ($existingAlbums as $existing) {
            if ($ignoreId !== null && $existing->id === $ignoreId) {
                continue;
            }

            $sameAlbum = true;

            foreach ($fields as $field) {
                if (
                    $this->comparisonValue($existing->getAttribute($field))
                    !== $this->comparisonValue($attributes[$field] ?? null)
                ) {
                    $sameAlbum = false;
                    break;
                }
            }

            if (!$sameAlbum) {
                continue;
            }

            // обложка тоже часть введённых данных
            if (
                $this->comparisonValue($existing->image_hash)
                !== $this->comparisonValue($imageHash)
            ) {
                continue;
            }

            $existingTracks = $existing->tracks
                ->map(function (Track $track) {
                    return [
                        'track_number' => (int) $track->track_number,
                        'title' => (string) $track->title,
                        'duration_seconds' => (int) $track->duration_seconds,
                        'explicit' => (bool) $track->explicit,
                        'availability_code' => (int) $track->availability_code,
                    ];
                })
                ->values()
                ->all();

            // даже разница в одну секунду уже не дубликат
            if ($existingTracks === $tracks) {
                return $existing;
            }
        }

        return null;
    }

    // краткие данные дубликата для сообщения об ошибке
    private function duplicateAlbumData(Album $album): array
    {
        return [
            'id' => $album->id,
            'title' => $album->title,
            'artist' => $album->artist,
            'trashed' => $album->trashed(),
        ];
    }

    // приводим значения к строке для сравнения
    private function comparisonValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return (string) $value;
    }

    // уменьшаем и сохраняем обложку
    private function storeResizedImage(UploadedFile $image): string
    {
        $contents = file_get_contents($image->getRealPath());

        if ($contents === false) {
            throw new RuntimeException('Не удалось прочитать изображение');
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            throw new RuntimeException('Не удалось обработать изображение');
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        // больше 1200 пикселей по длинной стороне не сохраняем
        $scale = min(1, 1200 / max($sourceWidth, $sourceHeight));
        $newWidth = max(1, (int) round($sourceWidth * $scale));
        $newHeight = max(1, (int) round($sourceHeight * $scale));

        $destination = imagecreatetruecolor($newWidth, $newHeight);

        if ($destination === false) {
            imagedestroy($source);
            throw new RuntimeException('Не удалось создать изображение');
        }

        try {
            $white = imagecolorallocate($destination, 255, 255, 255);
            imagefill($destination, 0, 0, $white);

            imagecopyresampled(
                $destination,
                $source,
                0,
                0,
                0,
                0,
                $newWidth,
                $newHeight,
                $sourceWidth,
                $sourceHeight
            );

            ob_start();
            $encoded = imagejpeg($destination, null, 90);
            $resizedContents = ob_get_clean();

            if (!$encoded || !is_string($resizedContents)) {
                throw new RuntimeException('Не удалось закодировать изображение');
            }

            $path = 'albums/' . Str::uuid() . '.jpg';

            if (!Storage::disk('public')->put($path, $resizedContents)) {
                throw new RuntimeException('Не удалось сохранить изображение');
            }

            return $path;
        } finally {
            imagedestroy($source);
            imagedestroy($destination);
        }
    }
}
