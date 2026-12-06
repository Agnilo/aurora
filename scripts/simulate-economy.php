<?php

declare(strict_types=1);

// Standalone, read-only scenario model. No Laravel bootstrap or database access.
// php scripts/simulate-economy.php [--csv]
$old = [
    'xp' => [5, 15, 40],
    'activityCoins' => [2, 1],
    'ranges' => [[1, 4, 450, 0], [5, 9, 1200, 10], [10, 14, 2100, 50], [15, 19, 3200, 200]],
    'streakXp' => [1 => 5, 2 => 5, 3 => 5, 5 => 10, 7 => 15, 14 => 30, 30 => 60, 60 => 100],
    'streakCoins' => [1 => 5, 2 => 5, 3 => 5, 5 => 10, 7 => 15, 14 => 30, 30 => 60, 60 => 100],
    'shopTotal' => 670,
];
$new = [
    'xp' => [5, 10, 20],
    'activityCoins' => [1, 1],
    'ranges' => [[1, 4, 450, 5], [5, 9, 1200, 10], [10, 14, 2100, 15], [15, 19, 3600, 25], [20, 24, 6000, 25], [25, 29, 10000, 25], [30, 34, 17000, 25]],
    'streakXp' => $old['streakXp'],
    'streakCoins' => [1 => 2, 2 => 2, 3 => 2, 5 => 3, 7 => 5, 14 => 8, 30 => 12, 60 => 20],
    'shopTotal' => 735,
];
// Each week starts on Monday; active days are consecutive from Monday.
// Counts are [easy, medium, hard] per active day, not per calendar day.
$profiles = [
    'Ramus' => ['days' => 3, 'tasks' => [1, 0, 0], 'habits' => [1, 0, 0]],
    'Reguliarus' => ['days' => 5, 'tasks' => [1, 1, 0], 'habits' => [1, 0, 0]],
    'Kasdienis' => ['days' => 7, 'tasks' => [0, 2, 0], 'habits' => [1, 0, 0]],
    'Aktyvus' => ['days' => 6, 'tasks' => [1, 2, 1], 'habits' => [1, 1, 0]],
];

function levelTable(array $ranges): array
{
    $cost = [];
    $reward = [];
    foreach ($ranges as [$from, $to, $total, $coins]) {
        $n = $to - $from + 1;
        for ($i = 0; $i < $n; $i++) {
            $modifier = $n === 1 ? 0 : -0.25 * cos(pi() * $i / ($n - 1));
            $cost[$from + $i] = max(1, (int) round($total / $n * (1 + $modifier)));
            $reward[$from + $i] = $coins;
        }
    }
    return [$cost, $reward];
}
function simulate(array $profile, array $config): array
{
    [$cost, $reward] = levelTable($config['ranges']);
    $maxLevel = max(array_keys($cost));
    $xp = $level = $active = $streak = $taskCount = $habitCount = $activityCoins = $streakCoins = $levelCoins = 0;
    $level = 1;
    $threshold = $cost[1];
    $seen = [];
    $rows = [];
    $first = [];
    $perDayXp = 0;
    foreach ($config['xp'] as $i => $amount) {
        $perDayXp += ($profile['tasks'][$i] + $profile['habits'][$i]) * $amount;
    }
    for ($day = 1; $day <= 365; $day++) {
        if (($day - 1) % 7 < $profile['days']) {
            $active++;
            $streak++;
            $taskCount += array_sum($profile['tasks']);
            $habitCount += array_sum($profile['habits']);
            $xp += $perDayXp;
            $activityCoins += array_sum($profile['tasks']) * $config['activityCoins'][0] + array_sum($profile['habits']) * $config['activityCoins'][1];
            if (isset($config['streakXp'][$streak]) && !isset($seen[$streak])) {
                $seen[$streak] = true;
                $xp += $config['streakXp'][$streak];
                $streakCoins += $config['streakCoins'][$streak];
            }
            while ($level < $maxLevel && $xp >= $threshold) {
                $level++;
                $levelCoins += $reward[$level];
                $threshold += $cost[$level];
            }
        } else {
            $streak = 0;
        }
        $coins = $activityCoins + $streakCoins + $levelCoins;
        foreach ([10, 15, 20, 25, 35, 40, $config['shopTotal']] as $price) {
            if ($coins >= $price && !isset($first[$price]))
                $first[$price] = $day;
        }
        if (in_array($day, [7, 30, 90, 365], true)) {
            $rows[$day] = ['active_days' => $active, 'tasks' => $taskCount, 'habits' => $habitCount, 'xp' => $xp, 'level' => $level, 'activity_coins' => $activityCoins, 'streak_coins' => $streakCoins, 'level_coins' => $levelCoins, 'coins' => $coins];
        }
    }
    return [$rows, $first];
}
$csv = in_array('--csv', $argv, true);
if ($csv) {
    fputcsv(STDOUT, ['profile', 'days', 'active_days', 'tasks', 'habits', 'old_xp', 'new_xp', 'old_level', 'new_level', 'old_coins', 'new_coins', 'new_activity_coins', 'new_streak_coins', 'new_level_coins'], ',', '"', '');
} else {
    echo "Scenario model (fixed A.1 and A.4–A.7 settings, not live data)\n";
}
foreach ($profiles as $name => $profile) {
    [$before] = simulate($profile, $old);
    [$after, $first] = simulate($profile, $new);
    foreach ($after as $day => $a) {
        $b = $before[$day];
        $row = [$name, $day, $a['active_days'], $a['tasks'], $a['habits'], $b['xp'], $a['xp'], $b['level'], $a['level'], $b['coins'], $a['coins'], $a['activity_coins'], $a['streak_coins'], $a['level_coins']];
        if ($csv)
            fputcsv(STDOUT, $row, ',', '"', '');
        else
            printf("%-12s %3d d | XP %5d -> %5d | LVL %2d -> %2d | coins %4d -> %4d\n", $name, $day, $b['xp'], $a['xp'], $b['level'], $a['level'], $b['coins'], $a['coins']);
    }
    if (!$csv) {
        echo '  First affordable calendar day (no previous purchases): ';
        foreach ([10, 15, 20, 25, 35, 40, $new['shopTotal']] as $price)
            echo "$price=" . ($first[$price] ?? '>365') . ' ';
        echo "\n";
    }
}
