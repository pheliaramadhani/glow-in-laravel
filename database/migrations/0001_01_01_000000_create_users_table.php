<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel users mengikuti database.sql PHP Native:
 * username sebagai kunci login, tanpa email dan tanpa updated_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('username', 50)->unique();
                $table->string('password');
                $table->string('name', 100)->nullable();
                $table->text('bio')->nullable();
                $table->string('location', 100)->nullable();
                $table->string('profile_pic')->nullable()->default('https://images.unsplash.com/photo-1502685104226-ee32379fefbe?auto=format&fit=crop&w=200&q=80');
                $table->string('header_pic')->nullable()->default('https://images.unsplash.com/photo-1505839673365-e3971f8d9184?auto=format&fit=crop&w=1400&q=80');
                $table->enum('role', ['postinger', 'spesialis', 'admin'])->nullable()->default('postinger');
                $table->integer('specialty_id')->nullable();
                $table->integer('points')->nullable()->default(0);
                $table->string('api_key', 64)->nullable()->unique();
                $table->boolean('is_anonymous')->nullable()->default(false);
                $table->string('profile_pos', 50)->nullable()->default('50% 50%');
                $table->string('header_pos', 50)->nullable()->default('50% 50%');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // Reset password memakai username, bukan email.
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('username')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        // Tabel framework Laravel (SESSION_DRIVER=database).
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
