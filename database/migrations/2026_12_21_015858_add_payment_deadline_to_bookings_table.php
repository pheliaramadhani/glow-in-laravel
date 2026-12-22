<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE bookings ADD COLUMN IF NOT EXISTS payment_deadline TIMESTAMP NULL");
        DB::statement("ALTER TABLE bookings ADD COLUMN IF NOT EXISTS payment_status VARCHAR(50) NULL");
        DB::statement("ALTER TABLE bookings ADD COLUMN IF NOT EXISTS specialist_response_deadline TIMESTAMP NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE bookings DROP COLUMN IF EXISTS payment_deadline");
        DB::statement("ALTER TABLE bookings DROP COLUMN IF EXISTS payment_status");
        DB::statement("ALTER TABLE bookings DROP COLUMN IF EXISTS specialist_response_deadline");
    }
};
