<?php

use App\Services\TranslationService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TEXTS = [
        'weekly_title' => ['lt' => 'Savaitės apžvalga', 'en' => 'Weekly review'],
        'weekly_hint' => ['lt' => 'Peržiūrėk, kurias sistemos sritis atvėrei, ir pažymėk, kas padėjo judėti pirmyn.', 'en' => 'Review the areas you opened and reflect on what helped you move forward.'],
        'weekly_interactions' => ['lt' => 'Sąveika su sistema', 'en' => 'Interaction with Aurora'],
        'weekly_interactions_hint' => ['lt' => 'Vienai sričiai skaičiuojamas ne daugiau kaip vienas aktyvumo intervalas per 15 minučių. Tai nėra apsilankymų skaičius, praleistas laikas ar motyvacijos įvertis.', 'en' => 'At most one activity window per area is counted every 15 minutes. This is not a count of visits, time spent or a measure of motivation.'],
        'weekly_disabled' => ['lt' => 'Sąveikų statistika išjungta. Ją gali įjungti privatumo nustatymuose. Refleksiją gali pildyti ir be jos.', 'en' => 'Interaction statistics are off. You can enable them in privacy settings. Reflection is available without tracking.'],
        'weekly_expired' => ['lt' => 'Ši savaitė nepatenka į 90 dienų sąveikų duomenų saugojimo laikotarpį.', 'en' => 'This week is outside the 90-day interaction data retention window.'],
        'weekly_partial' => ['lt' => 'Rodoma tik į 90 dienų saugojimo laikotarpį patenkanti savaitės dalis.', 'en' => 'Only the part of this week within the 90-day retention window is shown.'],
        'weekly_no_interactions' => ['lt' => 'Šiam laikotarpiui nėra užregistruotų sąveikų.', 'en' => 'No interactions were recorded for this period.'],
        'weekly_retention' => ['lt' => 'Statistika apima tik laiką, kai rinkimas buvo įjungtas.', 'en' => 'Statistics cover only the time when collection was enabled.'],
        'weekly_question' => ['lt' => 'Kas šią savaitę tau padėjo siekti tikslų?', 'en' => 'What helped you work towards your goals this week?'],
        'weekly_reflection_hint' => ['lt' => 'Pasirink vieną ar daugiau variantų. „Nežinau“ ir „Niekas“ pasirenkami atskirai. Atsakymą gali bet kada pakeisti ar ištrinti.', 'en' => 'Select one or more options. Choose “Not sure” or “Nothing” on its own. You can edit or delete your response at any time.'],
        'weekly_delete' => ['lt' => 'Ištrinti refleksiją', 'en' => 'Delete reflection'],
        'weekly_saved' => ['lt' => 'Savaitės refleksija išsaugota.', 'en' => 'Weekly reflection saved.'],
        'weekly_deleted' => ['lt' => 'Savaitės refleksija ištrinta.', 'en' => 'Weekly reflection deleted.'],
        'weekly_saved_hint' => ['lt' => 'Šios savaitės refleksija išsaugota. Ji saugoma atskirai nuo sąveikų statistikos.', 'en' => 'This week’s reflection is saved separately from interaction statistics.'],
        'weekly_invalid_factors' => ['lt' => 'Pasirink tinkamus atsakymus. „Nežinau“ ir „Niekas“ negali būti derinami su kitais variantais.', 'en' => 'Select valid answers. “Not sure” and “Nothing” cannot be combined with other options.'],
        'weekly_invalid_week' => ['lt' => 'Pasirink tinkamą savaitę, ne vėlesnę nei dabartinė.', 'en' => 'Select a valid week no later than the current week.'],
        'weekly_section_dashboard' => ['lt' => 'Šiandien', 'en' => 'Today'],
        'weekly_section_goals' => ['lt' => 'Tikslai', 'en' => 'Goals'],
        'weekly_section_plans' => ['lt' => 'Planai', 'en' => 'Plans'],
        'weekly_section_calendar' => ['lt' => 'Kalendorius', 'en' => 'Calendar'],
        'weekly_section_focus' => ['lt' => 'Susikaupimas', 'en' => 'Focus'],
        'weekly_section_progress' => ['lt' => 'Mano progresas', 'en' => 'My progress'],
        'weekly_section_mascot' => ['lt' => 'Personažas', 'en' => 'Avatar'],
        'weekly_section_badges' => ['lt' => 'Ženkliukai', 'en' => 'Badges'],
        'weekly_section_community' => ['lt' => 'Bendruomenė', 'en' => 'Community'],
        'weekly_factor_progress' => ['lt' => 'Progreso matymas', 'en' => 'Seeing progress'],
        'weekly_factor_routine' => ['lt' => 'Įpročiai ir rutina', 'en' => 'Habits and routine'],
        'weekly_factor_freedom' => ['lt' => 'Pasirinkimo laisvė', 'en' => 'Freedom of choice'],
        'weekly_factor_focus' => ['lt' => 'Susikaupimas', 'en' => 'Focus'],
        'weekly_factor_meaning' => ['lt' => 'Prasminga veikla', 'en' => 'Meaningful activities'],
        'weekly_factor_satisfaction' => ['lt' => 'Asmeninis pasitenkinimas', 'en' => 'Personal satisfaction'],
        'weekly_factor_community' => ['lt' => 'Bendruomenė ir palaikymas', 'en' => 'Community and support'],
        'weekly_factor_xp' => ['lt' => 'XP ir lygiai', 'en' => 'XP and levels'],
        'weekly_factor_badges' => ['lt' => 'Ženkliukai', 'en' => 'Badges'],
        'weekly_factor_mascot' => ['lt' => 'Personažo kūrimas', 'en' => 'Avatar customisation'],
        'weekly_factor_unsure' => ['lt' => 'Nežinau', 'en' => 'Not sure'],
        'weekly_factor_none' => ['lt' => 'Niekas', 'en' => 'Nothing'],
    ];

    public function up(): void
    {
        Schema::create('weekly_reflections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('week_start');
            $table->json('factors');
            $table->timestamps();
            $table->unique(['user_id', 'week_start']);
        });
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
        Schema::dropIfExists('weekly_reflections');
        foreach (self::TEXTS as $key => $languages) {
            foreach ($languages as $locale => $value) {
                DB::table('translations')->where('group', 'progress')->where('key', $key)
                    ->where('language_code', $locale)->where('value', $value)->delete();
            }
        }
        app(TranslationService::class)->flushCache();
    }
};
