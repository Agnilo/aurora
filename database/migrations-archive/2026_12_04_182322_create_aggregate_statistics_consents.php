<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('aggregate_statistics_consents', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->timestamp('consented_at');
            $table->unsignedBigInteger('first_bucket');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aggregate_statistics_consents');
    }
};
