<?php

namespace App\Providers;

use App\Merger\ConversationStore;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Nutgram resolves handler arguments with its own container and asks Laravel only for
        // bound ids; binding it here lets Laravel build it and fill its #[Config] argument.
        $this->app->singleton(ConversationStore::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
