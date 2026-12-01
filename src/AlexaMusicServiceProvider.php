<?php

namespace Rbosc\MusicDir;

use Illuminate\Support\ServiceProvider;

class AlexaMusicServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->publishes([
            __DIR__.'/../config/alexa.php' => config_path('alexa.php'),
        ], 'config');
    }

    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/alexa.php', 'alexa'
        );
    }
}
