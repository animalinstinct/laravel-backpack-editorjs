<?php

use AnimalInstinct\LaravelBackpackEditorJs\app\Http\Controllers\EditorJsAssetController;
use AnimalInstinct\LaravelBackpackEditorJs\app\Http\Controllers\EditorJSImageUploadController;
use Illuminate\Support\Facades\Route;

Route::get('editorjs/editor.js', [EditorJsAssetController::class, 'script'])->name('editorjs.script');

Route::group([
    'prefix'     => 'editorjs',
    'middleware' => ['web', config('backpack.base.middleware_key', 'admin')],
], function () {
    Route::post('/uploadFile', [EditorJSImageUploadController::class, 'uploadFile']);
    Route::post('/uploadUrl', [EditorJSImageUploadController::class, 'uploadUrl']);
});
