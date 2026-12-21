<?php

namespace App\Http\Controllers\Api\Jaki;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'postinger', 403);
        $data = $request->validate(['schedule_id' => ['required', 'integer', 'exists:schedules,id'], 'notes' => ['nullable', 'string', 'max:5000']]);
        $booking = DB::transaction(function () use ($data, $request) {
            $schedule = Schedule::whereKey($data['schedule_id'])->lockForUpdate()->first();
            if (!$schedule || $schedule->status !== 'available') return null;
            $price = (int) $schedule->price_amount;
            $booking = Booking::create(['postinger_id' => $request->user()->id, 'schedule_id' => $schedule->id, 'status' => 'pending_specialist', 'payment_status' => 'unpaid', 'price_amount' => $price, 'platform_fee_rate_bps' => 0, 'platform_fee_amount' => 0, 'total_amount' => $price, 'notes' => $data['notes'] ?? null]);
            $schedule->update(['status' => 'held']);
            return $booking;
        });
        if (!$booking) return response()->json(['message' => 'Jadwal tidak tersedia.'], 422);
        return response()->json(['data' => $booking->load(['schedule.spesialis', 'postinger'])], 201);
    }

    public function update(Request $request, int $id)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'spesialis'], true), 403);
        $booking = Booking::with('schedule')->find($id);
        if (!$booking) return response()->json(['message' => 'Booking tidak ditemukan.'], 404);
        if ($request->user()->role === 'spesialis' && (int) $booking->schedule->spesialis_id !== (int) $request->user()->id) abort(403);
        $data = $request->validate(['status' => ['required', 'in:confirmed,completed,canceled']]);
        $booking->update(['status' => $data['status'] === 'canceled' ? 'cancelled' : $data['status']]);
        if ($data['status'] === 'canceled' && $booking->schedule?->status === 'held') $booking->schedule->update(['status' => 'available']);
        return response()->json(['data' => $booking->fresh(['schedule', 'postinger'])]);
    }

    public function destroy(Request $request, int $id)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'spesialis'], true), 403);
        $booking = Booking::with('schedule')->find($id);
        if (!$booking) return response()->json(['message' => 'Booking tidak ditemukan.'], 404);
        if ($request->user()->role === 'spesialis' && (int) $booking->schedule->spesialis_id !== (int) $request->user()->id) abort(403);
        if ($booking->schedule?->status === 'held') $booking->schedule->update(['status' => 'available']);
        $booking->delete();
        return response()->json(['message' => 'Booking dihapus.']);
    }
}


