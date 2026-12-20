<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Schedule;
use App\Services\BookingPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    /**
     * Gabungkan tanggal dan jam jadwal menjadi datetime "Y-m-d H:i:s".
     * Nilai tanggal bisa berisi jam (mis. driver SQLite), jadi dinormalisasi dulu.
     */
    private static function startDateTime(?string $date, ?string $time): string
    {
        return Carbon::parse((string) $date)->toDateString() . ' ' . substr((string) $time, 0, 5) . ':00';
    }

    public function myBookings(Request $request)
    {
        BookingPolicy::expirePendingBookings();
        $bookings = Booking::with(['schedule.spesialis', 'postinger'])->where('postinger_id', $request->user()->id)->orderBy('created_at', 'desc')->get();
        return view('my-bookings', compact('bookings'));
    }

    public function specialistBookings(Request $request)
    {
        BookingPolicy::expirePendingBookings();
        $bookings = Booking::with(['postinger', 'schedule'])->whereHas('schedule', fn($q) => $q->where('spesialis_id', $request->user()->id))->orderBy('created_at', 'desc')->get();
        return view('spesialis.bookings', compact('bookings'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate(['schedule_id' => ['required', 'integer'], 'notes' => ['nullable', 'string', 'max:5000']]);
        try {
            DB::transaction(function () use ($validated, $request) {
                $schedule = DB::table('schedules')->where('id', $validated['schedule_id'])->lockForUpdate()->first();
                if (!$schedule || $schedule->status !== 'available') throw new \DomainException('Jadwal tidak tersedia.');
                if ($schedule->start_time >= $schedule->end_time) throw new \DomainException('Rentang waktu jadwal tidak valid.');
                $startDatetime = self::startDateTime($schedule->available_date, $schedule->start_time);
                if (strtotime($startDatetime) < strtotime('+' . BookingPolicy::MIN_LEAD_TIME_MINUTES . ' minutes')) throw new \DomainException('Jadwal terlalu dekat.');
                $price = (int) $schedule->price_amount;
                $fee = BookingPolicy::calculatePlatformFee($price);
                $latestResponse = date('Y-m-d H:i:s', strtotime($startDatetime . ' -1 hour'));
                $responseDeadline = min(date('Y-m-d H:i:s', strtotime('+' . BookingPolicy::SPECIALIST_RESPONSE_HOURS . ' hours')), $latestResponse);
                $bookingId = DB::table('bookings')->insertGetId([
                    'postinger_id' => $request->user()->id, 'schedule_id' => $validated['schedule_id'],
                    'status' => 'pending_specialist', 'payment_status' => 'unpaid',
                    'price_amount' => $price, 'platform_fee_rate_bps' => BookingPolicy::PLATFORM_FEE_BPS,
                    'platform_fee_amount' => $fee, 'total_amount' => $price + $fee,
                    'specialist_response_deadline' => $responseDeadline, 'notes' => $validated['notes'] ?? '', 'created_at' => now(),
                ]);
                $updated = DB::table('schedules')->where('id', $validated['schedule_id'])->where('status', 'available')->update(['status' => 'held']);
                if ($updated !== 1) throw new \DomainException('Jadwal dipesan orang lain.');
            });
            return redirect()->route('my-bookings')->with('success', 'Booking dikirim. Menunggu respons spesialis.');
        } catch (\DomainException $e) { return back()->with('error', $e->getMessage()); }
    }

    public function accept(Request $request, $id)
    {
        try { DB::transaction(function () use ($id, $request) {
            $booking = DB::table('bookings')->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')->where('bookings.id', $id)->select('bookings.*', 'schedules.spesialis_id', 'schedules.available_date', 'schedules.start_time')->lockForUpdate()->first();
            if (!$booking || (int)$booking->spesialis_id !== $request->user()->id || $booking->status !== 'pending_specialist') throw new \DomainException('Tidak bisa accept.');
            if ($booking->specialist_response_deadline && strtotime($booking->specialist_response_deadline) <= time()) throw new \DomainException('Batas waktu respons sudah lewat.');
            $sessionStart = self::startDateTime($booking->available_date, $booking->start_time);
            $paymentDeadline = min(date('Y-m-d H:i:s', strtotime('+' . BookingPolicy::PAYMENT_WINDOW_MINUTES . ' minutes')), date('Y-m-d H:i:s', strtotime($sessionStart . ' -15 minutes')));
            DB::table('bookings')->where('id', $id)->where('status', 'pending_specialist')->update(['status' => 'pending_payment', 'payment_status' => 'pending', 'payment_deadline' => $paymentDeadline]);
        }); return back()->with('success', 'Booking diterima.');
        } catch (\DomainException $e) { return back()->with('error', $e->getMessage()); }
    }

    public function reject(Request $request, $id)
    {
        try { DB::transaction(function () use ($id, $request) {
            $booking = DB::table('bookings')->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')->where('bookings.id', $id)->select('bookings.*', 'schedules.spesialis_id')->lockForUpdate()->first();
            if (!$booking || (int)$booking->spesialis_id !== $request->user()->id || $booking->status !== 'pending_specialist') throw new \DomainException('Tidak bisa reject.');
            DB::table('bookings')->where('id', $id)->update(['status' => 'rejected']);
            DB::table('schedules')->where('id', $booking->schedule_id)->where('status', 'held')->update(['status' => 'available']);
        }); return back()->with('success', 'Booking ditolak.');
        } catch (\DomainException $e) { return back()->with('error', $e->getMessage()); }
    }

    public function complete(Request $request, $id)
    {
        try { DB::transaction(function () use ($id, $request) {
            $booking = DB::table('bookings')->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')->where('bookings.id', $id)->select('bookings.*', 'schedules.spesialis_id')->lockForUpdate()->first();
            if (!$booking || (int)$booking->spesialis_id !== $request->user()->id || $booking->status !== 'confirmed') throw new \DomainException('Tidak bisa complete.');
            DB::table('bookings')->where('id', $id)->where('status', 'confirmed')->update(['status' => 'completed']);
        }); return back()->with('success', 'Booking selesai.');
        } catch (\DomainException $e) { return back()->with('error', $e->getMessage()); }
    }

    public function simulatePayment(Request $request, $id)
    {
        try { DB::transaction(function () use ($id, $request) {
            $booking = DB::table('bookings')->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')->where('bookings.id', $id)->select('bookings.*', 'schedules.spesialis_id')->lockForUpdate()->first();
            if (!$booking || (int)$booking->postinger_id !== $request->user()->id) throw new \DomainException('Tidak berhak.');
            if (!BookingPolicy::canSimulatePayment($booking, $request->user()->id, 'postinger')) throw new \DomainException('Pembayaran tidak tersedia.');
            $updated = DB::table('bookings')->where('id', $id)->where('status', 'pending_payment')->where('payment_status', 'pending')->where('payment_deadline', '>', now())->update(['status' => 'confirmed', 'payment_status' => 'paid', 'payment_deadline' => null]);
            if ($updated !== 1) throw new \DomainException('Tenggat habis.');
            DB::table('schedules')->where('id', $booking->schedule_id)->where('status', 'held')->update(['status' => 'booked']);
        }); return back()->with('success', 'Pembayaran berhasil. Booking terkonfirmasi.');
        } catch (\DomainException $e) { return back()->with('error', $e->getMessage()); }
    }

    public function cancel(Request $request, $id)
    {
        try { DB::transaction(function () use ($id, $request) {
            $booking = DB::table('bookings')->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')->where('bookings.id', $id)->select('bookings.*', 'schedules.spesialis_id')->lockForUpdate()->first();
            if (!$booking || (int)$booking->postinger_id !== $request->user()->id) throw new \DomainException('Tidak berhak.');
            if (!in_array($booking->status, ['pending_specialist', 'pending_payment'])) throw new \DomainException('Tidak bisa dibatalkan.');
            DB::table('bookings')->where('id', $id)->whereIn('status', ['pending_specialist', 'pending_payment'])->update(['status' => 'cancelled', 'payment_status' => 'cancelled', 'payment_deadline' => null]);
            DB::table('schedules')->where('id', $booking->schedule_id)->where('status', 'held')->update(['status' => 'available']);
        }); return back()->with('success', 'Booking dibatalkan.');
        } catch (\DomainException $e) { return back()->with('error', $e->getMessage()); }
    }
}
