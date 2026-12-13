<?php

use App\Models\UsageEvent;

beforeEach(function () {
    config(['ports.data_path' => base_path('tests/Fixtures/catalog')]);
});

test('api, mcp and packages.json requests are logged with their endpoint, client and status', function () {
    $this->getJson(route('api.resolve', ['package' => 'acme/popular', 'language' => 'rust']), ['User-Agent' => 'curl/8.5'])->assertOk();
    $this->getJson(route('api.packages.show', ['vendor' => 'acme', 'package' => 'missing']))->assertNotFound();
    $this->postJson('/mcp', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
        'params' => ['name' => 'find_equivalent', 'arguments' => ['package' => 'acme/popular', 'language' => 'go']],
    ], ['User-Agent' => 'claude-code/2.1'])->assertOk();
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'])->assertOk();
    $this->get(route('ports.json'))->assertOk();

    expect(UsageEvent::orderBy('id')->get(['channel', 'name', 'client', 'status'])->toArray())->toBe([
        ['channel' => 'api', 'name' => 'api.resolve', 'client' => 'curl/8.5', 'status' => 200],
        ['channel' => 'api', 'name' => 'api.packages.show', 'client' => 'Symfony', 'status' => 404],
        ['channel' => 'mcp', 'name' => 'find_equivalent', 'client' => 'claude-code/2.1', 'status' => 200],
        ['channel' => 'mcp', 'name' => 'tools/list', 'client' => 'Symfony', 'status' => 200],
        ['channel' => 'json', 'name' => 'ports.json', 'client' => 'Symfony', 'status' => 200],
    ]);
});

test('browser pages are left to fathom and not logged', function () {
    $this->get(route('directory.index'))->assertOk();

    expect(UsageEvent::count())->toBe(0);
});

test('the report counts requests per channel, endpoint and client within the window', function () {
    UsageEvent::create(['channel' => 'mcp', 'name' => 'find_equivalent', 'client' => 'claude-code/2.1', 'status' => 200]);
    UsageEvent::create(['channel' => 'mcp', 'name' => 'find_equivalent', 'client' => 'claude-code/2.1', 'status' => 500]);
    UsageEvent::create(['channel' => 'api', 'name' => 'api.search', 'client' => 'curl/8.5', 'status' => 200]);
    UsageEvent::create(['channel' => 'api', 'name' => 'api.search', 'client' => 'old', 'status' => 200])
        ->forceFill(['created_at' => now()->subDays(2)])->save();

    $this->artisan('usage:report')
        ->expectsTable(['Channel', 'Requests', 'Errors (4xx/5xx)'], [['mcp', 2, 1], ['api', 1, 0]])
        ->expectsTable(['Channel', 'Endpoint or MCP tool', 'Requests'], [['mcp', 'find_equivalent', 2], ['api', 'api.search', 1]])
        ->expectsTable(['Client', 'Requests'], [['claude-code/2.1', 2], ['curl/8.5', 1]])
        ->assertSuccessful();
});
