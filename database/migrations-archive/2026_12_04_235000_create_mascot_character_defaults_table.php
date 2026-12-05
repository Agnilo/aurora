<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mascot_character_defaults', function (Blueprint $table) {
            $table->string('character', 16);
            $table->string('slot', 32);
            $table->string('item_key', 120);
            $table->primary(['character', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mascot_character_defaults');
    }
};
