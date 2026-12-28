<?php

use App\Models\User;

/*
 * Halaman pembuka: buka situs -> landing page -> login (Breeze).
 */

test('halaman utama menampilkan landing page untuk pengunjung', function () {
    $this->get('/')
        ->assertStatus(200)
        ->assertSee('Glow-in', false)
        ->assertSee(route('login'), false)
        ->assertSee(route('register'), false);
});

test('pengunjung yang sudah login dilewatkan dari landing page ke halaman utama', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/')
        ->assertRedirect(route('home'));

    $this->actingAs($user)->get('/home')->assertStatus(200);
});

test('halaman utama (/home) tetap meminta login', function () {
    $this->get('/home')->assertRedirect(route('login'));
});

test('login breeze setelah masuk diarahkan ke halaman utama', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'username' => $user->username,
        'password' => 'password',
    ])->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
});

test('logout diarahkan kembali ke landing page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/logout')
        ->assertRedirect('/');
});
