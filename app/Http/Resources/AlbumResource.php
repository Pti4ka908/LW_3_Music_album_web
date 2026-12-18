<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlbumResource extends JsonResource
{
    // поля альбома для REST API
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'artist' => $this->artist,
            'release_year' => $this->release_year,
            'genre' => $this->genre,
            'description' => $this->description,
            'interesting_fact' => $this->interesting_fact,
            'image_url' => $this->image_path ? asset('storage/'.$this->image_path) : null,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'username' => $this->user->username,
                'name' => $this->user->name,
            ]),
            'is_friend' => $this->ownerIsFriend($request, $this->user_id),
            'tracks_count' => $this->whenCounted('tracks'),
            'comments_count' => $this->whenCounted('comments'),
            'tracks' => TrackResource::collection($this->whenLoaded('tracks')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    // проверяем, является ли автор альбома другом пользователя API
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
