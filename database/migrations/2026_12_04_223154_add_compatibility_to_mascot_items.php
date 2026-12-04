<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('mascot_items', function (Blueprint $table) {
            $table->string('compatibility', 10)->default('mixed')->index();
        });
    }

    public function down(): void
    {
        Schema::table('mascot_items', function (Blueprint $table) {
            $table->dropIndex(['compatibility']);
        });
        Schema::table('mascot_items', function (Blueprint $table) {
            $table->dropColumn('compatibility');
        });
    }
};
