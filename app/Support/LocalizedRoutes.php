<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Routes;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** URL vocabulary only. Never translate model IDs, catalog keys or action names. */
final class LocalizedRoutes
{
    public const SEGMENTS = [
        'dashboard' => 'pradzia',
        'plans' => 'planai',
        'goals' => 'tikslai',
        'tasks' => 'uzduotys',
        'habits' => 'iprociai',
        'calendar' => 'kalendorius',
        'focus' => 'susikaupimas',
        'progress' => 'pazanga',
        'motivation' => 'motyvacija',
        'leaderboard' => 'bendruomene',
        'mascot' => 'palydovas',
        'public' => 'narys',
        'profile' => 'profilis',
        'personalization' => 'personalizavimas',
        'badges' => 'zenkliukai',
        'password' => 'slaptazodis',
        'avatar' => 'profilio-nuotrauka',
        'privacy' => 'privatumas',
        'category' => 'kategorija',
        'create' => 'kurti',
        'edit' => 'redaguoti',
        'login' => 'prisijungimas',
        'register' => 'registracija',
        'onboarding' => 'susipazinkime',
        'result' => 'rezultatas',
        'forgot-password' => 'pamirstas-slaptazodis',
        'reset-password' => 'atkurti-slaptazodi',
        'verify-email' => 'patvirtinti-pasta',
        'confirm-password' => 'patvirtinti-slaptazodi',
        'legal' => 'teisine-informacija',
        'notifications' => 'pranesimai',
        'settings' => 'nuostatos',
        'admin' => 'administravimas',
        'users' => 'naudotojai',
        'translations' => 'vertimai',
        'translation-groups' => 'vertimu-grupes',
        'lookups' => 'klasifikatoriai',
        'languages' => 'kalbos',
        'preferences' => 'nuostatos',
        'questions' => 'klausimai',
        'gamification' => 'zaidybinimas',
        'levels' => 'lygiai',
        'xp-rules' => 'xp-taisykles',
        'bonus' => 'premija',
        'streak-rewards' => 'seriju-atlygiai',
        'badge-categories' => 'zenkliuku-kategorijos',
        'mascot-items' => 'palydovo-elementai',
        'defaults' => 'numatytieji-elementai',
        'coin-rewards' => 'monetu-atlygiai',
    ];

    public const PLAN_TABS = ['goals' => 'tikslai', 'tasks' => 'uzduotys', 'habits' => 'iprociai'];
    public const DOCUMENTS = ['privacy' => 'privatumas', 'terms' => 'taisykles', 'cookies' => 'slapukai'];

    private const TECHNICAL = ['verification.verify', 'notifications.preview', 'focus.export', 'admin.translations.export', 'profile.media', 'lang.switch'];

    public static function aliasName(string $name, ?string $tab = null): string
    {
        return 'aurora.lt.' . $name . ($tab === null ? '' : '.' . $tab);
    }

    public static function translatedUri(string $uri): string
    {
        return implode('/', array_map(static fn(string $part): string => self::SEGMENTS[$part] ?? $part, explode('/', $uri)));
    }

    /** Register real routes with the very same controllers, bindings and middleware. */
    public static function register(): void
    {
        $collection = Routes::getRoutes();
        $original = $collection->getRoutes();
        $pages = [];
        foreach ($original as $route) {
            $name = $route->getName();
            $uri = $route->uri();
            if (
                $name !== null && in_array('GET', $route->methods(), true)
                && !in_array($name, self::TECHNICAL, true)
                && str_starts_with($uri, '{locale}/') && self::translatedUri($uri) !== $uri
            ) {
                $pages[$uri] = true;
            }
        }
        foreach ($original as $route) {
            $uri = $route->uri();
            if (!isset($pages[$uri]) || in_array($route->getName(), self::TECHNICAL, true)) {
                continue;
            }
            if ($route->getName() === 'plans.index') {
                foreach (self::PLAN_TABS as $tab => $slug) {
                    $collection->add(self::alias($route, '{locale}/planai/' . $slug, $tab));
                }
                continue;
            }
            $collection->add(self::alias($route, self::translatedUri($uri)));
        }
        $collection->refreshNameLookups();
    }

    private static function alias(Route $source, string $uri, ?string $tab = null): Route
    {
        $alias = clone $source;
        $alias->setUri($uri)->where('locale', 'lt');
        $name = $source->getName();
        $action = $source->getAction();
        if (!is_array($action)) {
            throw new \LogicException('Expected a route action array.');
        }
        $action['as'] = self::aliasName($name ?? 'unnamed.' . hash('sha256', implode(',', $source->methods()) . ':' . $source->uri()), $tab);
        $action['aurora_localized'] = true;
        $action['aurora_original_name'] = $name;
        $action['aurora_tab'] = $tab;
        $alias->setAction($action);
        if ($name === 'legal.show') {
            $alias->whereIn('document', array_values(self::DOCUMENTS));
        }
        return $alias;
    }

    /** Switch language by matching the previous route, not by guessing its segments. */
    public static function switchUrl(Request $request, string $locale): string
    {
        $home = route('home', ['locale' => $locale]);
        $previous = url()->previous();
        $parts = parse_url($previous);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return $home;
        }
        $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if ($origin !== $request->getSchemeAndHttpHost()) {
            return $home;
        }
        $previousRequest = Request::create($previous, 'GET');
        if ($previousRequest->query->has('signature')) {
            return $home;
        }
        try {
            $matched = Routes::getRoutes()->match($previousRequest);
        } catch (HttpException | \InvalidArgumentException) {
            return $home;
        }
        $name = $matched->getAction('aurora_localized') ? $matched->getAction('aurora_original_name') : $matched->getName();
        if (!is_string($name) || $name === 'lang.switch' || !Routes::has($name)) {
            return $home;
        }
        $parameters = $matched->parameters();
        if ($name === 'legal.show' && $matched->getAction('aurora_localized')) {
            $document = $parameters['document'] ?? null;
            if (is_string($document)) {
                $parameters['document'] = array_flip(self::DOCUMENTS)[$document] ?? $document;
            }
        }
        $query = $previousRequest->query();
        $tab = $matched->getAction('aurora_tab');
        if (is_string($tab)) {
            $query = ['tab' => $tab] + $query;
        }
        return route($name, ['locale' => $locale] + $parameters + $query);
    }
}
