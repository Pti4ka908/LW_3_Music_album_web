# Примеры запросов к REST API

Все адреса ниже рассчитаны на локальный сервер `http://127.0.0.1:8000`. Если сервер запущен по другому адресу, замените `$BaseUrl`.

## 1. Авторизация и подготовка PowerShell

API использует OAuth2-токен Laravel Passport. Отдельного API-запроса для входа по email и паролю здесь нет.

1. Войдите в приложение в браузере.
2. Откройте страницу профиля (`/profile`) и создайте API-токен. Скопируйте секрет сразу: повторно приложение его не покажет.
3. Вставьте токен в `$Token` в PowerShell. Токен передаётся **в каждом запросе** заголовком `Authorization: Bearer ...`.

Созданный в профиле токен получает все шесть scope: `albums:read`, `albums:write`, `tracks:read`, `tracks:write`, `comments:read`, `comments:write`. Токен не следует публиковать или добавлять в файлы проекта.

Следующий блок подготовит команды PowerShell. Тело запроса кодируется именно как UTF-8 bytes — это надёжно передаёт русские строки через Windows PowerShell, независимо от системной кодировки консоли.

Чтобы сами русские литералы не испортились ещё при вводе в старую консоль Windows PowerShell 5.1, предпочтительно сохраните команды в `.ps1` с кодировкой **UTF-8 с BOM** и запустите файл. Для PowerShell 7 используйте UTF-8. Если вводите команды прямо в консоль, переключите её на UTF-8 до вставки:

```powershell
chcp 65001
[Console]::InputEncoding = [System.Text.UTF8Encoding]::new($false)
[Console]::OutputEncoding = [System.Text.UTF8Encoding]::new($false)
```

```powershell
$BaseUrl = 'http://127.0.0.1:8000'
$Token = 'ВСТАВЬТЕ_СЮДА_СЕКРЕТ_ТОКЕНА'
$Headers = @{
    Authorization = "Bearer $Token"
    Accept = 'application/json'
}

function Invoke-ApiGet {
    param([Parameter(Mandatory)][string]$Path)
    Invoke-RestMethod -Method Get -Uri "$BaseUrl$Path" -Headers $Headers
}

function Invoke-ApiJson {
    param(
        [Parameter(Mandatory)][ValidateSet('Post', 'Put')][string]$Method,
        [Parameter(Mandatory)][string]$Path,
        [Parameter(Mandatory)][object]$Data
    )
    $Json = ConvertTo-Json -InputObject $Data -Depth 10
    $Utf8Body = [System.Text.Encoding]::UTF8.GetBytes($Json)
    Invoke-RestMethod -Method $Method -Uri "$BaseUrl$Path" `
        -Headers $Headers -ContentType 'application/json; charset=utf-8' -Body $Utf8Body
}
```

Для запроса без тела используйте `Invoke-ApiGet`. Для `POST` и `PUT` передавайте PowerShell-хеш-таблицу в `Invoke-ApiJson`; не собирайте JSON конкатенацией строк. Ответ обычно содержит ресурс в `data`, а списки — ещё и `links`/`meta`.

## 2. Альбомы

### Получить список альбомов

```powershell
Invoke-ApiGet '/api/albums'
```

Пагинация: `Invoke-ApiGet '/api/albums?page=2'` (по 15 альбомов на страницу).

### Получить альбом по ID

```powershell
$AlbumId = 1
Invoke-ApiGet "/api/albums/$AlbumId"
```

### Создать альбом

Поле `user_id` не передаётся: владельцем станет пользователь, которому принадлежит токен.

```powershell
$Album = @{
    type = 'Сингл'
    title = 'Новый альбом'
    artist = 'Новый исполнитель'
    release_year = 2025
    genre = 'Рок'
    description = 'Описание нового альбома'
    interesting_fact = 'Интересный факт об альбоме'
}
Invoke-ApiJson -Method Post -Path '/api/albums' -Data $Album
```

### Частично обновить альбом

Передавайте только изменяемые поля. Изменять альбом может его владелец или администратор; токену нужен scope `albums:write`.

```powershell
$AlbumId = 1
$Changes = @{
    title = 'Обновлённое название'
    description = 'Обновлённое описание'
}
Invoke-ApiJson -Method Put -Path "/api/albums/$AlbumId" -Data $Changes
```

## 3. Треки

### Получить список треков

```powershell
Invoke-ApiGet '/api/tracks'
```

Пагинация: `Invoke-ApiGet '/api/tracks?page=2'` (по 30 треков на страницу).

### Получить трек по ID

```powershell
$TrackId = 1
Invoke-ApiGet "/api/tracks/$TrackId"
```

### Получить треки альбома

```powershell
$AlbumId = 1
Invoke-ApiGet "/api/albums/$AlbumId/tracks"
```

### Добавить трек в альбом

`availability_code`: `0` — доступен; `1`–`9` — одна из причин недоступности. `track_number` назначается сервером автоматически.

```powershell
$AlbumId = 1
$Track = @{
    title = 'Новый трек'
    duration_seconds = 215
    availability_code = 0
    explicit = $false
}
Invoke-ApiJson -Method Post -Path "/api/albums/$AlbumId/tracks" -Data $Track
```

### Изменить трек

Трек должен принадлежать альбому из URL. Изменять его может владелец альбома или администратор.

```powershell
$AlbumId = 1
$TrackId = 1
$Changes = @{
    title = 'Обновлённое название трека'
    duration_seconds = 230
    availability_code = 0
    explicit = $true
}
Invoke-ApiJson -Method Put -Path "/api/albums/$AlbumId/tracks/$TrackId" -Data $Changes
```

## 4. Комментарии

### Получить список комментариев

```powershell
Invoke-ApiGet '/api/comments'
```

Пагинация: `Invoke-ApiGet '/api/comments?page=2'` (по 30 комментариев на страницу).

### Получить комментарий по ID

```powershell
$CommentId = 1
Invoke-ApiGet "/api/comments/$CommentId"
```

### Получить комментарии альбома

```powershell
$AlbumId = 1
Invoke-ApiGet "/api/albums/$AlbumId/comments"
```

### Добавить комментарий к альбому

Автором станет пользователь токена; не передавайте `user_id`.

```powershell
$AlbumId = 1
$Comment = @{ body = 'Комментарий на русском языке' }
Invoke-ApiJson -Method Post -Path "/api/albums/$AlbumId/comments" -Data $Comment
```

### Изменить комментарий

Изменить комментарий может его автор или администратор.

```powershell
$CommentId = 1
$Changes = @{ body = 'Обновлённый комментарий на русском языке' }
Invoke-ApiJson -Method Put -Path "/api/comments/$CommentId" -Data $Changes
```

## 5. cURL и типичные ошибки кодировки

В cURL передавайте JSON из файла в UTF-8, чтобы не зависеть от кодировки командной строки. Например, сохраните тело создания комментария в `comment.json` именно в UTF-8:

```json
{
  "body": "Комментарий на русском языке"
}
```

Выполните запрос (вставьте токен вместо `TOKEN`):

```bash
curl --fail-with-body -X POST "http://127.0.0.1:8000/api/albums/1/comments" \
  -H "Authorization: Bearer TOKEN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json; charset=utf-8" \
  --data-binary "@comment.json"
```

Для GET используйте те же `Authorization` и `Accept`; `Content-Type` и тело не нужны. Для PUT укажите URL нужного ресурса и JSON-файл с изменяемыми полями. `--data-binary` сохраняет байты файла без преобразования кодировки.

Проверяйте типичные ответы:

- `401 Unauthorized` — токен отсутствует, неверен, отозван или просрочен.
- `403 Forbidden` — у токена не хватает scope либо нет права изменять этот объект.
- `404 Not Found` — неверный ID (либо трек не принадлежит альбому, указанному в URL).
- `422 Unprocessable Content` — неверные поля/значения; подробности обычно находятся в JSON-объекте `errors`.

Текстовые поля альбома и трека имеют ограничения на допустимые символы (см. раздел «Правила валидации» README). Русский текст в примерах выше передаётся корректно при использовании UTF-8; ошибка валидации символов — это не ошибка кодировки.
