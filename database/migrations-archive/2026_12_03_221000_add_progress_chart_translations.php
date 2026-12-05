<?php

use App\Services\TranslationService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TEXTS = [
        'chart_year' => ['lt' => 'Metai', 'en' => 'Year'],
        'chart_monthly_activity' => ['lt' => 'Mėnesio aktyvumas', 'en' => 'Monthly activity'],
        'chart_balance' => ['lt' => 'Gyvenimo sričių balansas', 'en' => 'Life area balance'],
        'chart_balance_hint' => ['lt' => 'Atliktų veiklų pasiskirstymas tarp rodomų kategorijų pasirinktu laikotarpiu. Išorinis diagramos kontūras atitinka 100 %.', 'en' => 'Share of completed activities across visible categories in the selected period. The outer radar ring represents 100%.'],
        'chart_no_data' => ['lt' => 'Šiuo laikotarpiu dar nėra atliktų veiklų rodomose kategorijose.', 'en' => 'No completed activities in the visible categories during this period.'],
        'chart_goals' => ['lt' => 'Tikslų įgyvendinimas', 'en' => 'Goal completion'],
        'chart_goals_hint' => ['lt' => 'Visų šiuo metu turimų tikslų įgyvendinimo santykis, nepriklausomai nuo pasirinkto laikotarpio.', 'en' => 'Completion ratio of all current goals, regardless of the selected period.'],
        'chart_goal_completed' => ['lt' => 'Pasiekti', 'en' => 'Completed'],
        'chart_goal_open' => ['lt' => 'Dar nepasiekti', 'en' => 'Not completed'],
        'chart_no_goals' => ['lt' => 'Dar neturi sukurtų tikslų.', 'en' => 'You have not created any goals yet.'],
        'chart_xp' => ['lt' => 'XP dinamika', 'en' => 'XP over time'],
        'chart_xp_day_hint' => ['lt' => 'Per kiekvieną dieną užregistruotų patirties taškų suma.', 'en' => 'Experience points recorded on each day.'],
        'chart_xp_month_hint' => ['lt' => 'Per kiekvieną mėnesį užregistruotų patirties taškų suma.', 'en' => 'Experience points recorded in each month.'],
        'chart_data' => ['lt' => 'Rodyti diagramos duomenis', 'en' => 'Show chart data'],
        'chart_period_label' => ['lt' => 'Laikotarpis', 'en' => 'Period'],
        'chart_habits' => ['lt' => 'Įpročių aktyvumas', 'en' => 'Habit activity'],
        'chart_habits_day_hint' => ['lt' => 'Kiek įpročių atlikta kiekvieną dieną.', 'en' => 'Number of habit completions on each day.'],
        'chart_habits_month_hint' => ['lt' => 'Kiek įpročių atlikta kiekvieną mėnesį.', 'en' => 'Number of habit completions in each month.'],
        'chart_heat_hint' => ['lt' => 'Intensyvesnė spalva reiškia didesnį atliktų įpročių skaičių šiame laikotarpyje. Brūkšnys žymi būsimą datą.', 'en' => 'Stronger colour means more habit completions within this period. A dash indicates a future date.'],
        'chart_future' => ['lt' => 'Būsima data', 'en' => 'Future date'],
    ];

    public function up(): void
    {
        foreach (self::TEXTS as $key => $languages) {
            foreach ($languages as $locale => $value) {
                DB::table('translations')->insertOrIgnore([
                    'group' => 'progress', 'key' => $key, 'language_code' => $locale,
                    'value' => $value, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        app(TranslationService::class)->flushCache();
    }

    public function down(): void
    {
        // Preserve administrator edits and any pre-existing translation values.
        foreach (self::TEXTS as $key => $languages) {
            foreach ($languages as $locale => $value) {
                DB::table('translations')->where('group', 'progress')->where('key', $key)
                    ->where('language_code', $locale)->where('value', $value)->delete();
            }
        }
        app(TranslationService::class)->flushCache();
    }
};
