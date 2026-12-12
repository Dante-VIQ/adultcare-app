<x-app-layout title="Privacy Policy | Amazing Palace Adult Family Home, Auburn WA" description="How Amazing Palace Adult Family Home collects, uses and protects information submitted through our website and booking forms.">
    <section class="relative hero-bg text-white py-24">
        <div class="absolute inset-0 bg-gradient-to-r from-purpleDeep to-purpleLight"></div>
        <div class="relative container mx-auto px-4 text-center">
            <h1 class="cormorant text-5xl md:text-6xl font-bold mb-6">Privacy Policy</h1>
            <div class="w-32 h-1 bg-gold mx-auto mb-8"></div>
            <p class="text-xl max-w-3xl mx-auto font-light">Last updated: December 12, 2026</p>
        </div>
    </section>

    <section class="py-16">
        <div class="container mx-auto px-4 max-w-3xl text-gray-700 leading-relaxed space-y-6">
            <h2 class="cormorant text-3xl font-bold text-navy">What we collect</h2>
            <p>When you book a visit, send a message or leave a testimonial we collect the details you enter: name, email, phone number, your relationship to the prospective resident, the appointment you choose, and any notes you add. Please do not include medical details in free-text fields unless necessary.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">How we use it</h2>
            <p>We use this information only to respond to you, schedule and manage visits, send confirmations and reminders, and run the home. We do not sell your information.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">Who sees it</h2>
            <p>Authorized staff can see booking and contact details. We use service providers to run the site (for example hosting and email delivery) and website analytics, who process data on our behalf. We may disclose information when the law requires it.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">Cookies and analytics</h2>
            <p>The site uses cookies needed for security and forms (such as a session cookie), and privacy-oriented analytics to understand which pages are useful.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">Retention and your choices</h2>
            <p>We keep booking and contact records only as long as needed for the purposes above. You can ask us to correct or delete your information by emailing <a href="mailto:{{ config('facility.email') }}" class="text-gold underline">{{ config('facility.email') }}</a>.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">Security</h2>
            <p>We use reasonable technical and organizational measures to protect your information, but no method of transmission or storage is completely secure.</p>

            <h2 class="cormorant text-3xl font-bold text-navy">Contact</h2>
            <p>{{ config('facility.name') }}, {{ config('facility.address_line') }}. Phone {{ config('facility.phone') }}. See also our <a href="{{ url('/terms') }}" class="text-gold underline">Terms of Use</a>.</p>
        </div>
    </section>

    <x-footer-card />
</x-app-layout>
