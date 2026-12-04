<?php

use App\Services\TranslationService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TEXTS = [
        'recommendations_title' => ['lt' => 'Ką verta išbandyti toliau?', 'en' => 'What could you try next?'],
        'recommendations_source_reflection' => ['lt' => 'Pasiūlymai pagal pasirinktos savaitės refleksiją ir dabartinius sistemos nustatymus.', 'en' => 'Suggestions based on the selected week’s reflection and your current settings.'],
        'recommendations_source_profile' => ['lt' => 'Refleksija dar nepildyta. Pasiūlymai paremti dabartiniu motyvaciniu profiliu.', 'en' => 'No reflection yet. Suggestions are based on your current motivation profile.'],
        'recommendations_source_empty' => ['lt' => 'Jei norėsi asmeninių pasiūlymų, pažymėk, kas šią savaitę padėjo siekti tikslų.', 'en' => 'If you would like personal suggestions, reflect on what helped you this week.'],
        'recommendations_source_none' => ['lt' => 'Šią savaitę niekas nepadėjo. Nebūtina iškart imtis naujų veiklų. Jei norisi, gali pradėti nuo vieno mažo žingsnio.', 'en' => 'Nothing helped this week. There is no need to take on more activities immediately. If you feel like it, start with one small step.'],
        'recommendations_source_unsure' => ['lt' => 'Dar neaišku, kas padėjo. Gali išbandyti skirtingus būdus ir vėliau grįžti prie refleksijos.', 'en' => 'You are not sure what helped yet. You can try different approaches and return to the reflection later.'],
        'recommendations_source_reflection_unavailable' => ['lt' => 'Refleksija išsaugota, tačiau su ja susiję žaidybinimo pasiūlymai pagal dabartinius nustatymus nerodomi.', 'en' => 'Your reflection is saved, but related gamification suggestions are hidden by your current settings.'],
        'recommendation_action_progress' => ['lt' => 'Peržiūrėk savaitės progresą ir išsirink vieną pasiekimą, kurį norėtum pakartoti.', 'en' => 'Review your weekly progress and choose one achievement you would like to repeat.'],
        'recommendation_action_routine' => ['lt' => 'Pasirink vieną įprotį ir suplanuok jam patogų laiką.', 'en' => 'Choose one habit and plan a convenient time for it.'],
        'recommendation_action_freedom' => ['lt' => 'Išsirink tikslą ar užduotį, kurią šiuo metu norėtum įgyvendinti savo tempu.', 'en' => 'Choose a goal or activity you would like to pursue at your own pace.'],
        'recommendation_action_focus' => ['lt' => 'Jei tinka, išbandyk trumpą susikaupimo sesiją vienai pasirinktai užduočiai.', 'en' => 'If it suits you, try a short focus session for one chosen task.'],
        'recommendation_action_meaning' => ['lt' => 'Peržiūrėk tikslus ir išsirink vieną, kuris tau šiuo metu prasmingiausias.', 'en' => 'Review your goals and choose one that feels most meaningful right now.'],
        'recommendation_action_satisfaction' => ['lt' => 'Peržiūrėk atliktas veiklas ir įvertink, kuo gali pasidžiaugti, nepriklausomai nuo atlygių.', 'en' => 'Review completed activities and recognise something you are pleased with, regardless of rewards.'],
        'recommendation_action_community' => ['lt' => 'Jei norisi, užsuk į bendruomenės skiltį ir pasisemk įkvėpimo. Dalyvavimas neprivalomas.', 'en' => 'If you wish, explore the community for inspiration. Participation is optional.'],
        'recommendation_action_xp' => ['lt' => 'Peržiūrėk XP dinamiką ir pasirink veiklą, kuri tau prasminga, o ne vien suteikia taškų.', 'en' => 'Review your XP trend and choose a meaningful activity rather than one just for points.'],
        'recommendation_action_badges' => ['lt' => 'Peržiūrėk ženkliukus ir išsirink pasiekimą, kurio norėtum siekti savo tempu.', 'en' => 'Review your badges and choose an achievement to pursue at your own pace.'],
        'recommendation_action_mascot' => ['lt' => 'Jei personažo kūrimas tau malonus, peržiūrėk turimus aprangos ir išvaizdos pasirinkimus.', 'en' => 'If you enjoy customising your avatar, explore your available appearance options.'],
        'recommendation_context' => ['lt' => 'Pasirinktos savaitės duomenys: :section | :count aktyvumo intervalai (-ų).', 'en' => 'Selected week: :section | :count activity windows.'],
        'recommendations_note' => ['lt' => 'Aktyvumo intervalai parodo tik užregistruotas sąveikas, o ne tai, kas tave motyvavo. Pasiūlymai neprivalomi.', 'en' => 'Activity windows describe recorded interactions, not what motivated you. Suggestions are optional.'],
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
        foreach (self::TEXTS as $key => $languages) {
            foreach ($languages as $locale => $value) {
                DB::table('translations')->where('group', 'progress')->where('key', $key)
                    ->where('language_code', $locale)->where('value', $value)->delete();
            }
        }
        app(TranslationService::class)->flushCache();
    }
};
