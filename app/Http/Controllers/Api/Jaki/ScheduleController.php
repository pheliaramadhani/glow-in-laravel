<?php

namespace App\Http\Controllers\Api\Jaki;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'spesialis', 403);
        $data = $request->validate(['available_date' => ['required', 'date_format:Y-m-d'], 'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i', 'after:start_time'], 'price_amount' => ['sometimes', 'integer', 'min:0'], 'status' => ['sometimes', 'in:available']]);
        $schedule = Schedule::create($data + ['spesialis_id' => $request->user()->id, 'status' => 'available']);
        return response()->json(['data' => $schedule], 201);
    }

    public function update(Request $request, int $id)
    {
        abort_unless($request->user()->role === 'spesialis', 403);
        $schedule = Schedule::find($id);
        if (!$schedule) return response()->json(['message' => 'Jadwal tidak ditemukan.'], 404);
        abort_unless((int) $schedule->spesialis_id === (int) $request->user()->id, 403);
        $data = $request->validate(['available_date' => ['sometimes', 'required', 'date_format:Y-m-d'], 'start_time' => ['sometimes', 'required', 'date_format:H:i'], 'end_time' => ['sometimes', 'required', 'date_format:H:i'], 'price_amount' => ['sometimes', 'integer', 'min:0'], 'status' => ['sometimes', 'in:available,held,booked']]);
        $start = $data['start_time'] ?? substr((string) $schedule->start_time, 0, 5);
        $end = $data['end_time'] ?? substr((string) $schedule->end_time, 0, 5);
        if ($start >= $end) return response()->json(['message' => 'Jam mulai harus sebelum jam selesai.'], 422);
        $schedule->update($data);
        return response()->json(['data' => $schedule->fresh()]);
    }

    public function destroy(Request $request, int $id)
    {
        abort_unless($request->user()->role === 'spesialis', 403);
        $schedule = Schedule::find($id);
        if (!$schedule) return response()->json(['message' => 'Jadwal tidak ditemukan.'], 404);
        abort_unless((int) $schedule->spesialis_id === (int) $request->user()->id, 403);
        if ($schedule->bookings()->exists()) return response()->json(['message' => 'Jadwal memiliki booking dan tidak dapat dihapus.'], 422);
        $schedule->delete();
        return response()->json(['message' => 'Jadwal dihapus.']);
    }
}
