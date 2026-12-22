<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel Glow-in lain sesuai database.sql PHP Native:
 * categories, specialties, likes, notifications, schedules, bookings, reports.
 * Foreign key users.specialty_id dan posts.category_id baru bisa dibuat
 * setelah categories dan specialties tersedia, jadi ditambahkan di akhir.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('name', 100);
                $table->text('description')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('specialties')) {
            Schema::create('specialties', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('name', 100);
                $table->text('description')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('likes')) {
            Schema::create('likes', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('user_id');
                $table->integer('post_id');
                $table->string('reaction_type', 30)->nullable()->default('like');
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['user_id', 'post_id']);
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('post_id')->references('id')->on('posts')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('user_id');
                $table->integer('actor_id');
                $table->enum('type', ['like', 'comment', 'follow', 'system']);
                $table->integer('reference_id')->nullable();
                $table->boolean('is_read')->nullable()->default(false);
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('actor_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('schedules')) {
            Schema::create('schedules', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('spesialis_id');
                $table->date('available_date');
                $table->time('start_time');
                $table->time('end_time');
                $table->unsignedBigInteger('price_amount')->default(0);
                $table->enum('status', ['available', 'held', 'booked'])->default('available');
                $table->timestamp('created_at')->useCurrent();

                $table->index(['status', 'available_date', 'start_time'], 'idx_schedules_availability');
                $table->foreign('spesialis_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('postinger_id');
                $table->integer('schedule_id');
                $table->enum('status', [
                    'pending_specialist', 'pending_payment', 'confirmed', 'completed',
                    'rejected', 'cancelled', 'expired', 'cancellation_requested',
                ])->default('pending_specialist');
                $table->enum('payment_status', [
                    'unpaid', 'pending', 'paid', 'failed', 'expired',
                    'cancelled', 'refund_pending', 'refunded',
                ])->default('unpaid');
                $table->unsignedBigInteger('price_amount');
                $table->unsignedSmallInteger('platform_fee_rate_bps');
                $table->unsignedBigInteger('platform_fee_amount');
                $table->unsignedBigInteger('total_amount');
                $table->dateTime('specialist_response_deadline')->nullable();
                $table->dateTime('payment_deadline')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['status', 'specialist_response_deadline', 'payment_deadline'], 'idx_bookings_expiry');
                $table->index(['schedule_id', 'status'], 'idx_bookings_schedule_status');
                $table->foreign('postinger_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('schedule_id')->references('id')->on('schedules')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('reports')) {
            Schema::create('reports', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('reporter_id');
                $table->enum('reported_type', ['user', 'post', 'comment']);
                $table->integer('reported_id');
                $table->text('reason');
                $table->enum('status', ['menunggu', 'diproses', 'selesai'])->nullable()->default('menunggu');
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('reporter_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        // Foreign key lintas tabel.
        if (! $this->hasForeignKey('users', 'specialty_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreign('specialty_id', 'fk_user_specialty')
                    ->references('id')->on('specialties')->nullOnDelete();
            });
        }

        if (! $this->hasForeignKey('posts', 'category_id')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->foreign('category_id')
                    ->references('id')->on('categories')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('fk_user_specialty');
        });

        Schema::dropIfExists('reports');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('likes');
        Schema::dropIfExists('specialties');
        Schema::dropIfExists('categories');
    }

    private function hasForeignKey(string $table, string $column): bool
    {
        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            if (in_array($column, $foreignKey['columns'], true)) {
                return true;
            }
        }

        return false;
    }
};
