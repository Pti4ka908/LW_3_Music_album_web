<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Comment;
use App\Models\Track;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class AlbumController extends Controller
{
    // допустимые символы в названиях и имени исполнителя
    private const NAME_PATTERN = '~^[\p{Cyrillic}\p{Latin}0-9][\p{Cyrillic}\p{Latin}0-9 .,\-–—"\'!:?&()$]*$~u';

    // описание и факт должны начинаться с буквы или цифры
    private const TEXT_START_PATTERN = '~^[\p{Cyrillic}\p{Latin}0-9]~u';

    // текст ошибки для допустимых символов
    private const NAME_RULE_MESSAGE = 'должно начинаться с буквы (кириллица или латиница) или цифры и может содержать только буквы, цифры, пробел и символы . , - — – " \' ! : ? & ( ) $';

    // общий список альбомов всех пользователей
    public function index()
    {
        $albums = Album::with(['tracks', 'user'])
            ->withCount('comments')
            ->orderByDesc('release_year')
            ->orderBy('title')
            ->get();

        $friendIds = $this->friendIds();

        return view('albums.index', compact('albums', 'friendIds'));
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
        $attributes['user_id'] = $request->user()->id;
        $tracks = $this->normalizeTracks($validated['tracks']);

        $storedImagePath = null;

        try {
            if ($request->hasFile('image')) {
                $storedImagePath = $this->storeResizedImage($request->file('image'));
            }

            $attributes['image_path'] = $storedImagePath;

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
        $album = Album::with(['tracks', 'user', 'comments.user'])->findOrFail($id);

        $friendIds = $this->friendIds();

        return view('albums.show', compact('album', 'friendIds'));
    }

    // форма редактирования
    public function edit(string $id)
    {
        $album = Album::with('tracks')->findOrFail($id);

        Gate::authorize('update-album', $album);

        return view('albums.edit', $this->formData($album));
    }

    // обновление альбома
    public function update(Request $request, string $id)
    {
        $album = Album::findOrFail($id);

        Gate::authorize('update-album', $album);

        $validated = $this->validateAlbum($request, $album->id);

        $attributes = $this->albumAttributes($validated, $request);
        $tracks = $this->normalizeTracks($validated['tracks']);

        $oldImagePath = $album->image_path;
        $newImagePath = null;

        try {
            if ($request->hasFile('image')) {
                $newImagePath = $this->storeResizedImage($request->file('image'));

                $attributes['image_path'] = $newImagePath;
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

        Gate::authorize('delete-album', $album);

        $album->delete();

        return redirect()
            ->route('albums.index')
            ->with('success', 'Альбом перемещён в корзину.');
    }

    // список удалённых альбомов
    public function trash()
    {
        Gate::authorize('manage-trash');

        $albums = Album::onlyTrashed()
            ->with(['tracks', 'user'])
            ->orderByDesc('deleted_at')
            ->get();

        $trashedComments = Comment::onlyTrashed()
            ->with([
                'user',
                'album' => fn ($query) => $query->withTrashed(),
            ])
            ->orderByDesc('deleted_at')
            ->get();
        $activeTab = request()->query('tab') === 'comments' ? 'comments' : 'albums';

        return view('albums.trash', compact('albums', 'trashedComments', 'activeTab'));
    }

    // восстановление альбома из корзины
    public function restore(string $id)
    {
        Gate::authorize('manage-trash');

        $album = Album::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore-album', $album);

        $album->restore();

        return redirect()
            ->route('albums.trash')
            ->with('success', 'Альбом восстановлен.');
    }

    // восстановление всех альбомов из корзины
    public function restoreAll()
    {
        Gate::authorize('manage-trash');

        $albums = Album::onlyTrashed()->get();
        $count = 0;

        foreach ($albums as $album) {
            Gate::authorize('restore-album', $album);
            $album->restore();
            $count++;
        }

        return redirect()
            ->route('albums.trash')
            ->with('success', $count > 0 ? "Восстановлено альбомов: {$count}." : 'Корзина уже пуста.');
    }

    // проверка дубликата при вводе в форме
    public function checkDuplicate(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string'],
            'artist' => ['required', 'string'],
            'ignore' => ['nullable', 'integer'],
        ]);

        $duplicate = $this->findDuplicate(
            ['title' => $data['title'], 'artist' => $data['artist']],
            isset($data['ignore']) ? (int) $data['ignore'] : null
        );

        return response()->json(['duplicate' => $duplicate !== null]);
    }

    // окончательное удаление альбома
    public function forceDelete(string $id)
    {
        Gate::authorize('manage-trash');

        $album = Album::onlyTrashed()->findOrFail($id);

        Gate::authorize('force-delete-album', $album);

        // удаляем обложку, чтобы не оставлять мусор в storage
        if ($album->image_path) {
            Storage::disk('public')->delete($album->image_path);
        }

        // треки и комментарии удалятся каскадом на уровне базы
        $album->forceDelete();

        return redirect()
            ->route('albums.trash')
            ->with('success', 'Альбом удалён навсегда.');
    }

    // окончательное удаление всех альбомов из корзины
    public function forceDeleteAll()
    {
        Gate::authorize('manage-trash');

        $albums = Album::onlyTrashed()->get();
        $count = 0;

        foreach ($albums as $album) {
            Gate::authorize('force-delete-album', $album);

            if ($album->image_path) {
                Storage::disk('public')->delete($album->image_path);
            }

            $album->forceDelete();
            $count++;
        }

        return redirect()
            ->route('albums.trash')
            ->with('success', $count > 0 ? "Удалено альбомов навсегда: {$count}." : 'Корзина уже пуста.');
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
    private function validateAlbum(Request $request, ?int $ignoreId = null): array
    {
        $this->prepareInput($request);

        $maxYear = (int) now()->year;
        $factEnabled = $request->boolean('interesting_fact_enabled');

        $validator = Validator::make($request->all(), [
            'type' => ['required', 'string', Rule::in(Album::TYPES)],
            'title' => ['required', 'string', 'min:2', 'max:150', 'regex:' . self::NAME_PATTERN],
            'artist' => ['required', 'string', 'min:2', 'max:200', 'regex:' . self::NAME_PATTERN],
            'release_year' => ['required', 'integer', 'min:1860', 'max:' . $maxYear],
            'genre' => ['nullable', 'string', Rule::in(Album::GENRES)],
            'description' => [
                'nullable',
                'string',
                'min:2',
                'max:500',
                'regex:' . self::TEXT_START_PATTERN,
            ],
            'interesting_fact' => [
                $factEnabled ? 'required' : 'nullable',
                'string',
                'min:2',
                'max:1000',
                'regex:' . self::TEXT_START_PATTERN,
            ],
            'image' => [
                'nullable',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'max:5120',
            ],
            'tracks' => ['required', 'array', 'min:1', 'max:50'],
            // различие регистра в названии трека учитывается
            'tracks.*.title' => ['required', 'string', 'min:2', 'max:200', 'regex:' . self::NAME_PATTERN, 'distinct'],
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
            'title.regex' => 'Название ' . self::NAME_RULE_MESSAGE . '.',
            'title.min' => 'Название должно содержать минимум 2 символа.',
            'title.max' => 'Название не должно быть длиннее 150 символов.',
            'artist.required' => 'Укажите исполнителя.',
            'artist.regex' => 'Имя исполнителя ' . self::NAME_RULE_MESSAGE . '.',
            'artist.min' => 'Имя исполнителя должно содержать минимум 2 символа.',
            'artist.max' => 'Имя исполнителя не должно быть длиннее 200 символов.',
            'release_year.required' => 'Укажите год выпуска.',
            'release_year.integer' => 'Год выпуска должен быть числом.',
            'release_year.min' => 'Год выпуска не может быть раньше 1860.',
            'release_year.max' => 'Год выпуска не может быть в будущем.',
            'genre.in' => 'Выбран недопустимый жанр.',
            'description.regex' => 'Описание должно начинаться с буквы (кириллица или латиница) или цифры.',
            'description.min' => 'Описание должно содержать минимум 2 символа.',
            'description.max' => 'Описание не должно быть длиннее 500 символов.',
            'interesting_fact.required' => 'Заполните интересный факт или выключите его.',
            'interesting_fact.regex' => 'Интересный факт должен начинаться с буквы (кириллица или латиница) или цифры.',
            'interesting_fact.min' => 'Интересный факт должен содержать минимум 2 символа.',
            'interesting_fact.max' => 'Интересный факт не должен быть длиннее 1000 символов.',
            'image.image' => 'Файл должен быть изображением.',
            'image.mimes' => 'Поддерживаются только JPEG, PNG и WebP.',
            'image.max' => 'Размер изображения не должен превышать 5 МБ.',
            'tracks.required' => 'Добавьте хотя бы один трек.',
            'tracks.min' => 'Добавьте хотя бы один трек.',
            'tracks.max' => 'В альбоме не может быть больше 50 треков.',
            'tracks.*.title.required' => 'Укажите название трека.',
            'tracks.*.title.min' => 'Название трека должно содержать минимум 2 символа.',
            'tracks.*.title.regex' => 'Название трека ' . self::NAME_RULE_MESSAGE . '.',
            'tracks.*.title.max' => 'Название трека не должно быть длиннее 200 символов.',
            'tracks.*.title.distinct' => 'Название трека с таким написанием уже есть в этом альбоме.',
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

        // проверяем дубликат вместе с остальными ошибками формы
        $validator->after(function ($validator) use ($request, $ignoreId) {
            $title = $request->input('title');
            $artist = $request->input('artist');

            if (!is_string($title) || !is_string($artist) || $title === '' || $artist === '') {
                return;
            }

            $duplicate = $this->findDuplicate(
                ['title' => $title, 'artist' => $artist],
                $ignoreId
            );

            if ($duplicate !== null) {
                $validator->errors()->add('duplicate', 'Данный альбом уже существует!');
            }
        });

        return $validator->validate();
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
            $trackTitle = $this->trimOrNull($track['title'] ?? null);
            $tracks[$index]['title'] = $trackTitle === null
                ? null
                : (preg_replace('/\s+/u', ' ', $trackTitle) ?? $trackTitle);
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

    // ищем альбом с тем же исполнителем и названием
    private function findDuplicate(array $attributes, ?int $ignoreId = null): ?Album
    {
        $title = $this->normalizeDuplicateText($attributes['title'] ?? null);
        $artist = $this->normalizeDuplicateText($attributes['artist'] ?? null);

        return Album::withTrashed()
            ->get()
            ->first(function (Album $album) use ($title, $artist, $ignoreId) {
                if ($ignoreId !== null && $album->id === $ignoreId) {
                    return false;
                }

                return $this->normalizeDuplicateText($album->title) === $title
                    && $this->normalizeDuplicateText($album->artist) === $artist;
            });
    }

    // приводим исполнителя и название к виду для сравнения
    private function normalizeDuplicateText(?string $value): string
    {
        $value = preg_replace('/\s+/u', ' ', trim((string) $value));

        // регистр не учитываем (НЕ НАДО)
        // return mb_strtolower($value, 'UTF-8');

        return $value;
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
