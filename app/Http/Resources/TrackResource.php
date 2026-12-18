<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrackResource extends JsonResource
{
    // поля трека с данными основного объекта - альбома
    public function toArray(Request $request): array
    {
        $album = $this->album;

        return [
            'id' => $this->id,
            'track_number' => $this->track_number,
            'title' => $this->title,
            'duration_seconds' => $this->duration_seconds,
            'explicit' => $this->explicit,
            'availability_code' => $this->availability_code,
            'is_friend' => $this->ownerIsFriend($request, $album?->user_id),
            'album' => $this->whenLoaded('album', fn () => $album ? [
                'id' => $album->id,
                'type' => $album->type,
                'title' => $album->title,
                'artist' => $album->artist,
                'release_year' => $album->release_year,
                'genre' => $album->genre,
                'user' => $album->relationLoaded('user') ? [
                    'id' => $album->user?->id,
                    'username' => $album->user?->username,
                    'name' => $album->user?->name,
                ] : null,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    // признак дружбы определяется по владельцу связанного альбома
    private function ownerIsFriend(Request $request, ?int $ownerId): bool
    {
        $viewer = $request->user();

        if (! $viewer || ! $ownerId || (int) $viewer->id === (int) $ownerId) {
            return false;
        }

        $viewer->loadMissing('friends:id');

        return $viewer->friends->contains(
            fn (User $friend): bool => (int) $friend->id === (int) $ownerId
        );
    }
}
