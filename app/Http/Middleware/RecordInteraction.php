<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\InteractionService;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class RecordInteraction
{
    public function __construct(private readonly InteractionService $interactions)
    {
    }

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $route = $request->route();
        $name = $route instanceof \Illuminate\Routing\Route ? $route->getName() : null;
        $user = $request->user();
        if (
            !$user instanceof User || $name === null || !isset(InteractionService::ROUTES[$name])
            || !$request->isMethod('GET') || $request->ajax() || $request->expectsJson()
            || $response->getStatusCode() !== 200
            || !str_contains(strtolower($response->headers->get('Content-Type') ?? ''), 'text/html')
            || !str_contains(strtolower($request->headers->get('Accept') ?? ''), 'text/html')
        ) {
            return $response;
        }
        $mode = $request->headers->get('Sec-Fetch-Mode');
        $destination = $request->headers->get('Sec-Fetch-Dest');
        $purpose = strtolower(($request->headers->get('Purpose') ?? '') . ' ' . ($request->headers->get('Sec-Purpose') ?? ''));
        if (
            ($mode !== null && $mode !== 'navigate') || ($destination !== null && $destination !== 'document')
            || str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender')
        ) {
            return $response;
        }
        try {
            $this->interactions->record($user, $name);
        } catch (QueryException) {
            // Optional statistics must not break successful page navigation.
            Log::warning('Aurora interaction statistics could not be recorded.');
        }
        return $response;
    }
}
