<?php

namespace App\Http\Middleware;

use App\Support\LocalizedRoutes;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/** Make the original route identity available to all existing policies and views. */
final class NormalizeLocalizedRoute
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        if (!$route instanceof Route || !$route->getAction('aurora_localized')) {
            return $next($request);
        }
        $original = $route->getAction();
        if (!is_array($original)) {
            throw new \LogicException('Expected a route action array.');
        }
        $logical = $original;
        if (is_string($original['aurora_original_name'] ?? null)) {
            $logical['as'] = $original['aurora_original_name'];
        } else {
            unset($logical['as']);
        }
        $route->setAction($logical);
        $tab = $original['aurora_tab'] ?? null;
        if (is_string($tab)) {
            // The path determines the active tab; existing business logic uses the canonical key.
            $request->query->set('tab', $tab);
        }
        if (($logical['as'] ?? null) === 'legal.show') {
            $document = $route->parameter('document');
            if (is_string($document)) {
                $route->setParameter('document', array_flip(LocalizedRoutes::DOCUMENTS)[$document] ?? $document);
            }
        }
        try {
            return $next($request);
        } finally {
            $route->setAction($original);
        }
    }
}
