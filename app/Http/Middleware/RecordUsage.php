<?php

namespace App\Http\Middleware;

use App\Models\UsageEvent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs machine traffic (API, MCP, packages.json) that browser analytics can't see.
 * The row is written after the response is sent, so it adds no latency.
 */
class RecordUsage
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $channel): Response
    {
        // Laravel doesn't pass middleware parameters to terminate(), so carry the channel on the request.
        $request->attributes->set('usage_channel', $channel);

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $channel = $request->attributes->get('usage_channel');

        UsageEvent::create([
            'channel' => $channel,
            'name' => $this->name($request, $channel),
            'client' => Str::limit((string) $request->userAgent(), 252) ?: null,
            'status' => $response->getStatusCode(),
        ]);
    }

    /**
     * The MCP tool called (or JSON-RPC method, such as "initialize"), else the route name.
     */
    private function name(Request $request, string $channel): string
    {
        if ($channel === 'mcp') {
            $method = $request->input('method');

            return (string) ($method === 'tools/call' ? $request->input('params.name') : $method) ?: 'unknown';
        }

        return $request->route()?->getName() ?? $request->path();
    }
}
