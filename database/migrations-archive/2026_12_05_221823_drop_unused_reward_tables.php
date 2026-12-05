<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const TABLES = ['apply_xp_rewards', 'goal_bonuses'];

    public function up(): void
    {
        // Check both tables before dropping either one. Never discard historical data.
        foreach (self::TABLES as $table) {
            if (!Schema::hasTable($table)) {
                throw new \RuntimeException("Expected legacy table is missing: {$table}");
            }

            if (DB::table($table)->exists()) {
                throw new \RuntimeException("Refusing to drop non-empty legacy table: {$table}");
            }
        }

        Schema::drop('goal_bonuses');
        Schema::drop('apply_xp_rewards');
    }

    public function down(): void
    {
        Schema::create('apply_xp_rewards', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        Schema::create('goal_bonuses', function (Blueprint $table) {
            $table->id();
            $table->string('condition_type');
            $table->string('condition_value')->nullable();
            $table->integer('bonus_xp');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }
};
