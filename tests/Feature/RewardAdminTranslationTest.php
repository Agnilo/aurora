<?php

namespace Tests\Feature;

use App\Services\TranslationService;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\RewardAdminTranslationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class RewardAdminTranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_database_gets_bilingual_labels_without_overwriting_custom_values(): void
    {
        $this->seed(LanguageSeeder::class);
        $this->seed(RewardAdminTranslationSeeder::class);
        $query = DB::table('translations')->where('group', 'admin')->where('key', 'like', 'reward_admin.%');
        $this->assertSame(18, $query->count());
        $this->assertSame(9, (clone $query)->where('language_code', 'lt')->count());
        $this->assertSame(9, (clone $query)->where('language_code', 'en')->count());
        $service = app(TranslationService::class);
        app()->setLocale('lt');
        $this->assertSame('Aktyvumo serijos', $service->get('admin.reward_admin.streak'));
        app()->setLocale('en');
        $this->assertSame('Activity streaks', $service->get('admin.reward_admin.streak'));
        (clone $query)->where('key', 'reward_admin.streak')->where('language_code', 'lt')->update(['value' => 'Custom title']);
        $before = $query->orderBy('id')->get()->toArray();
        $this->seed(RewardAdminTranslationSeeder::class);
        $this->assertEquals($before, $query->get()->toArray());
        app()->setLocale('lt');
        $this->assertSame('Custom title', $service->get('admin.reward_admin.streak'));
    }
}
