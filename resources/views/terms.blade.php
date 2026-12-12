<x-app-layout title="Terms of Use | Amazing Palace Adult Family Home, Auburn WA" description="Terms of use for the Amazing Palace Adult Family Home website and online booking in Auburn, WA.">
    <section class="relative hero-bg text-white py-24">
        <div class="absolute inset-0 bg-gradient-to-r from-purpleDeep to-purpleLight"></div>
        <div class="relative container mx-auto px-4 text-center">
            <h1 class="cormorant text-5xl md:text-6xl font-bold mb-6">Terms of Use</h1>
            <div class="w-32 h-1 bg-gold mx-auto mb-8"></div>
            <p class="text-xl max-w-3xl mx-auto font-light">Last updated: December 12, 2026</p>
        </div>
    </section>

    <section class="py-16">
        <div class="container mx-auto px-4 max-w-3xl text-gray-700 leading-relaxed space-y-6">
            <h2 class="cormorant text-3xl font-bold text-navy">Using this website</h2>
            <p>This website is operated by {{ config('facility.name') }} ({{ config('facility.address_line') }}). By using it you agree to these terms. If you do not agree, please do not use the site.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">Information is general</h2>
            <p>The content on this site describes our home and services in general terms. It is not medical, legal or financial advice, and it is not an offer of admission. Whether we can care for a particular person is decided after a care assessment. Descriptions, availability and pricing may change; please contact us for current details.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">Booking tours and assessments</h2>
            <p>Appointments requested through the booking page are requests until we confirm them. Visits are free of charge. Please give accurate contact details so we can reach you, and let us know as early as possible if you need to cancel or reschedule using the link in your confirmation email, or by calling {{ config('facility.phone') }}.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">Acceptable use</h2>
            <p>Please do not misuse the site: no attempts to disrupt it, gain unauthorized access, submit false or abusive requests, or copy it in bulk in ways that harm the service. Automated assistants may read the public pages and use the read-only tools described in <a href="{{ url('/llms.txt') }}" class="text-gold underline">llms.txt</a>.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">Content and links</h2>
            <p>Text, photos and logos on this site belong to {{ config('facility.name') }} or are used with permission. Third-party links are provided for convenience and we are not responsible for their content.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">Limitation of liability</h2>
            <p>The site is provided "as is". To the extent permitted by law, we are not liable for losses arising from use of, or inability to use, this website.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">Changes and contact</h2>
            <p>We may update these terms; the date above shows the latest revision. Questions? Email <a href="mailto:{{ config('facility.email') }}" class="text-gold underline">{{ config('facility.email') }}</a> or call {{ config('facility.phone') }}. See also our <a href="{{ url('/privacy') }}" class="text-gold underline">Privacy Policy</a>.</p>
        </div>
    </section>

    <x-footer-card />
</x-app-layout>
