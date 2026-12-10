<x-booking-layout
    title="Booking Request Received | Amazing Palace Adult Family Home"
    description="Your appointment request with Amazing Palace Adult Family Home has been received."
    robots="noindex, nofollow"
    :canonical="url('/booking')"
    :schema="false">

    <section class="booking-hero-bg text-white py-24">
        <div class="container mx-auto px-4 text-center">
            <div class="w-20 h-20 bg-gold rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-check text-navy text-3xl"></i>
            </div>
            <h1 class="cormorant text-5xl md:text-6xl font-bold mb-6">Request Received</h1>
            <div class="w-32 h-1 bg-gold mx-auto mb-8"></div>
            <p class="text-2xl max-w-3xl mx-auto font-light">
                Thank you, {{ $booking->first_name }}. We'll contact you shortly to confirm your appointment.
            </p>
        </div>
    </section>

    <section class="py-20 booking-bg">
        <div class="container mx-auto px-4 max-w-3xl">
            <div class="bg-white rounded-2xl shadow-lg p-8 md:p-10">
                <div class="text-center mb-8">
                    <p class="text-gray-600 mb-1">Your booking reference</p>
                    <p class="text-3xl font-bold text-navy tracking-wider">{{ $booking->booking_number }}</p>
                </div>

                <div class="bg-light-blue rounded-xl p-6 mb-8 space-y-3">
                    <div class="flex items-start">
                        <i class="fas fa-clipboard-list text-gold mt-1 mr-3"></i>
                        <div>
                            <p class="text-sm text-gray-600">Appointment</p>
                            <p class="font-bold text-navy">{{ config('booking.type_labels.' . $booking->type, ucfirst($booking->type)) }}</p>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <i class="fas fa-calendar-alt text-gold mt-1 mr-3"></i>
                        <div>
                            <p class="text-sm text-gray-600">Date &amp; time</p>
                            <p class="font-bold text-navy">{{ $booking->formatted_date }} at {{ $booking->formatted_time }}</p>
                        </div>
                    </div>
                    @if ($booking->type !== 'virtual')
                        <div class="flex items-start">
                            <i class="fas fa-map-marker-alt text-gold mt-1 mr-3"></i>
                            <div>
                                <p class="text-sm text-gray-600">Location</p>
                                <p class="font-bold text-navy">{{ config('facility.address_line') }}</p>
                            </div>
                        </div>
                    @endif
                </div>

                <h2 class="cormorant text-2xl font-bold text-navy mb-4">What happens next</h2>
                <ul class="space-y-3 text-gray-700 mb-8">
                    <li class="flex items-start"><i class="fas fa-check text-gold mt-1 mr-3"></i> A confirmation email is on its way to <strong class="ml-1">{{ $booking->email }}</strong>.</li>
                    <li class="flex items-start"><i class="fas fa-check text-gold mt-1 mr-3"></i> Our team will review your request and contact you to confirm the details.</li>
                    <li class="flex items-start"><i class="fas fa-check text-gold mt-1 mr-3"></i> Need to change something? Call us at <a href="tel:{{ config('facility.phone_tel') }}" class="font-semibold text-navy ml-1">{{ config('facility.phone') }}</a>.</li>
                </ul>

                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="{{ url('/') }}" class="btn-gold px-8 py-4 rounded-full font-bold text-lg text-center transition-all duration-300 shadow-xl">
                        Return to Home
                    </a>
                    <a href="{{ route('booking.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-800 px-8 py-4 rounded-full font-bold text-lg text-center transition-all duration-300">
                        Book Another Visit
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-booking-layout>
