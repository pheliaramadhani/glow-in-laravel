<?php

use App\Models\User;

test('profile settings page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('public profile page is displayed', function () {
    $user = User::factory()->create(['name' => 'Citra']);

    $response = $this
        ->actingAs($user)
        ->get(route('profile.show', $user->username));

    $response->assertOk()->assertSee('Citra');
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'username' => 'test-user-baru',
            'bio' => 'Bio baru',
            'location' => 'Jakarta',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test-user-baru', $user->username);
    $this->assertSame('Bio baru', $user->bio);
    $this->assertSame('Jakarta', $user->location);
});

test('username must stay unique when updating profile', function () {
    User::factory()->create(['username' => 'sudah-dipakai']);
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->patch('/profile', [
            'name' => 'Test User',
            'username' => 'sudah-dipakai',
        ]);

    $response->assertSessionHasErrors('username');
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});
