<?php

namespace App\Http\Controllers\Jaki;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Message;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\Request;

class PagesController extends Controller
{
    public function messages(Request $request)
    {
        $messages = Message::with(['sender:id,name,username', 'receiver:id,name,username'])->where(function ($q) use ($request) { $q->where('sender_id', $request->user()->id)->orWhere('receiver_id', $request->user()->id); })->latest('created_at')->get();
        $users = User::whereKeyNot($request->user()->id)->orderBy('name')->get(['id', 'name', 'username']);
        return view('messages.index', compact('messages', 'users'));
    }

    public function schedules()
    {
        $schedules = Schedule::with('spesialis')->orderByDesc('available_date')->orderBy('start_time')->get();
        return view('schedules.index', compact('schedules'));
    }

    public function bookings()
    {
        $bookings = Booking::with(['postinger', 'schedule.spesialis'])->latest('created_at')->get();
        $schedules = Schedule::with('spesialis')->where('status', 'available')->orderBy('available_date')->get();
        return view('bookings.index', compact('bookings', 'schedules'));
    }
}
