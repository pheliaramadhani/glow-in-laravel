<?php

use App\Models\Post;
use App\Models\User;

test('authenticated user can access detail page with comments thread', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('detail', ['id' => $post->id]));

    $response->assertStatus(200)
        ->assertSee('detail-post-card', false)
        ->assertSee('Tambahkan komentar...')
        ->assertSee('detail-comments-list', false);
});

test('unauthenticated guest is redirected to login from detail page', function () {
    $response = $this->get(route('detail'));

    $response->assertRedirect('/login');
});

test('posts show page displays post detail and comment thread', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('posts.show', $post->id));

    $response->assertStatus(200)
        ->assertSee('detail-post-card', false)
        ->assertSee('Tambahkan komentar...')
        ->assertSee('detail-comments-list', false);
});
