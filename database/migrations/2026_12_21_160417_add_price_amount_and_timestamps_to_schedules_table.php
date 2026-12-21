<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('schedules', 'price_amount')) {
                $table->unsignedBigInteger('price_amount')->default(0)->after('end_time');
            }
            if (! Schema::hasColumn('schedules', 'updated_at')) {
                $table->timestamp('updated_at')->nullable()->after('created_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            if (Schema::hasColumn('schedules', 'price_amount')) {
                $table->dropColumn('price_amount');
            }
            if (Schema::hasColumn('schedules', 'updated_at')) {
                $table->dropColumn('updated_at');
            }
        });
    }
};