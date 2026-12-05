<?php

declare(strict_types=1);

/** @return array<string, string> */
function extractSkeletonTemplates(string $html, string $attribute): array
{
    $pattern = '~<template\b([^>]*)>(.*?)</template\s*>~is';
    if (preg_match_all($pattern, $html, $matches, PREG_SET_ORDER) === false) {
        throw new RuntimeException('Unable to parse skeleton templates.');
    }
    $templates = [];
    foreach ($matches as $match) {
        if (!preg_match('~(?:^|\s)' . preg_quote($attribute, '~') . '="([a-z0-9-]+)"~', $match[1], $name)) {
            throw new RuntimeException('Unexpected skeleton template without a name.');
        }
        if (isset($templates[$name[1]]) || preg_match('~<template\b~i', $match[2])) {
            throw new RuntimeException('Duplicate or nested skeleton: ' . $name[1]);
        }
        $templates[$name[1]] = $match[2];
    }
    if ($templates === [] || count($templates) !== preg_match_all('~<template\b~i', $html)) {
        throw new RuntimeException('Skeleton extraction incomplete: ' . $attribute);
    }
    return $templates;
}

function buildSkeletonTemplates(string $root): void
{
    require_once $root . '/vendor/autoload.php';
    $app = require $root . '/bootstrap/app.php';
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    $outputs = [];
    $requiredTemplates = [
        'page' => ['dashboard', 'mascot', 'goals', 'tasks', 'habits', 'calendar', 'focus', 'progress', 'motivation', 'community', 'badges', 'goal-create', 'goal-edit', 'goal-show', 'task-create', 'task-edit', 'habit-create', 'habit-edit', 'profile-details', 'profile-password', 'profile-personalization', 'profile-notifications', 'profile-privacy', 'profile-avatar', 'public-profile'],
        'admin' => ['dashboard', 'form', 'game-dashboard', 'mascot-editor', 'mascot-defaults', 'game-levels', 'game-xp-rules', 'game-coin-rewards', 'game-mascot-items', 'game-bonuses', 'game-badges', 'list-users', 'list-translations', 'list-translation-groups', 'list-languages', 'list-questions', 'list-lookup-goals', 'list-lookup-tasks', 'list-lookup-categories', 'list-bonus-contexts', 'list-badge-categories', 'table', 'lookups'],
    ];
    foreach ($requiredTemplates as $group => $required) {
        $html = view('components.' . $group . '-skeletons')->render();
        $templates = extractSkeletonTemplates($html, 'data-' . $group . '-skeleton-template');
        foreach ($required as $name) {
            if (!isset($templates[$name])) {
                throw new RuntimeException('Missing skeleton: ' . $group . '/' . $name);
            }
        }
        $outputs[$group] = json_encode($templates, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        printf("%s: %d templates, %d bytes\n", $group, count($templates), strlen($outputs[$group]));
    }
    $directory = $root . '/resources/js/generated';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create generated resource directory.');
    }
    foreach ($outputs as $group => $json) {
        $path = $directory . '/' . $group . '-skeletons.json';
        if (is_file($path) && file_get_contents($path) === $json) {
            continue;
        }
        if (file_put_contents($path, $json, LOCK_EX) !== strlen($json)) {
            throw new RuntimeException('Unable to write ' . $path);
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        buildSkeletonTemplates(dirname(__DIR__));
    } catch (Throwable $error) {
        fwrite(STDERR, 'Skeleton export failed: ' . $error->getMessage() . PHP_EOL);
        exit(1);
    }
}
