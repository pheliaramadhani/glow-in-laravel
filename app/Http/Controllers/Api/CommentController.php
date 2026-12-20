<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Notification;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /**
     * Display a listing of comments, optionally filtered by post_id.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Comment::with('user:id,name,username,profile_pic,is_anonymous')->latest();

        if ($request->filled('post_id')) {
            $query->where('post_id', $request->post_id);
        }

        $comments = $query->paginate(20);

        // Samarkan komentar dari akun anonim (sesuai PHP Native).
        $currentId = $request->user()?->id;
        $comments->getCollection()->transform(function ($comment) use ($currentId) {
            if ($comment->user && $comment->user->is_anonymous && $comment->user_id !== $currentId) {
                $comment->user->name = 'Anonim';
                $comment->user->username = 'anonim';
                $comment->user->profile_pic = 'https://ui-avatars.com/api/?name=Anonim&background=4b5563&color=ffffff';
            }

            return $comment;
        });

        return response()->json($comments);
    }

    /**
     * Store a newly created comment in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'post_id' => ['required', 'exists:posts,id'],
            'comment_text' => ['required', 'string', 'max:1000'],
        ]);

        // Sesuai PHP Native: user_id diambil dari user yang login, bukan dari input.
        $userId = $request->user()->id;

        $comment = Comment::create([
            'post_id' => $validated['post_id'],
            'user_id' => $userId,
            'comment_text' => $validated['comment_text'],
        ]);

        $post = Post::find($validated['post_id']);
        if ($post && $post->user_id !== $userId) {
            Notification::create([
                'user_id' => $post->user_id,
                'actor_id' => $userId,
                'type' => 'comment',
                'reference_id' => $post->id,
            ]);
        }

        return response()->json(
            $comment->load('user:id,name,username,profile_pic'),
            201
        );
    }

    /**
     * Display the specified comment.
     */
    public function show(Comment $comment): JsonResponse
    {
        return response()->json(
            $comment->load('user:id,name,username,profile_pic')
        );
    }

    /**
     * Update the specified comment in storage.
     */
    public function update(Request $request, Comment $comment): JsonResponse
    {
        $user = $request->user();
        if ($comment->user_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['error' => 'Anda tidak berhak mengubah komentar ini'], 403);
        }

        $validated = $request->validate([
            'comment_text' => ['required', 'string', 'max:1000'],
        ]);

        $comment->update([
            'comment_text' => $validated['comment_text'],
        ]);

        return response()->json(
            $comment->load('user:id,name,username,profile_pic')
        );
    }

    /**
     * Remove the specified comment from storage.
     */
    public function destroy(Request $request, Comment $comment): JsonResponse
    {
        $user = $request->user();
        if ($comment->user_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['error' => 'Anda tidak berhak menghapus komentar ini'], 403);
        }

        $comment->delete();

        return response()->json([
            'message' => 'Comment deleted successfully.',
        ]);
    }
}
