<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel posts sesuai database.sql PHP Native. Hanya punya created_at.
 * Foreign key category_id ditambahkan setelah tabel categories dibuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('posts')) {
            return;
        }

        Schema::create('posts', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->integer('category_id')->nullable();
            $table->text('content');
            $table->string('image')->nullable();
            $table->boolean('is_anonymous')->nullable()->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
