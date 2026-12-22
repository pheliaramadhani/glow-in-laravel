<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE schedules ADD COLUMN IF NOT EXISTS price_amount BIGINT UNSIGNED NOT NULL DEFAULT 0");
        DB::statement("ALTER TABLE schedules ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE schedules DROP COLUMN IF EXISTS price_amount");
        DB::statement("ALTER TABLE schedules DROP COLUMN IF EXISTS updated_at");
    }
};
