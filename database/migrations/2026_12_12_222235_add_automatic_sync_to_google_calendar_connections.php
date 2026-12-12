<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('google_calendar_connections', function (Blueprint $table): void {
            $table->boolean('auto_sync')->default(false);
            $table->string('auto_sync_status', 16)->nullable();
            $table->timestamp('auto_sync_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('google_calendar_connections', function (Blueprint $table): void {
            $table->dropColumn(['auto_sync', 'auto_sync_status', 'auto_sync_at']);
        });
    }
};
