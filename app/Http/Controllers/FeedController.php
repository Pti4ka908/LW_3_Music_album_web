<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Comment;
use Illuminate\Http\Request;

class FeedController extends Controller
{
    // лента активности друзей: новые альбомы и комментарии
    public function index(Request $request)
    {
        $user = $request->user();
        $friendIds = $this->friendIds();

        $albumEvents = Album::with('user')
            ->whereIn('user_id', $friendIds)
            ->get()
            ->map(fn (Album $album) => [
                'type' => 'album',
                'id' => $album->id,
                'at' => $album->created_at,
                'user' => $album->user,
                'album' => $album,
                'comment' => null,
            ]);

        $commentEvents = Comment::with(['user', 'album'])
            ->whereIn('user_id', $friendIds)
            ->whereHas('album')
            ->get()
            ->map(fn (Comment $comment) => [
                'type' => 'comment',
                'id' => $comment->id,
                'at' => $comment->created_at,
                'user' => $comment->user,
                'album' => $comment->album,
                'comment' => $comment,
            ]);

        $activities = $albumEvents
            ->concat($commentEvents)
            ->sort(function (array $a, array $b) {
                $byTime = ($b['at']?->getTimestamp() ?? 0) <=> ($a['at']?->getTimestamp() ?? 0);

                return $byTime !== 0 ? $byTime : ($b['id'] <=> $a['id']);
            })
            ->values();

        return view('feed.index', compact('activities', 'friendIds'));
    }
}
