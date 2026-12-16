<?php

namespace Tests\Feature;

use App\Models\{Badge, BadgeCategory, Level, TaskPriority, User, XpRule};
use App\Models\Localization\{Language, Translation, TranslationGroup};
use App\Models\Preferences\AssessmentQuestion;
use App\Services\CoinRewardService;
use App\Services\Preferences\{AssessmentFlowService, HexadScoringService};
use Database\Seeders\Preferences\OnboardingQuestionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\Support\AuroraModuleTestCase;

class AdminHttpCoverageTest extends AuroraModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Language::updateOrCreate(['code' => 'lt'], ['name' => 'Lithuanian', 'is_default' => true, 'is_active' => true]);
        Language::updateOrCreate(['code' => 'en'], ['name' => 'English', 'is_default' => false, 'is_active' => true]);
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    }

    public static function pages(): array
    {
        return array_map(fn($path) => [$path], [
            '',
            '/translations',
            '/translations/create',
            '/translation-groups',
            '/translation-groups/create',
            '/users',
            '/languages',
            '/languages/create',
            '/lookups?section=goals',
            '/lookups?section=tasks',
            '/lookups?section=categories',
            '/lookups/tasks/create/priority',
            '/preferences/questions',
            '/gamification/levels',
            '/gamification/levels/create',
            '/gamification/xp-rules',
            '/gamification/streak-rewards',
            '/gamification/streak-rewards/create',
            '/gamification/badge-categories',
            '/gamification/badge-categories/create',
            '/gamification/badges',
            '/gamification/badges/create',
            '/gamification/mascot-items',
            '/gamification/mascot-items/create',
            '/gamification/coin-rewards',
        ]);
    }

    #[DataProvider('pages')]
    public function test_admin_pages_render_and_regular_user_is_denied(string $path): void
    {
        $this->get('/lt/admin' . $path)->assertOk();
        $this->actingAs($this->onboardedUser())->get('/lt/admin' . $path)->assertForbidden();
    }

    public function test_old_gamification_dashboard_redirects_to_admin_home(): void
    {
        $this->get('/lt/admin/gamification')->assertRedirect(route('admin.dashboard', ['locale' => 'lt']));
        $this->actingAs($this->onboardedUser())->get('/lt/admin/gamification')->assertForbidden();
    }

    public function test_language_crud_and_default_protection_over_http(): void
    {
        $base = '/lt/admin/languages';
        $this->post($base, ['code' => 'de', 'name' => 'German', 'is_active' => 1, 'is_default' => 0])->assertSessionHasNoErrors()->assertRedirect('/lt/' . \App\Support\LocalizedRoutes::translatedUri(substr($base, 4)));
        $id = Language::where('code', 'de')->firstOrFail()->id;
        $this->get("$base/$id/edit")->assertOk();
        $this->put("$base/$id", ['code' => 'de', 'name' => 'Deutsch', 'is_active' => 0])->assertSessionHasNoErrors()->assertRedirect('/lt/' . \App\Support\LocalizedRoutes::translatedUri(substr($base, 4)));
        $this->assertDatabaseHas('languages', ['id' => $id, 'name' => 'Deutsch', 'is_active' => false]);
        $this->postJson($base, ['code' => 'de', 'name' => 'Duplicate'])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->delete("$base/$id")->assertRedirect();
        $this->assertDatabaseMissing('languages', ['id' => $id]);
        $default = Language::where('is_default', true)->firstOrFail();
        $this->delete("$base/{$default->id}")->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('languages', ['id' => $default->id, 'is_default' => true]);
    }

    public function test_translation_group_keeps_identity_after_rename(): void
    {
        $base = '/lt/admin/translation-groups';
        $this->post($base, ['name' => 'Coverage group'])->assertSessionHasNoErrors()->assertRedirect('/lt/' . \App\Support\LocalizedRoutes::translatedUri(substr($base, 4)));
        $group = TranslationGroup::where('key', 'coverage_group')->firstOrFail();
        $this->get("$base/{$group->id}/edit")->assertOk();
        $this->put("$base/{$group->id}", ['name' => 'Renamed coverage group'])->assertSessionHasNoErrors()->assertRedirect('/lt/' . \App\Support\LocalizedRoutes::translatedUri(substr($base, 4)));
        $this->assertDatabaseHas('translation_groups', ['id' => $group->id, 'key' => 'coverage_group', 'name' => 'Renamed coverage group']);
        $this->postJson($base, ['name' => 'Renamed coverage group'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->delete("$base/{$group->id}")->assertRedirect('/lt/' . \App\Support\LocalizedRoutes::translatedUri(substr($base, 4)));
        $this->assertDatabaseMissing('translation_groups', ['id' => $group->id]);
    }

    public function test_translation_search_and_language_sort_keep_all_languages(): void
    {
        TranslationGroup::create(['key' => 'coverage', 'name' => 'Coverage']);
        foreach (['alpha' => ['Zulu', 'needle English'], 'beta' => ['Alpha', 'needle other'], 'gamma' => ['Middle', 'not found']] as $key => $values) {
            foreach (['lt', 'en'] as $i => $locale)
                Translation::create(['group' => 'coverage', 'key' => $key, 'language_code' => $locale, 'value' => $values[$i]]);
        }
        $response = $this->get('/lt/admin/translations?group=coverage&search=needle&sort=lang_lt&direction=asc')->assertOk();
        $pairs = $response->viewData('translations');
        $this->assertSame(['beta', 'alpha'], $pairs->map(fn($rows) => $rows->first()->key)->values()->all());
        foreach ($pairs as $rows)
            $this->assertEqualsCanonicalizing(['lt', 'en'], $rows->pluck('language_code')->all());
        $this->get('/lt/admin/translations/coverage/alpha/edit')->assertOk();
        $this->get('/lt/admin/translations/coverage/missing/edit')->assertNotFound();
        $this->getJson('/lt/admin/translations?sort=unsafe')->assertUnprocessable()->assertJsonValidationErrors('sort');
    }

    public function test_lookup_inactive_language_can_be_saved_and_omitted_value_is_preserved(): void
    {
        Language::updateOrCreate(['code' => 'fr'], ['name' => 'French', 'is_active' => false, 'is_default' => false]);
        $priority = TaskPriority::create(['name' => 'D package priority', 'color' => '#aabbcc', 'order' => 99]);
        $base = '/lt/admin/lookups/tasks/priority/' . $priority->id;
        $identity = ['group' => 'lookup', 'key' => 'tasks.priority.d_package_priority', 'language_code' => 'fr'];
        $this->get($base . '/edit')->assertOk()->assertSee('value[fr]', false);
        $this->put($base, ['value' => ['lt' => 'Prioritetas', 'fr' => 'Priorité'], 'color_hex' => '112233'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('translations', $identity + ['value' => 'Priorité']);
        $this->put($base, ['value' => ['lt' => 'Kitas'], 'color_hex' => '112233'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('translations', $identity + ['value' => 'Priorité']);
        $this->put($base, ['value' => ['lt' => 'Kitas', 'fr' => ''], 'color_hex' => '112233'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseMissing('translations', $identity);
    }

    public function test_translation_csv_http_import_export_and_bulk_delete(): void
    {
        $base = '/lt/admin/translations';
        $csv = "group,key,language_code,value\ncoverage_csv,remove,lt,Labas\ncoverage_csv,remove,en,Hello\ncoverage_csv,keep,lt,Keep\n";
        $this->post($base . '/import', ['file' => UploadedFile::fake()->createWithContent('coverage.csv', $csv)])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('translations', ['group' => 'coverage_csv', 'key' => 'remove', 'language_code' => 'en', 'value' => 'Hello']);
        $this->get($base . '/export')->assertOk()->assertDownload();
        $id = Translation::where('group', 'coverage_csv')->where('key', 'remove')->value('id');
        $this->delete($base . '/bulk', ['selected_json' => json_encode([$id])])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseMissing('translations', ['group' => 'coverage_csv', 'key' => 'remove']);
        $this->assertDatabaseHas('translations', ['group' => 'coverage_csv', 'key' => 'keep']);
        $this->deleteJson($base . '/bulk', ['selected_json' => '{"invalid":1}'])->assertUnprocessable()->assertJsonValidationErrors('selected');
    }

    public function test_lookup_crud_preserves_translation_identity_and_reordering(): void
    {
        $base = '/lt/admin/lookups/tasks';
        $this->post($base . '/create/priority', ['value' => ['lt' => 'Coverage priority', 'en' => 'English priority'], 'color' => '#aabbcc'])->assertSessionHasNoErrors()->assertRedirect();
        $priority = TaskPriority::where('name', 'Coverage priority')->firstOrFail();
        $this->get("$base/priority/{$priority->id}/edit")->assertOk();
        $this->put("$base/priority/{$priority->id}", ['value' => ['lt' => 'New label', 'en' => ''], 'color_hex' => '112233'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('task_priorities', ['id' => $priority->id, 'name' => 'Coverage priority', 'color' => '#112233']);
        $this->assertDatabaseHas('translations', ['group' => 'lookup', 'key' => 'tasks.priority.coverage_priority', 'language_code' => 'lt', 'value' => 'New label']);
        $this->assertDatabaseMissing('translations', ['group' => 'lookup', 'key' => 'tasks.priority.coverage_priority', 'language_code' => 'en']);
        $this->postJson($base . '/priority/reorder', ['order' => [['id' => $priority->id, 'order' => 99]]])->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('task_priorities', ['id' => $priority->id, 'order' => 99]);
        $this->postJson($base . '/priority/reorder', ['order' => [['id' => $priority->id, 'order' => 5], ['id' => $priority->id, 'order' => 6]]])->assertUnprocessable();
        $this->assertDatabaseHas('task_priorities', ['id' => $priority->id, 'order' => 99]);
        $this->delete("$base/priority/{$priority->id}")->assertRedirect();
        $this->assertDatabaseMissing('task_priorities', ['id' => $priority->id]);
        $this->assertDatabaseMissing('translations', ['group' => 'lookup', 'key' => 'tasks.priority.coverage_priority']);
        $this->get('/lt/admin/lookups/invalid/create/priority')->assertNotFound();
    }

    public function test_admin_updates_user_and_roles_without_changing_other_accounts(): void
    {
        $target = $this->onboardedUser();
        $role = Role::firstOrCreate(['name' => 'coverage_role', 'guard_name' => 'web']);
        $this->get('/lt/admin/users/' . $target->id . '/edit')->assertOk();
        $this->put('/lt/admin/users/' . $target->id, ['name' => 'Edited user', 'email' => 'edited-coverage@example.test', 'roles' => [$role->name]])->assertSessionHasNoErrors()->assertRedirect('/lt/administravimas/naudotojai');
        $target->refresh();
        $this->assertSame('Edited user', $target->name);
        $this->assertNull($target->email_verified_at);
        $this->assertTrue($target->hasRole($role));
        $this->assertTrue($this->owner->fresh()->hasRole('admin'));
        $this->putJson('/lt/admin/users/' . $target->id, ['name' => 'Bad', 'email' => $this->owner->email, 'roles' => ['no_such_role']])->assertUnprocessable()->assertJsonValidationErrors(['email', 'roles.0']);
        $this->assertSame('Edited user', $target->fresh()->name);
    }

    public function test_question_text_can_change_but_scoring_structure_cannot(): void
    {
        $this->seed(OnboardingQuestionSeeder::class);
        $question = AssessmentQuestion::where('locale', 'lt')->whereNotNull('profile_dimension')->firstOrFail();
        // Seeding occurs after migrations in this test, so supply the translation
        // keys normally prepared for the persisted questionnaire.
        $prefix = AssessmentQuestion::ONBOARDING_V1_PREFIX;
        $question->update([
            'text_key' => $prefix . '.questions.' . $question->code,
            'options' => array_map(fn($option) => $option + ['label_key' => $prefix . '.likert.' . $option['value']], $question->options),
        ]);
        $question->refresh();
        $options = $question->options;
        $base = '/lt/admin/preferences/questions/' . $question->id;
        $this->get($base . '/edit')->assertOk();
        $input = ['sort_order' => 123, 'question_translations' => ['lt' => 'Naujas klausimas', 'en' => 'Updated question'], 'option_translations' => array_map(fn($o) => ['lt' => 'Atsakymas ' . $o['value'], 'en' => 'Answer ' . $o['value']], $options)];
        $this->put($base, $input)->assertSessionHasNoErrors()->assertRedirect('/lt/' . \App\Support\LocalizedRoutes::translatedUri(substr($base, 4) . '/edit'));
        $this->assertSame(123, $question->fresh()->sort_order);
        $this->assertSame($options, $question->fresh()->options);
        [$group, $key] = explode('.', $question->text_key, 2);
        $this->assertDatabaseHas('translations', ['group' => $group, 'key' => $key, 'language_code' => 'en', 'value' => 'Updated question']);
        $this->putJson($base, array_replace($input, ['code' => 'forbidden', 'sort_order' => 321]))->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertSame(123, $question->fresh()->sort_order);
        $this->get('/lt/admin/preferences/questions?q=Updated%20question')->assertOk()->assertViewHas('questions', fn($questions) => $questions->contains('id', $question->id));
    }

    public function test_admin_cannot_revise_another_users_assessment_or_historical_profile(): void
    {
        $this->seed(OnboardingQuestionSeeder::class);
        $flow = app(AssessmentFlowService::class);
        $target = $this->onboardedUser();
        $answers = array_fill_keys(array_keys(HexadScoringService::ITEMS), 4);
        $old = $flow->completeMotivation($target, $answers);
        $latest = $flow->completeMotivation($target, $answers);
        $foreign = $flow->completeMotivation($this->owner, $answers);
        $base = '/lt/admin/users/' . $target->id;
        $data = ['answers' => $answers, 'gamification_level' => 'prominent', 'xp_mode' => 'manual', 'show_streak' => 'hide', 'priority_mode' => 'none', 'player_type_override' => 'achiever'];
        $this->get($base . '/edit?assessment=' . $foreign->id)->assertNotFound();
        $this->get($base . '/edit?assessment=' . $old->id)->assertOk()->assertViewHas('editable', false);
        $this->putJson($base . '/preferences', $data + ['active_assessment_id' => $foreign->id])->assertUnprocessable()->assertJsonValidationErrors('active_assessment_id');
        $this->putJson($base . '/preferences', $data + ['active_assessment_id' => $old->id])->assertStatus(409);
        $this->put($base . '/preferences', $data + ['active_assessment_id' => $latest->id])->assertSessionHasNoErrors()->assertRedirect();
        $prefs = $target->preferences()->firstOrFail();
        $this->assertSame('prominent', $prefs->gamification_level);
        $this->assertSame('achiever', $prefs->player_type_override);
        $this->assertSame([], $prefs->priority_category_ids);
        $this->assertFalse($prefs->show_streak);
        $this->assertSame($latest->id, $prefs->active_assessment_id);
        $this->assertEquals(8, $old->fresh()->profile_scores['achiever']);
    }

    public function test_admin_level_range_lifecycle_and_overlap_rejection(): void
    {
        $base = '/lt/admin/gamification/levels';
        $input = ['level_from' => 4, 'level_to' => 5, 'xp_required' => 600, 'reward_coins' => 15, 'title' => 'Coverage level'];
        $this->post($base, $input)->assertSessionHasNoErrors()->assertRedirect('/lt/' . \App\Support\LocalizedRoutes::translatedUri(substr($base, 4)));
        $level = Level::where('level_from', 4)->firstOrFail();
        $this->get("$base/{$level->id}/edit")->assertOk();
        $this->put("$base/{$level->id}", array_replace($input, ['xp_required' => 700, 'title' => 'Updated level']))->assertSessionHasNoErrors()->assertRedirect('/lt/' . \App\Support\LocalizedRoutes::translatedUri(substr($base, 4)));
        $this->assertDatabaseHas('levels', ['id' => $level->id, 'xp_required' => 700]);
        $this->put("$base/{$level->id}", array_replace($input, ['level_from' => 3]))->assertSessionHasErrors('level_from');
        $this->assertEquals(4, $level->fresh()->level_from);
        $this->delete("$base/{$level->id}")->assertRedirect('/lt/' . \App\Support\LocalizedRoutes::translatedUri(substr($base, 4)));
        $this->assertDatabaseMissing('levels', ['id' => $level->id]);
    }

    public function test_retired_bonus_admin_routes_are_unavailable_without_changing_reward_data(): void
    {
        $base = '/lt/admin/gamification';
        $bonuses = DB::table('bonuses')->count();
        $contexts = DB::table('bonus_contexts')->count();
        foreach (['bonuses', 'bonus-contexts'] as $resource) {
            $this->get("$base/$resource")->assertNotFound();
            $this->get("$base/$resource/create")->assertNotFound();
            $this->get("$base/$resource/1/edit")->assertNotFound();
            $this->postJson("$base/$resource", [])->assertNotFound();
            $this->putJson("$base/$resource/1", [])->assertNotFound();
        }
        $this->assertSame($bonuses, DB::table('bonuses')->count());
        $this->assertSame($contexts, DB::table('bonus_contexts')->count());
        $this->get($base . '/xp-rules')->assertOk();
        $this->get($base . '/streak-rewards')->assertOk();
    }

    public function test_badge_category_and_badge_bulk_operations(): void
    {
        $base = '/lt/admin/gamification';
        $this->post($base . '/badge-categories', ['label' => 'Coverage category', 'active' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $category = BadgeCategory::where('key', 'coverage_category')->firstOrFail();
        $this->get("$base/badge-categories/{$category->id}/edit")->assertOk();
        $this->put("$base/badge-categories/{$category->id}", ['label' => 'New category label', 'active' => 0])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertFalse((bool) $category->fresh()->active);
        $taskCategory = BadgeCategory::firstOrCreate(['key' => 'task'], ['label' => 'Tasks', 'active' => true]);
        $taskCategory->update(['active' => true]);
        $input = ['name' => 'Coverage badge', 'description' => 'Test', 'badge_category_id' => $taskCategory->id, 'condition' => ['tasks_completed' => 2], 'active' => 0];
        $this->post($base . '/badges', $input)->assertSessionHasNoErrors()->assertRedirect();
        $badge = Badge::where('name', 'Coverage badge')->firstOrFail();
        $this->get("$base/badges/{$badge->id}/edit")->assertOk();
        $this->put("$base/badges/{$badge->id}", array_replace($input, ['description' => 'Changed', 'condition' => ['tasks_completed' => 3]]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(['tasks_completed' => 3], $badge->fresh()->condition);
        $this->post($base . '/badges/bulk', ['selection' => 'page', 'ids' => [$badge->id], 'action' => 'publish'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue((bool) $badge->fresh()->active);
        $this->postJson($base . '/badges/bulk', ['selection' => 'filtered', 'q' => 'Coverage badge', 'expected_count' => 2, 'action' => 'draft'])->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->assertTrue((bool) $badge->fresh()->active);
        $this->post($base . '/badges/bulk', ['selection' => 'filtered', 'q' => 'Coverage badge', 'expected_count' => 1, 'action' => 'draft'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertFalse((bool) $badge->fresh()->active);
        $this->delete("$base/badges/{$badge->id}")->assertRedirect();
        $this->assertDatabaseMissing('badges', ['id' => $badge->id]);
    }

    public function test_xp_rule_update_validates_bounds_and_preserves_identity(): void
    {
        $rule = XpRule::updateOrCreate(['key' => 'task_difficulty_low'], ['label' => 'Original', 'xp' => 10, 'active' => true]);
        $priority = TaskPriority::where('name', 'Low')->firstOrFail();
        $xp = app(\App\Services\TaskXpService::class);
        $this->assertSame(10, $xp->pointsForPriority($priority->id));
        $base = '/lt/admin/gamification/xp-rules/' . $rule->id;
        $this->get($base . '/edit')->assertOk();
        $this->put($base, ['label' => 'Updated rule', 'xp' => 25, 'active' => 0])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('task_difficulty_low', $rule->fresh()->key);
        $this->assertEquals(25, $rule->fresh()->xp);
        $this->assertFalse($rule->fresh()->active);
        $this->putJson($base, ['label' => 'Rejected', 'xp' => -1])->assertUnprocessable()->assertJsonValidationErrors('xp');
        $this->assertSame('Updated rule', $rule->fresh()->label);
        $this->assertSame(0, $xp->pointsForPriority($priority->id));
        $this->put($base, ['label' => 'Updated rule', 'xp' => 25, 'active' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(25, $xp->pointsForPriority($priority->id));
    }

    public function test_coin_reward_settings_can_be_updated_but_invalid_update_is_atomic(): void
    {
        $base = '/lt/admin/gamification/coin-rewards';
        $rewards = array_fill_keys(CoinRewardService::ACTIVITY_TYPES, 7);
        $this->put($base, ['rewards' => $rewards])->assertSessionHasNoErrors()->assertRedirect();
        foreach ($rewards as $key => $coins)
            $this->assertDatabaseHas('coin_reward_settings', ['key' => $key, 'coins' => $coins]);
        $invalid = $rewards;
        $invalid[array_key_first($invalid)] = -1;
        $this->putJson($base, ['rewards' => $invalid])->assertUnprocessable();
        foreach ($rewards as $key => $coins)
            $this->assertDatabaseHas('coin_reward_settings', ['key' => $key, 'coins' => $coins]);
    }
}
