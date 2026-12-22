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

        DB::statement("ALTER TABLE likes ADD COLUMN IF NOT EXISTS reaction_type VARCHAR(30) NULL DEFAULT 'like'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE likes DROP COLUMN IF EXISTS reaction_type");
    }
};
