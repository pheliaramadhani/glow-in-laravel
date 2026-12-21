<?php

namespace App\Services;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class BookingPolicy
{
    public const PLATFORM_FEE_BPS = 550;
    public const SPECIALIST_RESPONSE_HOURS = 24;
    public const PAYMENT_WINDOW_MINUTES = 30;
    public const MIN_LEAD_TIME_MINUTES = 180;
    public const MAX_PRICE = 1000000000;

    public static function calculatePlatformFee(int $price): int
    {
        if ($price < 1 || $price > self::MAX_PRICE) {
            throw new \InvalidArgumentException('Harga booking di luar batas yang diizinkan.');
        }
        return max(1, intdiv(($price * self::PLATFORM_FEE_BPS) + 9999, 10000));
    }

    public static function canSimulatePayment(object $booking, int $userId, string $role): bool
    {
        return $role === 'postinger'
            && (int)($booking->postinger_id) === $userId
            && ($booking->status) === 'pending_payment'
            && ($booking->payment_status) === 'pending'
            && ($booking->payment_deadline !== null && strtotime($booking->payment_deadline) > time());
    }

    public static function expirePendingBookings(): void
    {
        DB::transaction(function () {
            DB::statement("UPDATE bookings
                SET payment_status = 'expired', status = 'expired'
                WHERE status = 'pending_payment' AND payment_deadline IS NOT NULL
                  AND payment_deadline <= NOW()");

            DB::statement("UPDATE bookings
                SET status = 'expired'
                WHERE status = 'pending_specialist' AND specialist_response_deadline IS NOT NULL
                  AND specialist_response_deadline <= NOW()");

            DB::statement("UPDATE schedules s
                SET status = 'available'
                WHERE s.status = 'held'
                  AND NOT EXISTS (
                    SELECT 1 FROM bookings b
                    WHERE b.schedule_id = s.id
                      AND b.status IN ('pending_specialist', 'pending_payment', 'confirmed', 'cancellation_requested')
                  )");
        });
    }
}
