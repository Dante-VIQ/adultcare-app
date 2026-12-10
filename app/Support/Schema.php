<?php

namespace App\Support;

/**
 * Builds schema.org JSON-LD for the home so every page describes the business the same way
 * (name, address, phone) - consistency is what search engines and AI assistants look for.
 */
class Schema
{
    public static function localBusiness(array $overrides = []): array
    {
        $labels = config('booking.type_labels');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => url('/') . '#organization',
            'name' => config('facility.name'),
            'alternateName' => 'Amazing Palace',
            'url' => url('/'),
            'description' => 'Amazing Palace is a home-styled adult family home in Auburn, Washington, offering personalized care, comfort and supervision in a safe, welcoming setting.',
            'image' => asset('images/og-image.jpg'),
            'logo' => asset('images/logo0.png'),
            'telephone' => config('facility.phone_tel'),
            'email' => config('facility.email'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => config('facility.street'),
                'addressLocality' => config('facility.city'),
                'addressRegion' => config('facility.region'),
                'postalCode' => config('facility.postal_code'),
                'addressCountry' => config('facility.country'),
            ],
            'areaServed' => [
                '@type' => 'Place',
                'name' => config('facility.city') . ', Washington',
            ],
            'potentialAction' => [
                '@type' => 'ReserveAction',
                'name' => 'Book a tour',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => url('/booking'),
                    'actionPlatform' => [
                        'http://schema.org/DesktopWebPlatform',
                        'http://schema.org/MobileWebPlatform',
                    ],
                ],
                'result' => ['@type' => 'Reservation', 'name' => 'Tour or care assessment appointment'],
            ],
            'hasOfferCatalog' => [
                '@type' => 'OfferCatalog',
                'name' => 'Visits and appointments',
                'itemListElement' => collect($labels)->map(fn ($label) => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'USD',
                    'itemOffered' => ['@type' => 'Service', 'name' => $label],
                ])->values()->all(),
            ],
        ];

        return array_replace($schema, $overrides);
    }

    public static function webSite(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => url('/') . '#website',
            'name' => config('facility.name'),
            'url' => url('/'),
            'publisher' => ['@id' => url('/') . '#organization'],
            'inLanguage' => 'en-US',
        ];
    }

    public static function breadcrumbs(array $trail): array
    {
        $items = [];
        foreach (array_values($trail) as $i => [$name, $url]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $url];
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    public static function json(array $schema): string
    {
        return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_HEX_TAG);
    }
}
