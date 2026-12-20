<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Tidak ada perubahan skema.
 * Kolom role, specialty_id, points, api_key, is_anonymous, profile_pos, header_pos
 * (users) dan category_id, image, is_anonymous (posts) serta is_read (messages)
 * sudah dibuat langsung pada migration masing-masing tabel.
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
