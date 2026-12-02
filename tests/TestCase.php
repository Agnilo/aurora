<?php

namespace Tests;

use App\Models\User;
use App\Models\Preferences\UserAssessment;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        if (is_file(dirname(__DIR__) . '/bootstrap/cache/config.php')) {
            throw new RuntimeException('Clear cached configuration before running tests.');
        }
        $app = parent::createApplication();
        $config = $app['config'];
        if (
            $config->get('app.env') !== 'testing'
            || $config->get('database.default') !== 'sqlite'
            || $config->get('database.connections.sqlite.database') !== ':memory:'
            || $config->get('database.connections.sqlite.url')
        ) {
            throw new RuntimeException('Tests require an isolated in-memory SQLite database.');
        }
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function onboardedUser(): User
    {
        $user = User::factory()->create();
        $user->assessments()->create([
            'type' => UserAssessment::TYPE_ONBOARDING,
            'questionnaire_version' => '1.0',
            'locale' => 'lt',
            'recommended_preferences' => ['gamification_level' => 'subtle', 'xp_mode' => 'manual', 'show_streak' => true, 'priority_category_ids' => []],
            'completed_at' => now(),
        ]);
        return $user;
    }
}
