<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Minimal, read-only Model Context Protocol server (JSON-RPC 2.0 over HTTP POST, "Streamable HTTP"
 * transport without streaming). It lets AI agents look up facts about the home and check open
 * appointment times. It deliberately cannot create bookings: a person finishes that at /booking.
 */
class McpController extends Controller
{
    private const PROTOCOLS = ['2025-06-18', '2025-03-26', '2024-11-05'];

    public function __construct(private BookingService $bookings)
    {
    }

    public function serverCard(): JsonResponse
    {
        $f = config('facility');

        return response()->json([
            'name' => config('agent.server_name'),
            'version' => config('agent.version'),
            'description' => "Read-only tools for {$f['name']} in {$f['city']}, {$f['region']}: business details, care services, bookable visit types and live appointment availability.",
            'endpoint' => url('/mcp'),
            'serverInfo' => ['name' => config('agent.server_name'), 'version' => config('agent.version')],
            'protocolVersion' => self::PROTOCOLS[0],
            'transport' => ['type' => 'streamable-http', 'endpoint' => url('/mcp')],
            'capabilities' => ['tools' => ['listChanged' => false]],
            'authentication' => ['required' => false],
            'documentation' => url('/llms.txt'),
        ], 200, [
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    public function handle(Request $request)
    {
        if (! $this->originAllowed($request)) {
            return response()->json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32000, 'message' => 'Origin not allowed']], 403);
        }

        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload) || $payload === []) {
            return $this->json($this->error(null, -32700, 'Parse error'), 400);
        }

        // Batch or single
        $isBatch = array_is_list($payload);
        $messages = $isBatch ? $payload : [$payload];
        $responses = [];

        foreach ($messages as $message) {
            $reply = is_array($message) ? $this->dispatch($message) : $this->error(null, -32600, 'Invalid Request');
            if ($reply !== null) {
                $responses[] = $reply;
            }
        }

        if ($responses === []) {
            return response('', 202); // only notifications / responses were sent
        }

        return $this->json($isBatch ? $responses : $responses[0]);
    }

    public function notAllowed(): Response
    {
        return response('This endpoint speaks JSON-RPC over POST. See /.well-known/mcp/server-card.json', 405, ['Allow' => 'POST, OPTIONS']);
    }

    public function options(): Response
    {
        return response('', 204, [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Accept, Mcp-Session-Id, MCP-Protocol-Version',
            'Access-Control-Max-Age' => '86400',
        ]);
    }

    private function dispatch(array $m): ?array
    {
        $id = $m['id'] ?? null;
        $method = $m['method'] ?? null;

        if (($m['jsonrpc'] ?? null) !== '2.0' || ! is_string($method)) {
            // A response object (has result/error, no method) from a client is ignored.
            return isset($m['result']) || isset($m['error']) ? null : $this->error($id, -32600, 'Invalid Request');
        }

        // Notifications have no id and get no reply.
        if (! array_key_exists('id', $m)) {
            return null;
        }

        $params = is_array($m['params'] ?? null) ? $m['params'] : [];

        try {
            return match ($method) {
                'initialize' => $this->ok($id, [
                    'protocolVersion' => in_array($params['protocolVersion'] ?? null, self::PROTOCOLS, true) ? $params['protocolVersion'] : self::PROTOCOLS[0],
                    'capabilities' => ['tools' => ['listChanged' => false]],
                    'serverInfo' => ['name' => config('agent.server_name'), 'title' => config('facility.name'), 'version' => config('agent.version')],
                    'instructions' => 'Read-only information about ' . config('facility.name') . '. To book a tour or assessment, send the person to ' . url('/booking') . ' - bookings are completed by a human there.',
                ]),
                'ping' => $this->ok($id, (object) []),
                'tools/list' => $this->ok($id, ['tools' => $this->tools()]),
                'tools/call' => $this->callTool($id, $params),
                default => $this->error($id, -32601, 'Method not found'),
            };
        } catch (Throwable $e) {
            report($e);

            return $this->error($id, -32603, 'Internal error');
        }
    }

    private function callTool(mixed $id, array $params): array
    {
        $name = $params['name'] ?? '';
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        $data = match ($name) {
            'get_business_info' => $this->businessInfo(),
            'list_services' => $this->services(),
            'list_appointment_types' => $this->appointmentTypes(),
            'check_availability' => $this->availability($args),
            default => null,
        };

        if ($data === null) {
            return $this->error($id, -32602, "Unknown tool: {$name}");
        }

        $isError = isset($data['error']);

        return $this->ok($id, [
            'content' => [['type' => 'text', 'text' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)]],
            'structuredContent' => $data,
            'isError' => $isError,
        ]);
    }

    /** Tool catalogue. Kept in one place; /resources/js/webmcp.js mirrors the same names for in-browser agents. */
    public function tools(): array
    {
        $readOnly = ['readOnlyHint' => true, 'openWorldHint' => false];
        $types = array_keys(config('booking.type_labels'));

        return [
            [
                'name' => 'get_business_info',
                'description' => 'Name, address, phone, email, website, appointment hours and booking link of the adult family home.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false],
                'annotations' => $readOnly + ['title' => 'Business information'],
            ],
            [
                'name' => 'list_services',
                'description' => 'Care services offered by the home (for example memory care, respite and assisted living) with short descriptions.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false],
                'annotations' => $readOnly + ['title' => 'Care services'],
            ],
            [
                'name' => 'list_appointment_types',
                'description' => 'Free visits a family can book (facility tour, care assessment, virtual tour) with their durations.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false],
                'annotations' => $readOnly + ['title' => 'Appointment types'],
            ],
            [
                'name' => 'check_availability',
                'description' => 'List open appointment times on a given date (facility timezone), optionally for one appointment type. This does not book anything: families finish booking at ' . url('/booking') . '.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => ['type' => 'string', 'format' => 'date', 'description' => 'Date as YYYY-MM-DD'],
                        'type' => ['type' => 'string', 'enum' => $types, 'description' => 'Optional appointment type'],
                    ],
                    'required' => ['date'],
                    'additionalProperties' => false,
                ],
                'annotations' => $readOnly + ['title' => 'Check availability'],
            ],
        ];
    }

    private function businessInfo(): array
    {
        $f = config('facility');
        $h = config('booking.working_hours');

        return [
            'name' => $f['name'],
            'address' => $f['address_line'],
            'phone' => $f['phone'],
            'email' => $f['email'],
            'website' => url('/'),
            'booking_url' => url('/booking'),
            'appointment_hours' => 'Monday to Saturday, ' . date('g:i A', strtotime($h['start'])) . ' to ' . date('g:i A', strtotime($h['end'])) . ' (' . config('booking.timezone') . ')',
            'summary' => 'Home-styled adult family home in ' . $f['city'] . ', ' . $f['region'] . ' providing personalized care, comfort and supervision for seniors.',
        ];
    }

    private function services(): array
    {
        try {
            $items = \App\Models\Service::query()->get(['title', 'description'])->map(fn ($s) => [
                'name' => trim(strip_tags((string) $s->title)),
                'description' => mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) $s->description))), 0, 400),
            ])->filter(fn ($s) => $s['name'] !== '')->values()->all();
        } catch (Throwable) {
            $items = [];
        }

        return ['services' => $items, 'details_url' => url('/all-services')];
    }

    private function appointmentTypes(): array
    {
        $durations = ['tour' => 60, 'assessment' => 90, 'virtual' => 45];
        $out = [];
        foreach (config('booking.type_labels') as $key => $label) {
            $out[] = ['type' => $key, 'label' => $label, 'duration_minutes' => $durations[$key] ?? null, 'cost' => 'free'];
        }

        return ['appointment_types' => $out, 'booking_url' => url('/booking')];
    }

    private function availability(array $args): array
    {
        $date = $args['date'] ?? null;
        $type = $args['type'] ?? null;

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            return ['error' => 'date must be a valid YYYY-MM-DD date'];
        }
        if ($type !== null && ! array_key_exists($type, config('booking.type_labels'))) {
            return ['error' => 'type must be one of: ' . implode(', ', array_keys(config('booking.type_labels')))];
        }

        $day = Carbon::createFromFormat('Y-m-d', $date, config('booking.timezone'))->startOfDay();
        $slots = $this->bookings->getAvailableTimeSlots($day, $type);

        return [
            'date' => $date,
            'timezone' => config('booking.timezone'),
            'available_slots' => array_map(fn ($s) => ['time' => $s['time'], 'display' => $s['display'], 'type' => $s['type'], 'duration_minutes' => $s['duration']], $slots),
            'booking_url' => url('/booking'),
        ];
    }

    private function originAllowed(Request $request): bool
    {
        // Non-browser agents send no Origin. Browsers must come from this site (DNS-rebinding protection per MCP spec).
        $origin = $request->headers->get('Origin');
        if ($origin === null || $origin === '') {
            return true;
        }

        return parse_url($origin, PHP_URL_HOST) === $request->getHost();
    }

    private function ok(mixed $id, mixed $result): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    }

    private function error(mixed $id, int $code, string $message): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
    }

    private function json(array $body, int $status = 200): JsonResponse
    {
        return response()->json($body, $status, ['Access-Control-Allow-Origin' => '*'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
