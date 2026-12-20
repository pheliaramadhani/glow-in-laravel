<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Points formula from PHP Native leaderboardController.php:
 * 10 points per non-anonymous post, 5 per comment, 2 per like on own post.
 */
class LeaderboardService
{
    public static function ranked(int $limit = 50): Collection
    {
        $users = User::where('username', 'not like', 'dummy_%')->get()->map(function ($user) {
            $user->points = Post::where('user_id', $user->id)->where('is_anonymous', false)->count() * 10
                + Comment::where('user_id', $user->id)->count() * 5
                + Like::join('posts', 'likes.post_id', '=', 'posts.id')->where('posts.user_id', $user->id)->count() * 2;

            return $user;
        })->filter(fn ($user) => $user->points > 0)
          ->sortBy([['points', 'desc'], ['created_at', 'asc']])
          ->take($limit)->values();

        $users->each(function ($user) {
            if (empty($user->profile_pic)) {
                $displayName = $user->name ?: $user->username;
                $user->profile_pic = 'https://ui-avatars.com/api/?name=' . urlencode($displayName) . '&background=ff6b00&color=ffffff';
            }
        });

        return $users;
    }

    public static function top(int $limit = 5): Collection
    {
        return self::ranked($limit);
    }
}
