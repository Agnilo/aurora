<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('points_log', function (Blueprint $table): void {
            $table->index(['type', 'created_at', 'user_id'], 'points_log_admin_activity_idx');
        });
    }

    public function down(): void
    {
        Schema::table('points_log', function (Blueprint $table): void {
            $table->dropIndex('points_log_admin_activity_idx');
        });
    }
};
