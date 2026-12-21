<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'payment_deadline')) {
                $table->timestamp('payment_deadline')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'payment_status')) {
                $table->string('payment_status')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'specialist_response_deadline')) {
    $table->timestamp('specialist_response_deadline')->nullable();
}
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('bookings', 'payment_deadline')) {
                $columns[] = 'payment_deadline';
            }
            if (Schema::hasColumn('bookings', 'payment_status')) {
                $columns[] = 'payment_status';
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};