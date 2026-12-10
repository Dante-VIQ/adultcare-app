<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class BookingService
{
    private const BOOKING_TYPES = ['tour', 'assessment', 'virtual'];

    /**
     * Slot rules live in config/booking.php so there is a single source of truth.
     */
    private function timeSlots(): array
    {
        return config('booking.time_slots');
    }

    private function maxPerSlot(string $type): int
    {
        return (int) (config("booking.max_bookings_per_slot.{$type}") ?? 1);
    }

    /**
     * "Today" and "now" in the home's own timezone (the app itself runs in UTC).
     */
    public function now(): Carbon
    {
        return Carbon::now(config('booking.timezone', 'America/Los_Angeles'));
    }

    public function today(): Carbon
    {
        return $this->now()->startOfDay();
    }

    /**
     * Get available dates for the next N days
     */
    public function getAvailableDates(int $days = 30): array
    {
        $dates = [];
        $today = $this->today();

        for ($i = 0; $i < $days; $i++) {
            $date = $today->copy()->addDays($i);

            // Skip Sundays
            if ($date->dayOfWeek === Carbon::SUNDAY) {
                continue;
            }

            $availableSlots = $this->getAvailableTimeSlots($date);

            if (!empty($availableSlots)) {
                $dates[] = [
                    'date' => $date->format('Y-m-d'),
                    'display' => $date->format('l, M j'),
                    'available' => true,
                    'slots_count' => count($availableSlots)
                ];
            }
        }

        return $dates;
    }

    /**
     * Get available time slots for a specific date and booking type
     */
    public function getAvailableTimeSlots(Carbon $date, ?string $type = null): array
    {
        $cacheKey = $this->cacheKey($date, $type);

        // Short TTL: slots are also invalidated whenever a booking is made.
        return Cache::remember($cacheKey, 60, function () use ($date, $type) {
            $availableSlots = [];

            // Skip Sundays
            if ($date->dayOfWeek === Carbon::SUNDAY) {
                return $availableSlots;
            }

            $types = $type ? [$type] : self::BOOKING_TYPES;

            foreach ($types as $bookingType) {
                foreach ($this->timeSlots()[$bookingType] ?? [] as $slot) {
                    if ($this->isSlotInThePast($date, $slot)) {
                        continue;
                    }

                    if ($this->isTimeSlotAvailable($date, $slot, $bookingType)) {
                        $availableSlots[] = [
                            'time' => $slot,
                            'type' => $bookingType,
                            'display' => date('g:i A', strtotime($slot)),
                            'duration' => $this->getDuration($bookingType)
                        ];
                    }
                }
            }

            usort($availableSlots, fn ($a, $b) => strtotime($a['time']) <=> strtotime($b['time']));

            return $availableSlots;
        });
    }

    /**
     * Check if a specific time slot can still be booked.
     *
     * Pass $lock = true inside a DB transaction to serialise concurrent bookings
     * for the same slot (prevents double booking).
     */
    public function checkTimeSlotAvailability(Carbon $date, string $time, string $type, bool $lock = false): bool
    {
        if (!in_array($type, self::BOOKING_TYPES, true)) {
            return false;
        }

        // Validate time format
        if (!preg_match('/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/', $time)) {
            return false;
        }

        if ($date->dayOfWeek === Carbon::SUNDAY) {
            return false;
        }

        // Must be one of the predefined slots for this type
        if (!in_array($time, $this->timeSlots()[$type] ?? [], true)) {
            return false;
        }

        if (!$this->isWithinWorkingHours($time)) {
            return false;
        }

        if ($this->isSlotInThePast($date, $time)) {
            return false;
        }

        return $this->isTimeSlotAvailable($date, $time, $type, $lock);
    }

    /**
     * Forget cached availability for a date (call after creating/cancelling/moving a booking).
     */
    public function forgetAvailabilityCache(Carbon $date): void
    {
        foreach ([null, ...self::BOOKING_TYPES] as $type) {
            Cache::forget($this->cacheKey($date, $type));
        }
    }

    /**
     * Get unavailable time slots for today and tomorrow
     */
    public function getUnavailableTimeSlots(): array
    {
        $unavailable = [];
        $today = $this->today();
        $tomorrow = $today->copy()->addDay();

        foreach ([$today, $tomorrow] as $date) {
            if ($date->dayOfWeek === Carbon::SUNDAY) {
                continue;
            }

            foreach (self::BOOKING_TYPES as $type) {
                foreach ($this->timeSlots()[$type] as $slot) {
                    if (!$this->isTimeSlotAvailable($date, $slot, $type)) {
                        $unavailable[] = [
                            'date' => $date->format('Y-m-d'),
                            'time' => $slot,
                            'type' => $type
                        ];
                    }
                }
            }
        }

        return $unavailable;
    }

    private function cacheKey(Carbon $date, ?string $type): string
    {
        return "available_slots_{$date->format('Y-m-d')}_{$type}";
    }

    /**
     * Check if time slot is within working hours (and not during lunch)
     */
    private function isWithinWorkingHours(string $time): bool
    {
        $hours = config('booking.working_hours');
        $timeValue = strtotime($time);

        if ($timeValue < strtotime($hours['start']) || $timeValue >= strtotime($hours['end'])) {
            return false;
        }

        if ($timeValue >= strtotime($hours['lunch_start']) && $timeValue < strtotime($hours['lunch_end'])) {
            return false;
        }

        return true;
    }

    /**
     * True when the slot starts before now + the minimum notice period.
     */
    private function isSlotInThePast(Carbon $date, string $time): bool
    {
        $tz = config('booking.timezone', 'America/Los_Angeles');
        $slotStart = Carbon::parse($date->format('Y-m-d') . ' ' . $time, $tz);
        $cutoff = $this->now()->addHours((int) config('booking.limits.min_hours_advance', 2));

        return $slotStart->lt($cutoff);
    }

    /**
     * Check capacity for a slot
     */
    private function isTimeSlotAvailable(Carbon $date, string $time, string $type, bool $lock = false): bool
    {
        $query = Booking::whereDate('appointment_date', $date->format('Y-m-d'))
            ->where('appointment_time', $time)
            ->where('type', $type)
            ->whereIn('status', ['pending', 'confirmed']);

        if ($lock) {
            $query->lockForUpdate();
            $existingBookings = $query->get(['id'])->count();
        } else {
            $existingBookings = $query->count();
        }

        return $existingBookings < $this->maxPerSlot($type);
    }

    /**
     * Get duration in minutes for booking type
     */
    private function getDuration(string $type): int
    {
        return (int) (config("booking.durations.{$type}") ?? 60);
    }

    /**
     * Check if a date is fully booked
     */
    public function isDateFullyBooked(Carbon $date): bool
    {
        return empty($this->getAvailableTimeSlots($date));
    }

    /**
     * Get booking statistics
     */
    public function getBookingStats(): array
    {
        $today = $this->today();
        $tomorrow = $today->copy()->addDay();

        return [
            'today' => [
                'total' => Booking::whereDate('appointment_date', $today)->count(),
                'confirmed' => Booking::whereDate('appointment_date', $today)
                    ->where('status', 'confirmed')
                    ->count()
            ],
            'tomorrow' => [
                'total' => Booking::whereDate('appointment_date', $tomorrow)->count(),
                'confirmed' => Booking::whereDate('appointment_date', $tomorrow)
                    ->where('status', 'confirmed')
                    ->count()
            ],
            'pending' => Booking::pending()->count(),
            'upcoming' => Booking::upcoming()->count()
        ];
    }
}
