<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('google_calendar_connections', function (Blueprint $table): void {
            $table->boolean('sync_tasks')->default(true);
            $table->boolean('sync_goals')->default(true);
            $table->boolean('sync_milestones')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('google_calendar_connections', function (Blueprint $table): void {
            $table->dropColumn(['sync_tasks', 'sync_goals', 'sync_milestones']);
        });
    }
};
