# Laravel Backpack EditorJs field

Package adds the editorjs field to the Laravel Backpack admin panel.

https://github.com/animalinstinct/laravel-backpack-editorjs

## Dependencies

codex-team/editor.js - [Server-side implementation sample for the Editor.js](https://github.com/editor-js/editorjs-php). It contains data validation, HTML sanitization and converts output from Editor.js to the Block objects.

## Installation

```bash
composer require animalinstinct/laravel-backpack-editorjs
```

The service provider is registered by package auto-discovery. Nothing has to be published: the package serves the editor script from the `editorjs.script` route (`GET /editorjs/editor.js`), registers the `editorjs` field view as a fallback in Backpack's `crud` view namespace and merges its config.

## Configuration

Add the middleware to the Backpack base config. It sets the context so the Editor.js parser is not used on the Backpack routes.

```php
    'middleware_class' => [
        //...
        \AnimalInstinct\LaravelBackpackEditorJs\app\Http\Middlewares\SetEditorJsParserContext::class,
        //...
    ]
```

### Customisation

Publish the field view or the config only when you need to change them. A published copy overrides the package version.

```bash
php artisan vendor:publish --provider="AnimalInstinct\LaravelBackpackEditorJs\LaravelBackpackEditorJsServiceProvider" --tag=editorjs-views
php artisan vendor:publish --provider="AnimalInstinct\LaravelBackpackEditorJs\LaravelBackpackEditorJsServiceProvider" --tag=editorjs-config
```

### Upgrading from 0.5 or earlier

Delete the copies published by the old install command, so the package versions are used:

- `config/laravel-backpack-editorjs.php`
- `resources/views/vendor/backpack/crud/fields/editorjs.blade.php`
- `public/packages/editorjs/`

Then run `php artisan config:clear` and `php artisan view:clear`.

## Usage

In the Backpack controllers, use 'editorjs' as a field type

```php
//YourAnyCrudController.php

$this->crud->addField([
    'name' => 'description',
    'label' => 'Description',
    'type' => 'editorjs',
]);
```
In the model import the trait, use it, and declare the fields would be used as editorjs fields for the parser could do it's job.

```php
//YourAnyModel.php

// Import the trait
use AnimalInstinct\LaravelBackpackEditorJs\app\Models\Traits\HasEditorJsFields;

// Use it in the model
use HasEditorJsFields;

// Declare the fields
protected $editorJsFields = ['description','anyfield'];
```

### Backup fields

The backup field will be used if the field value is not a valid JSON (for cases when you have another editor before and desire to save it as is). To set that kind a field import EditorJsField trait, use it in your CrudController, the call the trait method EditorJsField::withBackup() in the field type.

The first argument is a current model, then field name and backup field to show instead.

```php
//YourAnyCrudController.php
use AnimalInstinct\LaravelBackpackEditorJs\app\Http\Controllers\Traits\EditorJsField;

use EditorJsField;

$this->crud->addField([
    'name' => 'description',
    'label' => 'Description',
    'type' => EditorJsField::withBackup($this->crud->getCurrentEntry(), 'description', 'ckeditor'),
]);
```
### Translations

For a field stored as a locale-keyed JSON object (for example with `spatie/laravel-translatable`), the parser renders the current locale. When the current locale has no value, it renders `app.fallback_locale`; when that is missing too, it renders an empty string.

### Image upload by URL

The Image tool's "paste a link" action posts to `POST /editorjs/uploadUrl` (admin middleware). The server downloads the image and stores it on the `public` disk under `uploads/`, the same way as a file upload.

- Allowed types: jpg, jpeg, png, gif, webp (no SVG).
- Size limit in kilobytes: `EDITORJS_IMAGE_URL_MAX_SIZE` in `.env`. Without it, PHP's `upload_max_filesize` is used.
- Redirects are not followed: paste the final image URL.
- Hosts that resolve to private, loopback, link-local or reserved addresses are refused.

## Changelog

### 0.6.1

- Image upload by URL sends a browser-compatible `User-Agent`; hosts such as Wikimedia answered the default Guzzle agent with HTTP 403.

### 0.6.0

- Editor.js fields fall back to `app.fallback_locale` when the current locale has no translation, instead of failing or printing raw JSON.
- `null` field values no longer fail in the parser.
- Image upload by URL (`POST /editorjs/uploadUrl`).
- New config key `image_url_max_size` (`EDITORJS_IMAGE_URL_MAX_SIZE`); the package config is now merged, so it applies without re-publishing.
- Inline formatting in header, list, quote, table and image caption blocks renders as formatting instead of escaped tags; headers allow `<i>` and `<b>`.
- Content that `editorjs-php` rejects renders empty and is logged as a warning instead of failing the page with a 500.
- File uploads no longer accept SVG.
- Upload endpoints are built from the current request host instead of `app.url`.
- The editor script, field view and config are served by the package; the published copies are no longer needed. The `js` publish tag is removed, and `views` / `config` are renamed to `editorjs-views` / `editorjs-config`.
- The install command publishes nothing and lives in the PSR-4 namespace `...\app\Console\Commands`.
- `composer.json` declares the PHP, Laravel and Backpack versions it supports.
