<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('legal_document_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('version', 64)->unique();
            $table->string('locale', 2);
            $table->longText('terms_markdown');
            $table->longText('privacy_markdown');
            $table->timestamp('created_at');
        });
        Schema::create('user_legal_confirmations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('legal_document_version_id')->constrained()->restrictOnDelete();
            $table->boolean('is_preview');
            $table->timestamp('confirmed_at');
            $table->unique(['user_id', 'legal_document_version_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_legal_confirmations');
        Schema::dropIfExists('legal_document_versions');
    }
};
