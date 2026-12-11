<?php

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

/** A weekday comfortably in the future so "minimum notice" never interferes. */
function futureMonday(): string
{
    return Carbon::now(config('booking.timezone'))->next(Carbon::MONDAY)->addWeeks(2)->format('Y-m-d');
}

function bookingPayload(array $overrides = []): array
{
    return array_merge([
        'type' => 'tour',
        'appointment_date' => futureMonday(),
        'appointment_time' => '10:00',
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'email' => 'jane@example.test',
        'phone' => '(206) 555-0100',
        'relationship' => 'child',
        'attendees' => 2,
        'consent' => 'on',
    ], $overrides);
}

it('offers slots in 24-hour HH:MM form that the submit endpoint accepts', function () {
    $response = $this->postJson(route('booking.checkAvailability'), ['date' => futureMonday(), 'type' => 'tour'])
        ->assertOk()
        ->assertJsonPath('is_available', true);

    $times = collect($response->json('available_slots'))->pluck('time');
    expect($times)->toContain('10:00')->toContain('14:00');

    foreach ($times as $time) {
        expect($time)->toMatch('/^\d{2}:\d{2}$/');
    }
});

it('creates a booking and returns a signed confirmation link', function () {
    Mail::fake();

    $this->postJson(route('booking.submit'), bookingPayload())
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(Booking::count())->toBe(1);
});

it('rejects times that are not real slots (e.g. the old 9:30 / 1:00 buttons)', function (string $time) {
    $this->postJson(route('booking.submit'), bookingPayload(['appointment_time' => $time]))
        ->assertStatus(422);

    expect(Booking::count())->toBe(0);
})->with(['9:00', '09:30', '13:00', '25:00']);

it('does not let a second visitor take a full slot', function () {
    Mail::fake();

    // Care assessments allow one booking per slot
    $this->postJson(route('booking.submit'), bookingPayload(['type' => 'assessment', 'appointment_time' => '09:00']))
        ->assertOk();

    $this->postJson(route('booking.submit'), bookingPayload([
        'type' => 'assessment',
        'appointment_time' => '09:00',
        'email' => 'someone.else@example.test',
    ]))->assertStatus(422)->assertJsonPath('errors.appointment_time.0', 'This time slot is no longer available.');

    expect(Booking::count())->toBe(1);
});

it('requires consent and a date inside the booking window', function () {
    $this->postJson(route('booking.submit'), bookingPayload(['consent' => null]))->assertStatus(422)->assertJsonValidationErrors('consent');
    $this->postJson(route('booking.submit'), bookingPayload(['appointment_date' => Carbon::now()->subDay()->format('Y-m-d')]))->assertStatus(422);
    $this->postJson(route('booking.submit'), bookingPayload(['appointment_date' => Carbon::now()->addDays(200)->format('Y-m-d')]))->assertStatus(422);
});

it('does not offer Sundays', function () {
    $sunday = Carbon::parse(futureMonday())->subDay()->format('Y-m-d');

    $this->postJson(route('booking.checkAvailability'), ['date' => $sunday])
        ->assertOk()
        ->assertJsonPath('is_available', false);
});

it('shows the correct appointment type labels on the booking page', function () {
    $this->get(route('booking.index'))
        ->assertOk()
        ->assertSee('Facility Tour (60 min)', false)
        ->assertDontSee('js/booking.js', false);
});

it('renders a branded confirmation page with the booking details', function () {
    $booking = Booking::create([
        'type' => 'tour', 'appointment_date' => futureMonday(), 'appointment_time' => '10:00',
        'first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@example.test', 'phone' => '2065550100',
        'relationship' => 'child', 'attendees' => 2, 'status' => 'pending',
    ]);

    $this->get(\Illuminate\Support\Facades\URL::signedRoute('booking.confirm', $booking))
        ->assertOk()
        ->assertSee($booking->booking_number)
        ->assertSee('noindex', false)
        ->assertDontSee('Ride Aide')
        ->assertDontSee('driver')
        ->assertDontSee('(123) 456-7890');
});
