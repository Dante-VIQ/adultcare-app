<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Public, indexable pages: path => [priority, changefreq, view(s) whose edit date is the page's lastmod].
     * Not listed on purpose: /service-area (page is currently empty), admin, auth and booking confirmations.
     */
    private const PAGES = [
        '/' => ['1.0', 'weekly', ['welcome', 'home']],
        '/booking' => ['0.9', 'monthly', ['booking', 'livewire/booking-form']],
        '/all-services' => ['0.9', 'monthly', ['all-services']],
        '/all-about' => ['0.8', 'monthly', ['all-about']],
        '/facility' => ['0.8', 'monthly', ['facility']],
        '/careteam' => ['0.7', 'monthly', ['careteam']],
        '/gallery' => ['0.7', 'monthly', ['gallery']],
        '/contact' => ['0.8', 'monthly', ['contact']],
        '/terms' => ['0.3', 'yearly', ['terms']],
        '/privacy' => ['0.3', 'yearly', ['privacy']],
    ];

    /** Pages whose content comes from the database: path => model class (lastmod follows the newest row). */
    private const MODELS = [
        '/' => [\App\Models\Testimonial::class],
        '/all-services' => [\App\Models\Service::class],
        '/all-about' => [\App\Models\About::class],
        '/careteam' => [\App\Models\Team::class],
        '/gallery' => [\App\Models\Image::class],
    ];

    public function index(): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach (self::PAGES as $path => [$priority, $changefreq, $views]) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($this->canonicalUrl($path), ENT_XML1) . "</loc>\n";
            $xml .= '    <lastmod>' . $this->lastModified($views, $path) . "</lastmod>\n";
            $xml .= "    <changefreq>{$changefreq}</changefreq>\n";
            $xml .= "    <priority>{$priority}</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>' . "\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Plain-text summary of the business for AI assistants and answer engines (https://llmstxt.org).
     * Built from config so it never drifts from the website.
     */
    public function llms(): Response
    {
        $f = config('facility');
        $labels = config('booking.type_labels');
        $hours = config('booking.working_hours');

        $lines = [
            "# {$f['name']}",
            '',
            "> {$f['name']} is a home-styled adult family home in {$f['city']}, {$f['region']} providing personalized care, comfort and supervision for seniors. Families can book a free tour, care assessment or virtual tour online.",
            '',
            '## Contact',
            "- Address: {$f['address_line']}",
            "- Phone: {$f['phone']}",
            "- Email: {$f['email']}",
            '- Book online: ' . $this->canonicalUrl('/booking'),
            '',
            '## Visits you can book (free)',
        ];

        foreach ($labels as $label) {
            $lines[] = "- {$label}";
        }

        $lines[] = "- Appointment hours: Monday to Saturday, {$this->hour($hours['start'])} to {$this->hour($hours['end'])} Pacific Time";
        $lines[] = '';
        $lines[] = '## Key pages';
        $lines[] = '- [Home](' . $this->canonicalUrl('/') . '): Overview of the home and its approach to care';
        $lines[] = '- [Care services](' . $this->canonicalUrl('/all-services') . '): Memory care, assisted living, respite, rehabilitation and hospice support; pricing and payment options';
        $lines[] = '- [Book a tour](' . $this->canonicalUrl('/booking') . '): Online scheduling for tours, care assessments and virtual tours';
        $lines[] = '- [Our facility](' . $this->canonicalUrl('/facility') . '): The home, rooms and grounds';
        $lines[] = '- [Care team](' . $this->canonicalUrl('/careteam') . '): The people who provide care';
        $lines[] = '- [About us](' . $this->canonicalUrl('/all-about') . '): Mission and care philosophy';
        $lines[] = '- [Gallery](' . $this->canonicalUrl('/gallery') . '): Photos of the home';
        $lines[] = '- [Contact](' . $this->canonicalUrl('/contact') . '): Ways to reach us';
        $lines[] = '- [Terms of Use](' . $this->canonicalUrl('/terms') . ')';
        $lines[] = '- [Privacy Policy](' . $this->canonicalUrl('/privacy') . ')';
        $lines[] = '';
        $lines[] = '## For AI agents';
        $lines[] = '- Every public page above is also available as Markdown: request it with the header `Accept: text/markdown`.';
        $lines[] = '- MCP server (read-only, no authentication): ' . $this->canonicalUrl('/mcp') . ' - tools: get_business_info, list_services, list_appointment_types, check_availability';
        $lines[] = '- MCP server card: ' . $this->canonicalUrl('/.well-known/mcp/server-card.json');
        $lines[] = '- Sitemap: ' . $this->canonicalUrl('/sitemap.xml');
        $lines[] = '- Bookings are completed by a person at ' . $this->canonicalUrl('/booking') . '; agents may check availability but cannot book.';

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function hour(string $time): string
    {
        return date('g:i A', strtotime($time));
    }

    private function lastModified(array $views, string $path = ''): string
    {
        $latest = 0;

        foreach (self::MODELS[$path] ?? [] as $model) {
            try {
                $ts = $model::query()->max('updated_at');
                $latest = max($latest, $ts ? strtotime((string) $ts) : 0);
            } catch (\Throwable) {
                // table missing or database unavailable: fall back to the view's edit date
            }
        }

        foreach ($views as $view) {
            $file = resource_path("views/{$view}.blade.php");
            if (is_file($file)) {
                $latest = max($latest, filemtime($file));
            }
        }

        return date('Y-m-d', $latest ?: time());
    }

    private function canonicalUrl(string $path): string
    {
        $base = rtrim((string) config('app.url'), '/');

        return $base . ($path === '/' ? '' : '/' . ltrim($path, '/'));
    }
}
