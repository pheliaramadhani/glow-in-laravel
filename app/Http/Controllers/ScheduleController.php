<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Schedule;
use App\Services\BookingPolicy;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        BookingPolicy::expirePendingBookings();
        $schedules = Schedule::where('spesialis_id', $request->user()->id)->orderBy('available_date')->orderBy('start_time')->get();
        $schedules->each(fn($s) => $s->has_bookings = Booking::where('schedule_id', $s->id)->exists());
        return view('spesialis.schedule', compact('schedules'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'available_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'price_amount' => ['required', 'integer', 'min:1', 'max:' . BookingPolicy::MAX_PRICE],
        ]);
        if ($validated['start_time'] >= $validated['end_time']) return back()->with('error', 'Jam mulai harus sebelum jam selesai.')->withInput();
        $startDatetime = $validated['available_date'] . ' ' . $validated['start_time'];
        if (strtotime($startDatetime) < strtotime('+' . BookingPolicy::MIN_LEAD_TIME_MINUTES . ' minutes')) return back()->with('error', 'Jadwal harus minimal 3 jam dari sekarang.')->withInput();
        // Overlap rule from PHP Native: existing.start < new.end AND existing.end > new.start.
        $conflict = Schedule::where('spesialis_id', $request->user()->id)
            ->whereDate('available_date', $validated['available_date'])
            ->where('start_time', '<', $validated['end_time'])
            ->where('end_time', '>', $validated['start_time'])
            ->exists();
        if ($conflict) return back()->with('error', 'Jadwal bentrok.')->withInput();
        Schedule::create(array_merge($validated, ['spesialis_id' => $request->user()->id, 'status' => 'available']));
        return back()->with('success', 'Jadwal ditambahkan.');
    }

    public function destroy(Request $request, $id)
    {
        $schedule = Schedule::findOrFail($id);
        if ($schedule->spesialis_id !== $request->user()->id) abort(403);
        if (Booking::where('schedule_id', $id)->exists()) return back()->with('error', 'Jadwal dengan riwayat booking tidak bisa dihapus.');
        $schedule->delete();
        return back()->with('success', 'Jadwal dihapus.');
    }
}
