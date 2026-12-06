<?php

use App\Models\{Category, Goal, Habit, Level, MascotItem, Task, TaskPriority, TaskStatus, User};
use App\Models\Localization\{Language, Translation};
use App\Models\Preferences\UserAssessment;
use App\Services\Admin\TranslationAdminService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\{Artisan, DB};
use Spatie\Permission\Models\Role;

// Fail closed before migrations, even if this script is accidentally run from the real project.
if (!is_file(__DIR__ . '/.aurora-e2e-marker') || !str_starts_with(basename(__DIR__), 'aur-e2e-')) {
    throw new RuntimeException('Run this fixture only through tests/e2e/run.mjs.');
}
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$expected = realpath(__DIR__ . '/database/e2e.sqlite');
$actual = realpath((string) config('database.connections.sqlite.database'));
if (!app()->environment('e2e') || config('database.default') !== 'sqlite' || !$expected || $expected !== $actual || config('database.connections.sqlite.url') || filesize($expected) !== 0) {
    throw new RuntimeException('Expected a new isolated SQLite file.');
}
if (Artisan::call('migrate', ['--force' => true]) !== 0) {
    throw new RuntimeException(Artisan::output());
}
echo Artisan::output();
foreach (['lt' => 'Lietuvių', 'en' => 'English'] as $code => $name) {
    Language::updateOrCreate(['code' => $code], ['name' => $name, 'is_active' => true, 'is_default' => $code === 'lt']);
}
// Use the canonical LT/EN catalog before adding test fixtures or importing an override CSV.
if (Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\TranslationSeeder', '--force' => true]) !== 0) {
    throw new RuntimeException(Artisan::output());
}
if (isset($argv[1])) {
    $result = app(TranslationAdminService::class)->import($argv[1]);
    echo 'CSV import: ' . json_encode($result) . PHP_EOL;
}
$translations = [
    'task_done' => ['Užduotis atlikta!', 'Task completed!'],
    'habit_done' => ['Įprotis atliktas!', 'Habit completed!'],
    'xp_earned' => ['Uždirbta +:xp XP', 'Earned +:xp XP'],
    'coins_earned' => ['Gauta monetų: +:coins', 'Earned coins: +:coins'],
];
foreach ($translations as $key => [$lt, $en]) {
    foreach (['lt' => $lt, 'en' => $en] as $language => $value) {
        Translation::firstOrCreate(['group' => 'gamification', 'key' => $key, 'language_code' => $language], ['value' => $value]);
    }
}
foreach (['lt' => 'Atlikimas išsaugotas.', 'en' => 'Completion saved.'] as $language => $value) {
    Translation::firstOrCreate(['group' => 'celebration', 'key' => 'task_saved', 'language_code' => $language], ['value' => $value]);
}
foreach ([1 => 100, 2 => 150, 3 => 200] as $level => $xp) {
    Level::updateOrCreate(['level_from' => $level, 'level_to' => $level], ['xp_required' => $xp, 'reward_coins' => 5, 'translation_key' => 'level.' . $level]);
}
$category = Category::create(['name' => 'E2E Health', 'color' => '#8bb39c', 'order' => 1]);
$second = Category::create(['name' => 'E2E Learning', 'color' => '#b991a5', 'order' => 2]);
foreach (['Low', 'Medium', 'High'] as $index => $name)
    TaskPriority::firstOrCreate(['name' => $name], ['order' => $index + 1]);
foreach (['Pending', 'Completed'] as $index => $name)
    TaskStatus::firstOrCreate(['name' => $name], ['order' => $index + 1]);
if (Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\Preferences\\OnboardingQuestionSeeder', '--force' => true]) !== 0) {
    throw new RuntimeException(Artisan::output());
}
DB::table('bonuses')->update(['active' => false]);
DB::table('coin_reward_settings')->where('key', 'task_completed')->update(['coins' => 2]);
DB::table('coin_reward_settings')->where('key', 'habit_completed')->update(['coins' => 1]);
$password = 'Aurora-E2E!2026';
$users = [];
foreach (['subtle', 'prominent', 'hidden', 'other', 'fresh', 'admin', 'shop', 'poor'] as $name) {
    $user = User::create(['name' => 'E2E ' . $name, 'email' => $name . '@aurora.test', 'password' => $password]);
    $user->forceFill(['email_verified_at' => now()])->save();
    if ($name !== 'fresh') {
        $prefs = ['gamification_level' => in_array($name, ['hidden', 'prominent'], true) ? $name : 'subtle', 'xp_mode' => 'manual', 'show_streak' => true, 'priority_category_ids' => []];
        $user->assessments()->create(['type' => UserAssessment::TYPE_ONBOARDING, 'questionnaire_version' => '1.0', 'locale' => 'lt', 'recommended_preferences' => $prefs, 'completed_at' => now()]);
        $user->preferences()->create($prefs + ['onboarding_completed_at' => now()]);
    }
    if ($name === 'admin')
        $user->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    if ($name === 'shop')
        $user->gameDetails()->update(['coins' => 100]);
    $users[$name] = $user;
}
$today = today('Europe/Vilnius')->toDateString();
$task = fn(User $user, string $title, array $extra = []) => Task::create($extra + ['user_id' => $user->id, 'category_id' => $category->id, 'title' => $title, 'points' => 20, 'manual_points' => 20, 'scheduled_on' => $today]);
$habit = fn(User $user, string $title) => Habit::create(['user_id' => $user->id, 'category_id' => $category->id, 'title' => $title, 'frequency' => 'daily', 'weekdays' => range(1, 7), 'timezone' => 'Europe/Vilnius', 'starts_on' => $today, 'points' => 5, 'manual_points' => 5]);
$goal = Goal::create(['user_id' => $users['subtle']->id, 'category_id' => $second->id, 'title' => 'E2E linked goal']);
$tasks = ['reward' => $task($users['subtle'], 'E2E reward task')->id, 'quantity' => $task($users['subtle'], 'E2E quantity task', ['quantity_target' => 5, 'quantity_unit' => 'pages', 'quantity_step' => 2])->id, 'hidden' => $task($users['hidden'], 'E2E hidden task')->id, 'prominent' => $task($users['prominent'], 'E2E prominent task', ['points' => 100, 'manual_points' => 100])->id, 'other' => $task($users['other'], 'E2E private task')->id];
$habits = ['reward' => $habit($users['subtle'], 'E2E reward habit')->id];
// Synthetic PNG layers for exercising shop UI only. Never touch original asset files.
$dir = __DIR__ . '/public/images/mascot/e2e-fixtures';
if (!is_dir($dir))
    mkdir($dir, 0777, true);
[$w, $h] = config('mascot.canvas');
$chunk = static fn(string $type, string $data): string => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
$png = "\x89PNG\r\n\x1a\n" . $chunk('IHDR', pack('NNCCCCC', $w, $h, 8, 6, 0, 0, 0)) . $chunk('IDAT', gzcompress(str_repeat("\0" . str_repeat("\x80\x80\x80\0", $w), $h))) . $chunk('IEND', '');
$asset = 'images/mascot/e2e-fixtures/layer.png';
file_put_contents(__DIR__ . '/public/' . $asset, $png);
$slots = ['background' => 'background', 'body' => 'body', 'top' => 'top', 'bottom' => 'bottom', 'shoes' => 'shoes', 'eye_color' => 'eyes', 'expression' => 'expression', 'blush' => 'blush', 'accessory' => 'accessory'];
foreach ($slots as $slot => $layer) {
    MascotItem::updateOrCreate(['slot' => $slot, 'key' => config('mascot.defaults.' . $slot)], ['translation_key' => 'mascot.e2e.' . $slot, 'layers' => [$layer => $asset], 'price' => 0, 'active' => true, 'sort_order' => 0]);
}
$hair = ['hair-back' => $asset, 'hair-front' => $asset];
MascotItem::updateOrCreate(['slot' => 'hair', 'key' => config('mascot.defaults.hair')], ['translation_key' => 'mascot.e2e.hair', 'layers' => $hair, 'hair_base_color' => 'pink', 'hair_colors' => ['brown' => $hair], 'price' => 0, 'active' => true, 'sort_order' => 0]);
MascotItem::updateOrCreate(['slot' => 'hair', 'key' => 'e2e_paid'], ['translation_key' => 'mascot.e2e.paid_hair', 'layers' => $hair, 'hair_base_color' => 'pink', 'hair_colors' => ['brown' => $hair], 'price' => 30, 'active' => true, 'sort_order' => 10]);
app('translation')->flushCache();
file_put_contents(__DIR__ . '/e2e-fixtures.json', json_encode(['password' => $password, 'accounts' => array_map(fn(User $user) => $user->email, $users), 'category' => $category->id, 'secondCategory' => $second->id, 'goal' => $goal->id, 'tasks' => $tasks, 'habits' => $habits, 'today' => $today], JSON_THROW_ON_ERROR));
echo 'E2E fixture database ready.' . PHP_EOL;
