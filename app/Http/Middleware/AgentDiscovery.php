<?php

namespace App\Http\Middleware;

use App\Support\HtmlToMarkdown;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes public pages easy for AI agents to find and read:
 *  - `Accept: text/markdown` returns a Markdown rendering of the page (content negotiation)
 *  - public HTML pages advertise llms.txt, the sitemap, the Markdown alternate and the MCP server card
 *    through RFC 8288 `Link` headers.
 */
class AgentDiscovery
{
    /** Paths that are public, indexable content (everything else - admin, auth, booking confirmations - is untouched). */
    public const PATHS = ['/', 'booking', 'all-services', 'all-about', 'facility', 'careteam', 'gallery', 'contact', 'terms', 'privacy'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->isPublicPage($request, $response)) {
            return $response;
        }

        $response->headers->set('Vary', $this->mergeVary($response->headers->get('Vary'), 'Accept'));

        if ($this->prefersMarkdown($request)) {
            $markdown = (new HtmlToMarkdown())->convert((string) $response->getContent(), $request->getSchemeAndHttpHost());
            if ($markdown !== '') {
                $title = $this->title((string) $response->getContent());
                if ($title !== '' && ! str_starts_with($markdown, '# ')) {
                    $markdown = "# {$title}\n\n" . $markdown;
                }
                $markdown .= $this->footer();

                $md = response($request->isMethod('HEAD') ? '' : $markdown, 200, [
                    'Content-Type' => 'text/markdown; charset=utf-8',
                    'Vary' => 'Accept',
                    'X-Markdown-Tokens' => (string) (int) ceil(mb_strlen($markdown) / 4),
                    'Content-Signal' => 'search=yes, ai-input=yes, ai-train=no',
                    'Cache-Control' => 'public, max-age=300',
                ]);
                $md->headers->set('Link', $this->links($request), false);

                return $md;
            }
        }

        $response->headers->set('Link', $this->links($request), false);

        return $response;
    }

    private function isPublicPage(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return false;
        }
        if ($response->getStatusCode() !== 200 || str_contains((string) $response->headers->get('Content-Type'), 'html') === false) {
            return false;
        }
        if ($request->query->count() > 0 || $request->hasHeader('X-Livewire')) {
            return false;
        }

        $path = $request->path(); // '/' for home, otherwise no leading slash

        return in_array($path, self::PATHS, true);
    }

    /** True when text/markdown is explicitly requested with a q-value at least as high as text/html. */
    public function prefersMarkdown(Request $request): bool
    {
        $accept = (string) $request->header('Accept', '');
        if (stripos($accept, 'markdown') === false) {
            return false;
        }

        $markdownQ = null;
        $htmlQ = 0.0;
        foreach (explode(',', $accept) as $part) {
            $bits = array_map('trim', explode(';', $part));
            $type = strtolower(array_shift($bits));
            $q = 1.0;
            foreach ($bits as $bit) {
                if (preg_match('/^q=([0-9.]+)$/i', $bit, $m)) {
                    $q = (float) $m[1];
                }
            }
            if ($type === 'text/markdown') {
                $markdownQ = max($markdownQ ?? 0.0, $q);
            } elseif ($type === 'text/html' || $type === 'application/xhtml+xml') {
                $htmlQ = max($htmlQ, $q);
            }
        }

        return $markdownQ !== null && $markdownQ > 0 && $markdownQ >= $htmlQ;
    }

    private function links(Request $request): array
    {
        $links = [
            '</llms.txt>; rel="describedby"; type="text/plain"',
            '</sitemap.xml>; rel="sitemap"; type="application/xml"',
            '</.well-known/mcp/server-card.json>; rel="describedby"; type="application/json"; title="MCP server card"',
        ];
        $links[] = '<' . $request->url() . '>; rel="alternate"; type="text/markdown"';

        return [implode(', ', $links)];
    }

    private function footer(): string
    {
        $f = config('facility');

        return "\n---\n\n"
            . "**{$f['name']}** · {$f['address_line']} · {$f['phone']} · {$f['email']}\n\n"
            . 'Book a free tour or care assessment: ' . url('/booking') . "\n";
    }

    private function title(string $html): string
    {
        return preg_match('~<title>(.*?)</title>~is', $html, $m) ? trim(html_entity_decode($m[1])) : '';
    }

    private function mergeVary(?string $existing, string $add): string
    {
        $parts = array_filter(array_map('trim', explode(',', (string) $existing)));
        foreach ($parts as $p) {
            if (strcasecmp($p, $add) === 0 || $p === '*') {
                return implode(', ', $parts);
            }
        }
        $parts[] = $add;

        return implode(', ', $parts);
    }
}
