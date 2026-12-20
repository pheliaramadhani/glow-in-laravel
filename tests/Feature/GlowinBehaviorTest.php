<?php

use App\Models\Like;
use App\Models\Post;
use App\Models\User;

test('home feed shows follow button for another user post', function () {
    $viewer = User::factory()->postinger()->create();
    $author = User::factory()->postinger()->create(['username' => 'penulis-lain']);
    Post::factory()->create(['user_id' => $author->id, 'content' => 'Curhat penulis lain']);

    $response = $this->actingAs($viewer)->get(route('home'));

    $response->assertOk()
        ->assertSee('Curhat penulis lain')
        ->assertSee('follow-pill-btn', false)
        ->assertSee('penulis-lain');
});

test('home feed does not show follow button on own post', function () {
    $viewer = User::factory()->postinger()->create();
    Post::factory()->create(['user_id' => $viewer->id, 'content' => 'Curhat saya sendiri']);

    $response = $this->actingAs($viewer)->get(route('home'));

    $response->assertOk()
        ->assertSee('Curhat saya sendiri')
        ->assertDontSee('follow-pill-btn', false);
});

test('home feed hides author identity and follow button on anonymous post', function () {
    $viewer = User::factory()->postinger()->create();
    $author = User::factory()->postinger()->create(['username' => 'penulis-rahasia']);
    Post::factory()->create([
        'user_id' => $author->id,
        'content' => 'Curhat anonim',
        'is_anonymous' => true,
    ]);

    $response = $this->actingAs($viewer)->get(route('home'));

    $response->assertOk()
        ->assertSee('Curhat anonim')
        ->assertSee('Anonim')
        ->assertDontSee('penulis-rahasia')
        ->assertDontSee('follow-pill-btn', false);
});

test('following feed shows only followed users and own posts', function () {
    $viewer = User::factory()->postinger()->create();
    $followed = User::factory()->postinger()->create();
    $other = User::factory()->postinger()->create();
    $viewer->following()->attach($followed->id);

    Post::factory()->create(['user_id' => $followed->id, 'content' => 'Post yang diikuti']);
    Post::factory()->create(['user_id' => $other->id, 'content' => 'Post tidak diikuti']);
    Post::factory()->create(['user_id' => $viewer->id, 'content' => 'Post milik sendiri']);

    $response = $this->actingAs($viewer)->get(route('home', ['feed' => 'following']));

    $response->assertOk()
        ->assertSee('Post yang diikuti')
        ->assertSee('Post milik sendiri')
        ->assertDontSee('Post tidak diikuti');
});

test('user can follow and unfollow another user', function () {
    $viewer = User::factory()->postinger()->create();
    $target = User::factory()->postinger()->create();

    $this->actingAs($viewer)
        ->from(route('home'))
        ->post(route('profile.follow', $target->username))
        ->assertRedirect(route('home'));

    $this->assertDatabaseHas('follows', [
        'follower_id' => $viewer->id,
        'following_id' => $target->id,
    ]);

    $this->assertDatabaseHas('notifications', [
        'user_id' => $target->id,
        'actor_id' => $viewer->id,
        'type' => 'follow',
    ]);

    $this->actingAs($viewer)
        ->from(route('home'))
        ->delete(route('profile.unfollow', $target->username))
        ->assertRedirect(route('home'));

    $this->assertDatabaseMissing('follows', [
        'follower_id' => $viewer->id,
        'following_id' => $target->id,
    ]);
});

test('user can not follow themselves', function () {
    $viewer = User::factory()->postinger()->create();

    $this->actingAs($viewer)
        ->post(route('profile.follow', $viewer->username))
        ->assertForbidden();
});

test('like toggle adds and removes a like', function () {
    $user = User::factory()->postinger()->create();
    $post = Post::factory()->create();

    $like = $this->actingAs($user)->postJson(route('posts.like', $post->id));
    $like->assertOk()->assertJson(['liked' => true, 'count' => 1]);
    $this->assertDatabaseHas('likes', ['user_id' => $user->id, 'post_id' => $post->id]);

    $unlike = $this->actingAs($user)->postJson(route('posts.like', $post->id));
    $unlike->assertOk()->assertJson(['liked' => false, 'count' => 0]);
    $this->assertSame(0, Like::where('post_id', $post->id)->count());
});

test('role middleware redirects users away from other role pages', function () {
    $spesialis = User::factory()->spesialis()->create();
    $admin = User::factory()->admin()->create();
    $postinger = User::factory()->postinger()->create();

    $this->actingAs($spesialis)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('spesialis.dashboard'));

    $this->actingAs($admin)
        ->get(route('posts.create'))
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs($postinger)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('home'));
});

test('guest is redirected to login from home', function () {
    $this->get(route('home'))->assertRedirect('/login');
});
