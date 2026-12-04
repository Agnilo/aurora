<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('account_asset_deletions', function (Blueprint $table): void {
            $table->id();
            $table->string('path')->unique();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        if (DB::table('account_asset_deletions')->exists()) {
            throw new \RuntimeException('Finish pending account asset deletions before rolling back.');
        }
        Schema::dropIfExists('account_asset_deletions');
    }
};
