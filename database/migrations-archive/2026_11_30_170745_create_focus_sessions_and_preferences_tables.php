<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('focus_preferences', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('work_minutes')->default(25);
            $table->unsignedSmallInteger('short_minutes')->default(5);
            $table->unsignedSmallInteger('long_minutes')->default(15);
            $table->unsignedTinyInteger('round')->default(0);
            $table->string('next_mode', 16)->default('work');
            $table->timestamps();
        });
        Schema::create('focus_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('task_title')->nullable();
            $table->string('mode', 16);
            $table->string('status', 16)->default('running');
            $table->unsignedTinyInteger('active_slot')->nullable()->default(1);
            $table->unsignedInteger('planned_seconds');
            $table->unsignedInteger('elapsed_seconds')->default(0);
            $table->unsignedBigInteger('running_since')->nullable();
            $table->unsignedBigInteger('started_epoch');
            $table->unsignedBigInteger('finished_epoch')->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'active_slot']);
            $table->index(['user_id', 'mode', 'finished_epoch']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('focus_sessions');
        Schema::dropIfExists('focus_preferences');
    }
};
