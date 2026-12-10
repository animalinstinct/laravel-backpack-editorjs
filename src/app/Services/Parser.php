<?php

namespace AnimalInstinct\LaravelBackpackEditorJs\app\Services;

use EditorJS\EditorJS;
use EditorJS\EditorJSException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\View;

class Parser
{
    /**
     * Render the given editorjs data.
     *
     * @param  string|null  $value JSON string from EditorJS
     * @return string|null HTML output or null for invalid input
     */
    public static function render(?string $value)
    {
        if ($value === null || !self::isValidJson($value)) {
            return $value;
        }

        $decodedValue = json_decode($value, true);
        $data = self::extractTranslatedData($decodedValue);

        if (self::hasBlocks($data)) {
            return self::renderBlocks(is_array($data) ? json_encode($data) : $data);
        }

        return $data;
    }

    /**
     * Extract translated content based on current locale.
     *
     * @param  mixed  $decodedValue
     * @return mixed
     */
    private static function extractTranslatedData($decodedValue)
    {
        if (!is_array($decodedValue) || isset($decodedValue['blocks'])) {
            return $decodedValue;
        }

        foreach ([app()->getLocale(), config('app.fallback_locale')] as $locale) {
            if ($locale !== null && isset($decodedValue[$locale]) && $decodedValue[$locale] !== '') {
                return $decodedValue[$locale];
            }
        }

        return '';
    }

    /**
     * Render blocks from EditorJS data.
     *
     * @param  string  $data
     * @return string
     */
    private static function renderBlocks($data)
    {
        $configJson = json_encode(config('laravel-backpack-editorjs.config') ?: []);

        try {
            $blocks = (new EditorJS($data, $configJson))->getBlocks();
        } catch (EditorJSException $e) {
            Log::warning('Editor.js content rejected: ' . $e->getMessage());

            return '';
        }

        $renderedBlocks = [];

        foreach ($blocks as $block) {
            $viewName = "laravel-backpack-editorjs::blocks." . Str::snake($block['type'], '-');

            if (!View::exists($viewName)) {
                $viewName = 'laravel-backpack-editorjs::blocks.not-found';
            }

            $renderedBlocks[] = View::make($viewName, ['data' => $block['data']])->render();
        }

        return implode($renderedBlocks);
    }

    /**
     * Check if given string is valid JSON.
     *
     * @param string $string
     * @return bool
     */
    private static function isValidJson(string $string): bool
    {
        if (empty($string)) {
            return false;
        }

        json_decode($string);
        return (json_last_error() == JSON_ERROR_NONE);
    }

    /**
     * Check if the given data has 'blocks' key.
     *
     * @param mixed $data
     * @return bool
     */
    private static function hasBlocks($data): bool
    {
        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        return is_array($data) && isset($data['blocks']);
    }
}
