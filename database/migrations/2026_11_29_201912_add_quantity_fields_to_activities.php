<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['tasks', 'habits'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedInteger('quantity_target')->nullable();
                $table->string('quantity_unit', 32)->nullable();
                $table->unsignedInteger('quantity_step')->default(1);
            });
        }
        foreach (['tasks', 'habit_completions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedInteger('quantity_progress')->default(0);
            });
        }
    }

    public function down(): void
    {
        foreach (['tasks', 'habit_completions'] as $name) {
            Schema::table($name, fn(Blueprint $table) => $table->dropColumn('quantity_progress'));
        }
        foreach (['tasks', 'habits'] as $name) {
            Schema::table($name, fn(Blueprint $table) => $table->dropColumn(['quantity_target', 'quantity_unit', 'quantity_step']));
        }
    }
};
