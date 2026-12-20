<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Schedule;
use App\Services\BookingPolicy;
use Illuminate\Http\Request;

class SpecialistController extends Controller
{
    public function dashboard(Request $request)
    {
        BookingPolicy::expirePendingBookings();
        $spesialis = $request->user();
        $stats = [
            'total_bookings' => Booking::whereHas('schedule', fn($q) => $q->where('spesialis_id', $spesialis->id))->count(),
            'pending_requests' => Booking::whereHas('schedule', fn($q) => $q->where('spesialis_id', $spesialis->id))->where('status', 'pending_specialist')->count(),
            'confirmed' => Booking::whereHas('schedule', fn($q) => $q->where('spesialis_id', $spesialis->id))->where('status', 'confirmed')->count(),
            'completed' => Booking::whereHas('schedule', fn($q) => $q->where('spesialis_id', $spesialis->id))->where('status', 'completed')->count(),
            'today_bookings' => Booking::whereHas('schedule', fn($q) => $q->where('spesialis_id', $spesialis->id))
                ->where('status', 'confirmed')
                ->whereHas('schedule', fn($q) => $q->whereDate('available_date', now()->toDateString()))
                ->count(),
            'total_schedules' => Schedule::where('spesialis_id', $spesialis->id)->count(),
        ];
        $recentBookings = Booking::with(['postinger', 'schedule'])->whereHas('schedule', fn($q) => $q->where('spesialis_id', $spesialis->id))->orderBy('created_at', 'desc')->limit(5)->get();
        return view('spesialis.dashboard', compact('stats', 'recentBookings'));
    }

    public function index(Request $request)
    {
        BookingPolicy::expirePendingBookings();
        $spesialisUsers = \App\Models\User::with('specialty')->where('role', 'spesialis')->orderBy('name')->get();
        $schedules = Schedule::with('spesialis')->where('status', 'available')->where('price_amount', '>', 0)
            ->whereRaw('TIMESTAMP(available_date, start_time) >= DATE_ADD(NOW(), INTERVAL ? MINUTE)', [BookingPolicy::MIN_LEAD_TIME_MINUTES])
            ->orderBy('available_date')->orderBy('start_time')->get();
        return view('specialists.index', compact('spesialisUsers', 'schedules'));
    }
}
