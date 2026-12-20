<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Tidak ada perubahan skema.
 * user_id, category_id, content, image dan is_anonymous sudah dibuat langsung
 * pada migration create_posts_table sesuai database.sql PHP Native.
 * File ini dipertahankan agar riwayat migration database live tetap cocok.
 */
return new class extends Migration
{
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        //
    }
};
