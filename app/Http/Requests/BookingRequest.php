<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Carbon\Carbon;
use Illuminate\Validation\Rule;

class BookingRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }
    
    public function rules()
    {
        $today = Carbon::now(config('booking.timezone', 'America/Los_Angeles'))->toDateString();
        $lastDay = Carbon::now(config('booking.timezone', 'America/Los_Angeles'))
            ->addDays((int) config('booking.limits.max_days_advance', 90))->toDateString();

        return [
            'type' => 'required|in:tour,assessment,virtual',
            'appointment_date' => "required|date|after_or_equal:{$today}|before_or_equal:{$lastDay}",
            'appointment_time' => 'required|date_format:H:i',
            'first_name' => 'required|string|max:50',
            'last_name' => 'required|string|max:50',
            'email' => 'required|email|max:100',
            'phone' => 'required|string|min:7|max:20',
            'consent' => 'accepted',
            'relationship' => 'required|in:spouse,child,sibling,other-relative,friend,self,professional',
            'resident_name' => 'nullable|string|max:100',
            'attendees' => 'required|integer|min:1|max:5',
            'special_requests' => 'nullable|string|max:1000',
        ];
    }
    
    public function messages()
    {
        return [
            'appointment_date.after_or_equal' => 'Please select a future date.',
            'appointment_date.before_or_equal' => 'Please choose a date within the next 90 days.',
            'appointment_time.date_format' => 'Please choose one of the available times.',
            'phone.min' => 'Please enter a valid phone number.',
            'consent.accepted' => 'Please confirm your consent so we can contact you about your appointment.',
            'attendees.max' => 'Maximum of 5 attendees allowed per tour.',
        ];
    }

    public function prepareForValidation()
    {
        // Format phone number if needed
        if ($this->has('phone')) {
            $this->merge([
                'phone' => preg_replace('/[^0-9]/', '', $this->phone)
            ]);
        }
    }
}
