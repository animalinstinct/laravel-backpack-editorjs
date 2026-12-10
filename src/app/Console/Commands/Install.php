<?php

namespace AnimalInstinct\LaravelBackpackEditorJs\app\Console\Commands;

use Illuminate\Console\Command;

class Install extends Command
{
    protected $signature = 'backpack-editorjs:install';

    protected $description = 'Install the Laravel Backpack EditorJS package';

    public function handle()
    {
        $this->info('Backpack EditorJS needs no publishing: the package serves its editor script, field view and config.');
        $this->line('To customise them, publish them with:');
        $this->line('  php artisan vendor:publish --provider="AnimalInstinct\LaravelBackpackEditorJs\LaravelBackpackEditorJsServiceProvider" --tag=editorjs-views');
        $this->line('  php artisan vendor:publish --provider="AnimalInstinct\LaravelBackpackEditorJs\LaravelBackpackEditorJsServiceProvider" --tag=editorjs-config');
    }
}
