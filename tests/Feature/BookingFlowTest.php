<?php

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\User;

function futureSchedule(User $spesialis, array $attributes = []): Schedule
{
    return Schedule::create(array_merge([
        'spesialis_id' => $spesialis->id,
        'available_date' => now()->addDays(2)->toDateString(),
        'start_time' => '09:00',
        'end_time' => '10:00',
        'price_amount' => 150000,
        'status' => 'available',
    ], $attributes));
}

test('postinger can book an available schedule', function () {
    $spesialis = User::factory()->spesialis()->create();
    $postinger = User::factory()->postinger()->create();
    $schedule = futureSchedule($spesialis);

    $response = $this->actingAs($postinger)
        ->from(route('specialists'))
        ->post(route('bookings.store'), [
            'schedule_id' => $schedule->id,
            'notes' => 'Butuh konsultasi',
        ]);

    $response->assertRedirect(route('my-bookings'));

    $this->assertDatabaseHas('bookings', [
        'postinger_id' => $postinger->id,
        'schedule_id' => $schedule->id,
        'status' => 'pending_specialist',
        'payment_status' => 'unpaid',
    ]);
    $this->assertSame('held', $schedule->fresh()->status);
});

test('booking a schedule that is not available is rejected', function () {
    $spesialis = User::factory()->spesialis()->create();
    $postinger = User::factory()->postinger()->create();
    $schedule = futureSchedule($spesialis, ['status' => 'booked']);

    $this->actingAs($postinger)
        ->from(route('specialists'))
        ->post(route('bookings.store'), ['schedule_id' => $schedule->id])
        ->assertSessionHas('error');

    $this->assertSame(0, Booking::count());
});

test('spesialis can accept and postinger can pay a booking', function () {
    $spesialis = User::factory()->spesialis()->create();
    $postinger = User::factory()->postinger()->create();
    $schedule = futureSchedule($spesialis);

    $this->actingAs($postinger)->post(route('bookings.store'), ['schedule_id' => $schedule->id]);
    $booking = Booking::firstOrFail();

    $this->actingAs($spesialis)
        ->put(route('spesialis.bookings.accept', $booking->id))
        ->assertSessionHas('success');

    $booking->refresh();
    $this->assertSame('pending_payment', $booking->status);
    $this->assertSame('pending', $booking->payment_status);
    $this->assertNotNull($booking->payment_deadline);

    $this->actingAs($postinger)
        ->put(route('bookings.pay', $booking->id))
        ->assertSessionHas('success');

    $booking->refresh();
    $this->assertSame('confirmed', $booking->status);
    $this->assertSame('paid', $booking->payment_status);
    $this->assertSame('booked', $schedule->fresh()->status);
});

test('postinger can cancel a pending booking and slot becomes available again', function () {
    $spesialis = User::factory()->spesialis()->create();
    $postinger = User::factory()->postinger()->create();
    $schedule = futureSchedule($spesialis);

    $this->actingAs($postinger)->post(route('bookings.store'), ['schedule_id' => $schedule->id]);
    $booking = Booking::firstOrFail();

    $this->actingAs($postinger)
        ->put(route('bookings.cancel', $booking->id))
        ->assertSessionHas('success');

    $this->assertSame('cancelled', $booking->fresh()->status);
    $this->assertSame('available', $schedule->fresh()->status);
});

test('spesialis schedule with overlapping time is rejected', function () {
    $spesialis = User::factory()->spesialis()->create();
    futureSchedule($spesialis, ['start_time' => '09:00', 'end_time' => '10:00']);

    $this->actingAs($spesialis)
        ->post(route('spesialis.schedule.store'), [
            'available_date' => now()->addDays(2)->toDateString(),
            'start_time' => '09:30',
            'end_time' => '10:30',
            'price_amount' => 150000,
        ])
        ->assertSessionHas('error');

    $this->assertSame(1, Schedule::count());
});

test('spesialis schedule with valid time is created', function () {
    $spesialis = User::factory()->spesialis()->create();

    $this->actingAs($spesialis)
        ->post(route('spesialis.schedule.store'), [
            'available_date' => now()->addDays(3)->toDateString(),
            'start_time' => '13:00',
            'end_time' => '14:00',
            'price_amount' => 200000,
        ])
        ->assertSessionHas('success');

    $this->assertDatabaseHas('schedules', [
        'spesialis_id' => $spesialis->id,
        'status' => 'available',
        'price_amount' => 200000,
    ]);
});
