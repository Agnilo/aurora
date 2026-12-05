<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Never silently discard unexpected legacy mood data. Run all checks before DDL.
        if (DB::table('mood_entries')->exists() || DB::table('user_details')->whereNotNull('mood_default')->exists()) {
            throw new \RuntimeException('Legacy mood data exists. Review it before applying this migration.');
        }

        Schema::table('user_details', function (Blueprint $table): void {
            $table->dropColumn(['birthdate', 'gender', 'mood_default']);
        });
        Schema::drop('mood_entries');
    }

    public function down(): void
    {
        // Restore schema only. Intentionally deleted demographic values cannot be restored.
        Schema::table('user_details', function (Blueprint $table): void {
            $table->date('birthdate')->nullable();
            $table->string('gender')->nullable();
            $table->string('mood_default')->nullable();
        });
        Schema::create('mood_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mood');
            $table->tinyInteger('intensity')->default(5);
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }
};
