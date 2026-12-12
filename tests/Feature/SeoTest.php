<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves a valid dynamic sitemap with canonical public URLs', function () {
    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect(simplexml_load_string($xml))->not->toBeFalse();
    expect($xml)
        ->toContain('https://amazingpalace.com/booking')
        ->toContain('https://amazingpalace.com/all-services')
        ->not->toContain('rideaidellc')
        ->not->toContain('/service-area')
        ->not->toContain('/booking/confirm');
});

it('serves llms.txt built from the facility config', function () {
    $this->get('/llms.txt')
        ->assertOk()
        ->assertSee(config('facility.phone'))
        ->assertSee(url('/booking'));
});

it('keeps private booking URLs out of search engines', function () {
    $robots = file_get_contents(public_path('robots.txt'));

    expect($robots)->toContain('Disallow: /booking/confirm/')->toContain('llms.txt');
});

it('gives each public page its own canonical URL, title and description', function (string $uri) {
    $html = $this->get($uri)->assertOk()->getContent();

    expect($html)->toContain('<link rel="canonical" href="' . url($uri === '/' ? '/' : $uri) . '"');
    expect(substr_count($html, 'rel="canonical"'))->toBe(1);
    expect($html)->toMatch('/<meta name="description" content="[^"]{50,}"/');
})->with(['/', '/all-services', '/all-about', '/contact', '/facility', '/careteam', '/gallery', '/booking']);

it('describes the business with complete LocalBusiness structured data', function () {
    $html = $this->get('/')->getContent();

    expect($html)
        ->toContain('"@type": "LocalBusiness"')
        ->toContain('"streetAddress"')
        ->toContain('"telephone"')
        ->toContain('"ReserveAction"');
});

it('uses an Auburn title on the booking page and ships the social preview images it references', function () {
    $this->get('/booking')->assertSee('Auburn, WA', false)->assertDontSee('Seattle', false);

    expect(file_exists(public_path('images/og-image.jpg')))->toBeTrue();
    expect(file_exists(public_path('images/twitter-card.jpg')))->toBeTrue();
});
