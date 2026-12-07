<?php

namespace App\Support;

use Illuminate\Routing\Route;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Arr;

/** Keep Laravel's normal URL and signing implementation; select a real localized route. */
final class LocalizedUrlGenerator extends UrlGenerator
{
    public static function from(UrlGenerator $original): self
    {
        $localized = new self($original->routes, $original->getRequest(), $original->assetRoot);
        $localized->forcedRoot = $original->forcedRoot;
        $localized->forceScheme = $original->forceScheme;
        $localized->rootNamespace = $original->rootNamespace;
        $localized->sessionResolver = $original->sessionResolver;
        $localized->keyResolver = $original->keyResolver;
        $localized->missingNamedRouteResolver = $original->missingNamedRouteResolver;
        $localized->formatHostUsing = $original->formatHostUsing;
        $localized->formatPathUsing = $original->formatPathUsing;
        $localized->defaults($original->getDefaultParameters());
        return $localized;
    }

    /** @param Route $route */
    public function toRoute($route, $parameters, $absolute)
    {
        $name = $route->getName();
        if ($name === null || $route->getAction('aurora_localized') || !in_array('GET', $route->methods(), true)) {
            return parent::toRoute($route, $parameters, $absolute);
        }
        $params = Arr::wrap($parameters);
        $locale = $params['locale'] ?? $params[0] ?? $this->getDefaultParameters()['locale'] ?? null;
        if ($locale !== 'lt') {
            return parent::toRoute($route, $parameters, $absolute);
        }
        $tab = null;
        if ($name === 'plans.index') {
            $tab = $params['tab'] ?? 'goals';
            if (!is_string($tab) || !isset(LocalizedRoutes::PLAN_TABS[$tab])) {
                return parent::toRoute($route, $parameters, $absolute);
            }
            unset($params['tab']);
        }
        $alias = $this->routes->getByName(LocalizedRoutes::aliasName($name, $tab));
        if ($alias === null) {
            return parent::toRoute($route, $parameters, $absolute);
        }
        if ($name === 'legal.show') {
            $key = array_key_exists('document', $params) ? 'document' : (array_key_exists('locale', $params) ? 0 : 1);
            $document = $params[$key] ?? null;
            if (is_string($document)) {
                $params[$key] = LocalizedRoutes::DOCUMENTS[$document] ?? $document;
            }
        }
        return parent::toRoute($alias, $params, $absolute);
    }
}
