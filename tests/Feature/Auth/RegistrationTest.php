<?php

use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register with username', function () {
    $response = $this->post('/register', [
        'username' => 'testuser',
        'name' => 'Test User',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('home', absolute: false));

    $user = User::where('username', 'testuser')->first();
    expect($user)->not->toBeNull();
    expect($user->role)->toBe('postinger');
    expect($user->api_key)->not->toBeNull();
});

test('username must be unique', function () {
    User::factory()->create(['username' => 'testuser']);

    $response = $this->post('/register', [
        'username' => 'testuser',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors('username');
    $this->assertGuest();
});

test('password must be confirmed', function () {
    $response = $this->post('/register', [
        'username' => 'testuser',
        'password' => 'password',
        'password_confirmation' => 'password-beda',
    ]);

    $response->assertSessionHasErrors('password');
    $this->assertGuest();
});
