<?php

use App\Models\Post;
use App\Models\User;

/*
 * Halaman buat post selalu sama, baik dari tombol Post di sidebar maupun dari ikon komentar.
 * Bedanya hanya target saat tombol Post diklik.
 */

test('tombol Post di sidebar membuka halaman buat post mode post baru', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('posts.create'));

    $response->assertStatus(200)
        ->assertSee('Create Post', false)
        ->assertSee('action="' . route('posts.store') . '"', false)
        ->assertDontSee('data-mode="comment"', false);
});

test('ikon komentar membuka halaman buat post yang sama dalam mode komentar', function () {
    $user = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('posts.create', ['post_id' => $post->id]));

    $response->assertStatus(200)
        ->assertSee('Create Post', false)
        ->assertSee('data-mode="comment"', false)
        ->assertSee('data-post-id="' . $post->id . '"', false)
        ->assertSee('data-comment-url="' . route('comments.store') . '"', false)
        ->assertSee('data-back-url="' . route('posts.show', $post->id) . '#comments"', false)
        ->assertDontSee('action="' . route('posts.store') . '"', false);
});

test('halaman buat post tanpa post_id tetap hanya untuk postinger', function () {
    $user = User::factory()->spesialis()->create();

    $this->actingAs($user)->get(route('posts.create'))
        ->assertRedirect(route('spesialis.dashboard'));
});

test('semua role bisa membuka halaman buat post dari ikon komentar', function () {
    $postinger = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $postinger->id]);

    foreach (['spesialis', 'admin'] as $role) {
        $user = User::factory()->{$role}()->create();

        $this->actingAs($user)->get(route('posts.create', ['post_id' => $post->id]))
            ->assertStatus(200)
            ->assertSee('data-post-id="' . $post->id . '"', false);
    }
});

test('klik Post dari ikon komentar menyimpan komentar lewat endpoint komentar yang sudah ada', function () {
    $author = User::factory()->create();
    $commenter = User::factory()->spesialis()->create();
    $post = Post::factory()->create(['user_id' => $author->id]);

    $response = $this->actingAs($commenter)->postJson(route('comments.store'), [
        'post_id' => $post->id,
        'comment_text' => 'Balasan dari halaman buat post',
    ]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('comments', [
        'post_id' => $post->id,
        'user_id' => $commenter->id,
        'comment_text' => 'Balasan dari halaman buat post',
    ]);
});

test('klik Post dari sidebar menyimpan post baru lalu kembali ke home', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('posts.store'), [
        'content' => 'Post baru dari sidebar',
        'is_anonymous' => 0,
    ]);

    $response->assertRedirect(route('home'));
    $this->assertDatabaseHas('posts', [
        'user_id' => $user->id,
        'content' => 'Post baru dari sidebar',
    ]);
});
