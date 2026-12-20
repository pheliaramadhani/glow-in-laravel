<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Tidak ada perubahan skema.
 * Kolom profil (username, bio, location, profile_pic, header_pic) sudah dibuat
 * langsung pada migration create_users_table sesuai database.sql PHP Native.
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
