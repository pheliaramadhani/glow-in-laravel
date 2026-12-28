<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Follow;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class FollowingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $owner = $request->user();

        return $this->success('Following retrieved successfully', [
            'following' => $this->followingList($owner),
            'counts' => ['following' => $owner->following()->count()],
        ]);
    }

    public function following(Request $request): JsonResponse
    {
        return $this->index($request);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $follow = Follow::with(['follower', 'following'])->find($id);

        if (! $follow || (int) $follow->follower_id !== (int) $request->user()->id) {
            return $this->error('Follow relation not found', 404);
        }

        return $this->success('Follow relation retrieved successfully', $this->followPayload($follow));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'following_id' => [
                'required',
                'integer',
                'exists:users,id',
                Rule::notIn([(int) $request->user()->id]),
            ],
        ]);

        $followerId = (int) $request->user()->id;
        $followingId = (int) $validated['following_id'];

        $exists = Follow::query()
            ->where('follower_id', $followerId)
            ->where('following_id', $followingId)
            ->exists();

        if ($exists) {
            return $this->error('Already following this user', 409);
        }

        $follow = Follow::query()->create([
            'follower_id' => $followerId,
            'following_id' => $followingId,
        ]);

        $target = User::query()->find($followingId);
        if ($target) {
            Notification::create([
                'user_id' => $target->id,
                'actor_id' => $followerId,
                'type' => 'follow',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Followed successfully',
            'data' => $this->followPayload($follow->load(['follower', 'following'])),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $follow = Follow::query()->find($id);

        if (! $follow || (int) $follow->follower_id !== (int) $request->user()->id) {
            return $this->error('Follow relation not found', 404);
        }

        $validated = $request->validate([
            'following_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:users,id',
                Rule::notIn([(int) $follow->follower_id]),
            ],
        ]);

        if (isset($validated['following_id'])) {
            $follow->following_id = (int) $validated['following_id'];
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

        if (! $follow || (int) $follow->follower_id !== (int) $request->user()->id) {
            return $this->error('Follow relation not found', 404);
        }

        $follow->delete();

        return $this->success('Unfollowed successfully');
    }

    public function follow(Request $request, string $id): JsonResponse
    {
        $target = User::query()->find($id);

        if (! $target) {
            return $this->error('User not found', 404);
        }

        $followerId = (int) $request->user()->id;

        if ((int) $target->id === $followerId) {
            return $this->error('You cannot follow yourself', 422);
        }

        $exists = Follow::query()
            ->where('follower_id', $followerId)
            ->where('following_id', $target->id)
            ->exists();

        if ($exists) {
            return $this->error('Already following this user', 409);
        }

        $follow = Follow::query()->create([
            'follower_id' => $followerId,
            'following_id' => (int) $target->id,
        ]);

        Notification::create([
            'user_id' => $target->id,
            'actor_id' => $followerId,
            'type' => 'follow',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Followed successfully',
            'data' => $this->followPayload($follow->load(['follower', 'following'])),
        ], 201);
    }

    public function unfollow(Request $request, string $id): JsonResponse
    {
        $target = User::query()->find($id);

        if (! $target) {
            return $this->error('User not found', 404);
        }

        $deleted = Follow::query()
            ->where('follower_id', (int) $request->user()->id)
            ->where('following_id', $target->id)
            ->delete();

        if ($deleted === 0) {
            return $this->error('Follow relation not found', 404);
        }

        return $this->success('Unfollowed successfully');
    }

    public function followStatus(Request $request, string $id): JsonResponse
    {
        $target = User::query()->find($id);

        if (! $target) {
            return $this->error('User not found', 404);
        }

        $me = (int) $request->user()->id;
        $targetId = (int) $target->id;

        $iFollow = Follow::query()
            ->where('follower_id', $me)
            ->where('following_id', $targetId)
            ->exists();

        $followsMe = Follow::query()
            ->where('follower_id', $targetId)
            ->where('following_id', $me)
            ->exists();

        return $this->success('Follow status retrieved successfully', [
            'user_id' => $targetId,
            'is_following' => $iFollow,
            'is_followed_by' => $followsMe,
            'is_mutual' => $iFollow && $followsMe,
        ]);
    }

    private function followingList(User $owner): array
    {
        $follows = Follow::query()
            ->with(['following'])
            ->where('follower_id', $owner->id)
            ->latest('created_at')
            ->get();

        return $follows->map(fn (Follow $follow) => $this->userItem(
            $follow->following,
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