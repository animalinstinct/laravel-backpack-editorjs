<?php

namespace AnimalInstinct\LaravelBackpackEditorJs;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class LaravelBackpackEditorJsServiceProvider extends ServiceProvider
{
    public function boot()
    {
        config(['laravel-backpack-editorjs.context' => 'default']);

        $this->loadRoutes();
        $this->loadViewsFrom(__DIR__ . '/resources/views', 'laravel-backpack-editorjs');
        $this->app->booted(function () {
            View::addNamespace('crud', __DIR__ . '/resources/views/crud');
        });
        $this->publishFiles();
    }

    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/config/laravel-backpack-editorjs.php', 'laravel-backpack-editorjs');
        $this->commands($this->commands);
    }

    protected $commands = [
        \AnimalInstinct\LaravelBackpackEditorJs\app\Console\Commands\Install::class
    ];

    public function publishFiles()
    {
        $views = [__DIR__ . '/resources/views/crud' => resource_path('views/vendor/backpack/crud')];
        $config = [__DIR__ . '/config/laravel-backpack-editorjs.php' => config_path('laravel-backpack-editorjs.php')];

        $this->publishes($views, 'editorjs-views');
        $this->publishes($config, 'editorjs-config');
    }

    public function loadRoutes()
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/upload.php');
    }
}
