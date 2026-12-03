<?php

use App\Services\TranslationService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TEXTS = [
        'motivation_title' => ['lt' => 'Mano motyvacija', 'en' => 'My motivation'],
        'motivation_subtitle' => ['lt' => 'Pažink savo motyvacinį profilį ir stebėk, kaip jis keičiasi.', 'en' => 'Explore your motivation profile and how it changes over time.'],
        'motivation_scale' => ['lt' => 'Kiekvieno tipo rezultatas yra nuo 2 iki 14 balų. Išorinis kontūras žymi 14 balų.', 'en' => 'Each type has a score from 2 to 14. The outer ring represents 14 points.'],
        'motivation_active_date' => ['lt' => 'Aktyvi apklausa: :date', 'en' => 'Active assessment: :date'],
        'motivation_compare' => ['lt' => 'Palyginti su apklausa', 'en' => 'Compare with assessment'],
        'motivation_no_compare' => ['lt' => 'Be palyginimo', 'en' => 'No comparison'],
        'motivation_apply' => ['lt' => 'Palyginti', 'en' => 'Compare'],
        'motivation_current' => ['lt' => 'Aktyvus profilis', 'en' => 'Active profile'],
        'motivation_comparison' => ['lt' => 'Palyginamas profilis', 'en' => 'Comparison profile'],
        'motivation_change' => ['lt' => 'Skirtumas', 'en' => 'Difference'],
        'motivation_dominant' => ['lt' => 'Dominuojantis', 'en' => 'Dominant'],
        'motivation_interpretation' => ['lt' => 'Rezultatai atspindi tavo atsakymus į apklausą, o ne nekintančias asmenybės savybes. Didesnis balas savaime nėra geresnis.', 'en' => 'Results reflect your survey answers, not fixed personality traits. A higher score is not inherently better.'],
        'motivation_empty_title' => ['lt' => 'Motyvacinis profilis dar nenustatytas', 'en' => 'No active motivation profile'],
        'motivation_empty_hint' => ['lt' => 'Atlik motyvacinę apklausą, kad čia matytum savo rezultatus.', 'en' => 'Complete the motivation assessment to see your results here.'],
        'motivation_adaptation' => ['lt' => 'Kaip Aurora prisitaiko prie tavęs', 'en' => 'How Aurora adapts to you'],
        'motivation_adaptation_hint' => ['lt' => 'Pagal aktyvų profilį ir dabartines nuostatas parenkami pagrindinio puslapio akcentai.', 'en' => 'Dashboard priorities are based on your active profile and current preferences.'],
        'motivation_hidden' => ['lt' => 'Pasirinkai režimą be žaidybinimo. Žaidybinimo akcentai netaikomi.', 'en' => 'You chose the mode without gamification. Gamified priorities are not applied.'],
        'motivation_neutral' => ['lt' => 'Šiuo metu taikomas bendras sistemos išdėstymas, be konkretaus tipo akcentų.', 'en' => 'The general layout is currently used, without type-specific priorities.'],
        'motivation_mechanism_philanthropist' => ['lt' => 'Akcentuojami tikslai ir prasminga veikla.', 'en' => 'Goals and meaningful activities are prioritised.'],
        'motivation_mechanism_socializer' => ['lt' => 'Akcentuojamas progresas ir galimybė dalyvauti bendruomenėje.', 'en' => 'Progress and community participation are emphasised.'],
        'motivation_mechanism_free_spirit' => ['lt' => 'Akcentuojami asmeniniai tikslai ir pasirinkimo laisvė.', 'en' => 'Personal goals and freedom of choice are emphasised.'],
        'motivation_mechanism_achiever' => ['lt' => 'Akcentuojamas tikslų siekimas ir pasiekimų matymas.', 'en' => 'Goal completion and visible achievements are emphasised.'],
        'motivation_mechanism_player' => ['lt' => 'Akcentuojamas progresas, atlygiai ir personažo pritaikymas.', 'en' => 'Progress, rewards and avatar customisation are emphasised.'],
        'motivation_mechanism_disruptor' => ['lt' => 'Akcentuojami įpročiai ir galimybė išbandyti kitokias rutinas.', 'en' => 'Habits and opportunities to try different routines are emphasised.'],
        'motivation_history' => ['lt' => 'Apklausų istorija', 'en' => 'Assessment history'],
        'motivation_history_hint' => ['lt' => 'Rodoma iki 20 naujausių užbaigtų motyvacinių apklausų. Palyginti galima tik tos pačios versijos rezultatus.', 'en' => 'Up to 20 recent completed motivation assessments are shown. Only results from matching versions can be compared.'],
        'motivation_not_comparable' => ['lt' => 'Nepalyginama', 'en' => 'Not comparable'],
        'motivation_no_history' => ['lt' => 'Dar nėra užbaigtų motyvacinių apklausų.', 'en' => 'No completed motivation assessments yet.'],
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
        // Only remove values matching the supplied text; preserve administrator edits.
        foreach (self::TEXTS as $key => $languages) {
            foreach ($languages as $locale => $value) {
                DB::table('translations')->where('group', 'progress')->where('key', $key)
                    ->where('language_code', $locale)->where('value', $value)->delete();
            }
        }
        app(TranslationService::class)->flushCache();
    }
};
