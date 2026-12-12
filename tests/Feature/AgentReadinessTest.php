<?php

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withHeaders;

it('serves the MCP server card', function () {
    getJson('/.well-known/mcp/server-card.json')
        ->assertOk()
        ->assertJsonPath('endpoint', url('/mcp'))
        ->assertJsonStructure(['name', 'version', 'capabilities']);
});

it('answers MCP initialize and lists read-only tools', function () {
    postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-06-18']])
        ->assertOk()->assertJsonPath('result.protocolVersion', '2025-06-18');

    $tools = postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'])->assertOk()->json('result.tools');
    expect(collect($tools)->pluck('name')->all())->toContain('check_availability', 'get_business_info');
});

it('returns 202 for notifications and errors for unknown methods', function () {
    postJson('/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'])->assertStatus(202);
    postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 3, 'method' => 'nope'])->assertJsonPath('error.code', -32601);
});

it('validates check_availability input', function () {
    postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 4, 'method' => 'tools/call', 'params' => ['name' => 'check_availability', 'arguments' => ['date' => 'tomorrow']]])
        ->assertJsonPath('result.isError', true);
});

it('serves markdown when asked and html otherwise, with Link headers', function () {
    withHeaders(['Accept' => 'text/markdown'])->get('/contact')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=utf-8');

    $html = get('/')->assertOk();
    expect($html->headers->get('Link'))->toContain('/llms.txt')->toContain('server-card.json');
    expect($html->headers->get('Vary'))->toContain('Accept');
});

it('has one h1, a canonical link and complete LocalBusiness schema on the home page', function () {
    $body = get('/')->getContent();
    expect(substr_count($body, '<h1'))->toBe(1);
    expect($body)->toContain('rel="canonical"')->toContain('"telephone"')->toContain('"streetAddress"');
});

it('publishes terms and privacy and content signals', function () {
    get('/terms')->assertOk();
    get('/privacy')->assertOk();
    expect(file_get_contents(public_path('robots.txt')))->toContain('Content-Signal:');
    get('/llms.txt')->assertOk()->assertSee('text/markdown', false);
});
