<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function staff(string $role, bool $verified = true): User
{
    Role::findOrCreate($role, 'web');
    $user = User::factory()->create(['email_verified_at' => $verified ? now() : null]);
    $user->assignRole($role);

    return $user;
}

it('sends security headers and a CSP on public pages', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $csp = $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'self'")
        ->toContain("base-uri 'self'")
        ->toContain('report-uri /csp-report');
});

it('can run the CSP in report-only mode', function () {
    config(['security.csp.report_only' => true]);

    $response = $this->get('/');

    expect($response->headers->has('Content-Security-Policy-Report-Only'))->toBeTrue();
    expect($response->headers->has('Content-Security-Policy'))->toBeFalse();
});

it('does not cache booking confirmations or signed-in pages', function () {
    $response = $this->actingAs(User::factory()->create())->get('/profile');

    expect(strtolower((string) $response->headers->get('Cache-Control')))
        ->toContain('no-store')
        ->toContain('private');
});

it('accepts CSP violation reports without a CSRF token', function () {
    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], '{"csp-report":{}}')
        ->assertNoContent();
});

it('keeps public registration closed by default', function () {
    config(['access.registration_enabled' => false]);

    $this->get('/register')->assertNotFound();
});

it('keeps the staff area closed to ordinary and unverified users', function () {
    $this->get('/analysis')->assertRedirect('/login');

    $this->actingAs(staff('user'))->get('/analysis')->assertForbidden();
    $this->actingAs(staff('master', verified: false))->get('/analysis')->assertRedirect(route('verification.notice'));
});

it('does not let a master promote themselves or create engineers', function () {
    $master = staff('master');
    Role::findOrCreate('engineer', 'web');
    $other = staff('user');

    // Self-promotion
    $this->actingAs($master)->post(route('admin.roles.update', $master), ['role' => 'engineer'])->assertForbidden();
    // Granting a privileged role to someone else
    $this->actingAs($master)->post(route('admin.roles.update', $other), ['role' => 'engineer'])->assertForbidden();
    // Roles that do not exist
    $this->actingAs($master)->post(route('admin.roles.update', $other), ['role' => 'nonsense'])->assertSessionHasErrors('role');

    expect($master->fresh()->hasRole('engineer'))->toBeFalse();
    expect($other->fresh()->hasRole('engineer'))->toBeFalse();
});

it('lets an engineer assign ordinary roles to other users', function () {
    $engineer = staff('engineer');
    $other = staff('user');
    Role::findOrCreate('master', 'web');

    $this->actingAs($engineer)->post(route('admin.roles.update', $other), ['role' => 'master'])->assertRedirect();

    expect($other->fresh()->hasRole('master'))->toBeTrue();
});

it('rate limits the public appointment form', function () {
    foreach (range(1, 3) as $i) {
        $this->post('/appointments', ['email' => 'a@example.test', 'message' => 'hello there'])->assertStatus(302);
    }

    $this->post('/appointments', ['email' => 'a@example.test', 'message' => 'hello there'])->assertStatus(429);
});

it('never serves employee documents to anonymous visitors', function () {
    $this->get('/admin/employee-documents/1')->assertRedirect('/login');
});

it('no longer ships a personal email address as a hard-coded fallback', function () {
    expect(file_get_contents(app_path('Http/Controllers/AppointmentController.php')))->not->toContain('damalide20');
});
