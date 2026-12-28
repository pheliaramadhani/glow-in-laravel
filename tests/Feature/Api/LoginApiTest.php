<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/*
 * Login API (POST /api/login): tukar username + password dengan token Sanctum.
 * Login halaman web tetap memakai Breeze (POST /login).
 */

test('login api mengembalikan token untuk username dan password yang benar', function () {
    $user = User::factory()->create(['password' => Hash::make('rahasia-123')]);

    $response = $this->postJson('/api/login', [
        'username' => $user->username,
        'password' => 'rahasia-123',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'user' => ['id' => $user->id, 'username' => $user->username],
                'token_type' => 'Bearer',
            ],
        ]);

    expect($response->json('data.token'))->toBeString()->not->toBeEmpty();
    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_id' => $user->id,
        'name' => 'api-login',
    ]);
});

test('login api tidak menampilkan password di respons', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', [
        'username' => $user->username,
        'password' => 'password',
    ])->assertStatus(200)
        ->assertJsonMissingPath('data.user.password')
        ->assertJsonMissingPath('data.user.api_key');
});

test('token dari login api bisa dipakai ke endpoint yang dilindungi sanctum', function () {
    $user = User::factory()->create();

    $token = $this->postJson('/api/login', [
        'username' => $user->username,
        'password' => 'password',
    ])->json('data.token');

    $this->withToken($token)->getJson('/api/user')
        ->assertStatus(200)
        ->assertJson(['id' => $user->id, 'username' => $user->username]);
});

test('login api gagal jika password salah', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', [
        'username' => $user->username,
        'password' => 'password-salah',
    ])->assertStatus(422)
        ->assertJsonValidationErrors('username');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('login api gagal jika username belum terdaftar', function () {
    $this->postJson('/api/login', [
        'username' => 'tidak-ada',
        'password' => 'password',
    ])->assertStatus(422)
        ->assertJsonValidationErrors('username');
});

test('login api meminta field username dan password diisi', function () {
    $this->postJson('/api/login', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['username', 'password']);
});

test('login api dibatasi jika terlalu banyak percobaan gagal', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/login', [
            'username' => $user->username,
            'password' => 'password-salah',
        ])->assertStatus(422);
    }

    // Percobaan ke-6 ditolak walau passwordnya benar.
    $this->postJson('/api/login', [
        'username' => $user->username,
        'password' => 'password',
    ])->assertStatus(429);

    $this->assertDatabaseCount('personal_access_tokens', 0);
});
