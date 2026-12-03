<?php

if (!function_exists('ar')) {
    function ar(string $name, mixed $param = null): string
    {
        $locale = app()->getLocale();

        $data = ['locale' => $locale];

        $route = app('router')->getRoutes()->getByName($name);

        if ($route) {
            $paramNames = $route->parameterNames();
        } else {
            $paramNames = [];
        }

        if ($param !== null && is_string($paramNames[1] ?? null)) {
            $data[$paramNames[1]] = $param;
        }

        return route($name, $data);
    }
}


