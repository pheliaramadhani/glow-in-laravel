<?php

namespace App\Http\Controllers;

use App\Models\Like;
use App\Models\Notification;
use App\Models\Post;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    public function toggle(Request $request, Post $post)
    {
        $user = $request->user();
        $existing = Like::where('user_id', $user->id)->where('post_id', $post->id)->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            Like::create(['user_id' => $user->id, 'post_id' => $post->id]);
            if ($post->user_id !== $user->id) {
                Notification::create([
                    'user_id' => $post->user_id, 'actor_id' => $user->id,
                    'type' => 'like', 'reference_id' => $post->id,
                ]);
            }
            $liked = true;
        }

        $count = Like::where('post_id', $post->id)->count();
        return response()->json(['success' => true, 'liked' => $liked, 'count' => $count]);
    }
}
