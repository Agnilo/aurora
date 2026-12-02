<?php

namespace App\Providers;

use App\Services\TranslationService;
use Illuminate\Support\ServiceProvider;

class TranslationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TranslationService::class, fn() => new TranslationService());
        $this->app->alias(TranslationService::class, 'translation');
    }
}
