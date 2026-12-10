<?php

namespace AnimalInstinct\LaravelBackpackEditorJs\app\Http\Controllers;

use Illuminate\Routing\Controller;

class EditorJsAssetController extends Controller
{
    public const SCRIPT_PATH = __DIR__ . '/../../../resources/assets/js/editor.js';

    /**
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function script()
    {
        return response()->file(self::SCRIPT_PATH, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
