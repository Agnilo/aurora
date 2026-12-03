<?php

use App\Services\TranslationService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TEXTS = [
        'interaction_title' => ['lt' => 'Asmeninė sąveikų statistika', 'en' => 'Personal interaction statistics'],
        'interaction_description' => [
            'lt' => 'Leisk registruoti, kurias Aurora sritis atveri. Vienai sričiai skaičiuojamas ne daugiau kaip vienas aktyvumo intervalas per 15 minučių. Nerenkamas puslapių turinys, įvesti duomenys ar adresai. Statistika skirta tavo asmeninėms įžvalgoms; ji nerodoma kitiems naudotojams. Duomenys saugomi iki 90 dienų. Išjungus šį nustatymą, sukaupta statistika ištrinama.',
            'en' => 'Allow Aurora to record which feature areas you open. At most one activity window per area is counted every 15 minutes. Page content, entered data and URLs are not collected. Statistics are for your personal insights and are not shown to other users. Data is retained for up to 90 days. Turning this setting off deletes the collected statistics.',
        ],
        'interaction_saved' => ['lt' => 'Sąveikų statistikos nustatymas išsaugotas.', 'en' => 'Interaction statistics preference saved.'],
        'interaction_invalid' => ['lt' => 'Pasirinkimas netinkamas.', 'en' => 'Invalid preference.'],
    ];

    public function up(): void
    {
        Schema::create('interaction_preferences', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
        });
        Schema::create('interaction_buckets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('interaction_preferences', 'user_id')->cascadeOnDelete();
            $table->string('section', 32);
            $table->date('activity_date');
            $table->unsignedBigInteger('bucket');
            $table->unique(['user_id', 'section', 'bucket'], 'interaction_window_unique');
            $table->index(['user_id', 'activity_date']);
            $table->index('activity_date');
        });
        foreach (self::TEXTS as $key => $languages) {
            foreach ($languages as $locale => $value) {
                DB::table('translations')->insertOrIgnore([
                    'group' => 'profile_settings', 'key' => $key, 'language_code' => $locale,
                    'value' => $value, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        app(TranslationService::class)->flushCache();
    }

    public function down(): void
    {
        Schema::dropIfExists('interaction_buckets');
        Schema::dropIfExists('interaction_preferences');
        DB::table('translations')->where('group', 'profile_settings')->whereIn('key', array_keys(self::TEXTS))->delete();
        app(TranslationService::class)->flushCache();
    }
};
