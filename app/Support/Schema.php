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

        // Official profiles (only when configured - never invent URLs)
        $sameAs = array_values(array_filter((array) config('agent.same_as')));
        if ($sameAs) {
            $schema['sameAs'] = $sameAs;
        }
        if ($map = config('agent.map_url')) {
            $schema['hasMap'] = $map;
        }
        $schema['contactPoint'] = [
            '@type' => 'ContactPoint',
            'contactType' => 'customer service',
            'telephone' => config('facility.phone_tel'),
            'email' => config('facility.email'),
            'areaServed' => 'US',
            'availableLanguage' => 'English',
        ];

        return array_replace($schema, $overrides);
    }

    /** Page types for the public pages: path => [schema.org type, breadcrumb label] */
    private const PAGES = [
        'all-services' => ['CollectionPage', 'Care Services'],
        'all-about' => ['AboutPage', 'About Us'],
        'facility' => ['WebPage', 'Our Facility'],
        'careteam' => ['CollectionPage', 'Care Team'],
        'gallery' => ['ImageGallery', 'Gallery'],
        'contact' => ['ContactPage', 'Contact'],
        'terms' => ['WebPage', 'Terms of Use'],
        'privacy' => ['WebPage', 'Privacy Policy'],
    ];

    /**
     * Schema blocks for an inner public page: the page itself, breadcrumbs, the business, and
     * (on the services page) the list of services. Returns [] for pages that publish their own.
     */
    public static function forPage(string $path, string $name, string $description): array
    {
        $path = trim($path, '/');
        if (! isset(self::PAGES[$path])) {
            return [];
        }
        [$type, $crumb] = self::PAGES[$path];
        $url = url($path);

        $blocks = [
            [
                '@context' => 'https://schema.org',
                '@type' => $type,
                '@id' => $url . '#webpage',
                'url' => $url,
                'name' => $name,
                'description' => $description,
                'inLanguage' => 'en-US',
                'isPartOf' => ['@id' => url('/') . '#website'],
                'about' => ['@id' => url('/') . '#organization'],
            ],
            self::breadcrumbs([['Home', url('/')], [$crumb, $url]]),
            self::localBusiness(),
            self::webSite(),
        ];

        if ($path === 'all-services' && ($list = self::servicesList())) {
            $blocks[] = $list;
        }

        return $blocks;
    }

    /** ItemList of the care services stored in the database (empty array when there are none). */
    public static function servicesList(): array
    {
        try {
            $items = \App\Models\Service::query()->get(['title', 'description'])->map(fn ($s) => [
                'name' => trim(strip_tags((string) $s->title)),
                'description' => mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) $s->description))), 0, 300),
            ])->filter(fn ($s) => $s['name'] !== '')->values();
        } catch (\Throwable) {
            return [];
        }

        if ($items->isEmpty()) {
            return [];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'Care services at ' . config('facility.name'),
            'itemListElement' => $items->map(fn ($s, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'item' => array_filter([
                    '@type' => 'Service',
                    'name' => $s['name'],
                    'description' => $s['description'],
                    'serviceType' => 'Adult family home care',
                    'provider' => ['@id' => url('/') . '#organization'],
                    'areaServed' => ['@type' => 'City', 'name' => config('facility.city') . ', ' . config('facility.region')],
                ]),
            ])->all(),
        ];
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
