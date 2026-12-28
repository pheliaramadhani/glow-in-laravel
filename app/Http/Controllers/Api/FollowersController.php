<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Follow;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FollowersController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $owner = $request->user();

        return $this->success('Followers retrieved successfully', [
            'followers' => $this->followersList($owner),
            'counts' => ['followers' => $owner->followers()->count()],
        ]);
    }

    public function followers(Request $request): JsonResponse
    {
        return $this->index($request);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $follow = Follow::with(['follower', 'following'])->find($id);

        if (! $follow || (int) $follow->following_id !== (int) $request->user()->id) {
            return $this->error('Follow relation not found', 404);
        }

        return $this->success('Follow relation retrieved successfully', $this->followPayload($follow));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'follower_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $followerId = (int) $validated['follower_id'];
        $me = (int) $request->user()->id;

        if ($followerId === $me) {
            return $this->error('You cannot follow yourself', 422);
        }

        $exists = Follow::query()
            ->where('follower_id', $followerId)
            ->where('following_id', $me)
            ->exists();

        if ($exists) {
            return $this->error('Already following this user', 409);
        }

        $follow = Follow::query()->create([
            'follower_id' => $followerId,
            'following_id' => $me,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Follower added successfully',
            'data' => $this->followPayload($follow->load(['follower', 'following'])),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $follow = Follow::query()->find($id);

        if (! $follow || (int) $follow->following_id !== (int) $request->user()->id) {
            return $this->error('Follow relation not found', 404);
        }

        $validated = $request->validate([
            'follower_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
        ]);

        if (isset($validated['follower_id'])) {
            $follow->follower_id = (int) $validated['follower_id'];
        }

        $follow->save();

        return $this->success(
            'Follow relation updated successfully',
            $this->followPayload($follow->load(['follower', 'following']))
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $follow = Follow::query()->find($id);

        if (! $follow || (int) $follow->following_id !== (int) $request->user()->id) {
            return $this->error('Follower relation not found', 404);
        }

        $follow->delete();

        return $this->success('Follower removed successfully');
    }

    public function removeFollower(Request $request, string $id): JsonResponse
    {
        $target = User::query()->find($id);

        if (! $target) {
            return $this->error('User not found', 404);
        }

        $me = (int) $request->user()->id;
        $targetId = (int) $target->id;

        $deleted = Follow::query()
            ->where('follower_id', $targetId)
            ->where('following_id', $me)
            ->delete();

        if ($deleted === 0) {
            return $this->error('Follower relation not found', 404);
        }

        return $this->success('Follower removed successfully');
    }

    private function followersList(User $owner): array
    {
        $follows = Follow::query()
            ->with(['follower'])
            ->where('following_id', $owner->id)
            ->latest('created_at')
            ->get();

        return $follows->map(fn (Follow $follow) => $this->userItem(
            $follow->follower,
            $follow->id,
            $follow->created_at?->toIso8601String(),
            [
                'follower_id' => $follow->follower_id,
                'following_id' => $follow->following_id,
            ]
        ))->all();
    }

    private function followPayload(Follow $follow): array
    {
        $follow->loadMissing(['follower', 'following']);

        return [
            'follow_id' => $follow->id,
            'follower_id' => $follow->follower_id,
            'following_id' => $follow->following_id,
            'followed_at' => $follow->created_at?->toIso8601String(),
            'created_at' => $follow->created_at?->toIso8601String(),
            'updated_at' => $follow->updated_at?->toIso8601String(),
            'follower' => $this->userItem($follow->follower, $follow->id, $follow->created_at?->toIso8601String()),
            'following' => $this->userItem($follow->following, $follow->id, $follow->created_at?->toIso8601String()),
        ];
    }

    private function userItem(User $user, int|string|null $followId, ?string $followedAt, array $extra = []): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role,
            'avatar' => $user->profile_pic,
            'bio' => $user->bio,
            'follow_id' => $followId,
            'followed_at' => $followedAt,
        ] + $extra;
    }

    private function success(string $message, mixed $data = null): JsonResponse
    {
        $payload = ['success' => true, 'message' => $message];
        if ($data !== null) {
            $payload['data'] = $data;
        }

        return response()->json($payload);
    }

    private function error(string $message, int $status, array $errors = []): JsonResponse
    {
        $payload = ['success' => false, 'message' => $message];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}