<?php

namespace AnimalInstinct\LaravelBackpackEditorJs\app\Services;

use AnimalInstinct\LaravelBackpackEditorJs\app\Services\Contracts\EditorJsImageUploadServiceContract;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Storage;
use Symfony\Component\HttpFoundation\File\File as SymfonyFile;
use Symfony\Component\HttpFoundation\File\UploadedFile as SymfonyUploadedFile;

class EditorJsImageUploadService implements EditorJsImageUploadServiceContract
{
    public const IMAGE_MIMES = 'jpg,jpeg,png,gif,webp';

    public const URL_TIMEOUT = 15;

    public const URL_CONNECT_TIMEOUT = 5;

    public const URL_USER_AGENT = 'Mozilla/5.0 (compatible; LaravelBackpackEditorJs/0.6; +https://github.com/animalinstinct/laravel-backpack-editorjs)';

    /**
     * @param  \Illuminate\Http\UploadedFile  $file
     * @return string
     */
    public static function upload(UploadedFile $file): string
    {
        return self::storeFile($file);
    }

    /**
     * @param  \Illuminate\Http\File|\Illuminate\Http\UploadedFile  $file
     * @return string
     */
    public static function storeFile(SymfonyFile $file): string
    {
        $path = Storage::disk('public')->putFile('uploads', $file);

        return url(Storage::url($path));
    }

    /**
     * @param  string  $url
     * @return string
     */
    public static function uploadFromUrl(string $url): string
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = trim($parts['host'] ?? '', '[]');

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException('Unsupported image URL.');
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        $ip = self::resolvePublicIp($host);
        $maxKilobytes = self::urlMaxSize();
        $maxBytes = $maxKilobytes * 1024;

        $curl = [
            CURLOPT_MAXFILESIZE => $maxBytes,
            CURLOPT_NOPROGRESS => false,
            CURLOPT_PROGRESSFUNCTION => function ($handle, $downloadTotal, $downloaded) use ($maxBytes) {
                return $downloaded > $maxBytes ? 1 : 0;
            },
        ];

        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            $curl[CURLOPT_RESOLVE] = [$host . ':' . $port . ':' . $ip];
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'editorjs');

        try {
            $response = Http::withoutRedirecting()
                ->withHeaders(['User-Agent' => self::URL_USER_AGENT])
                ->timeout(self::URL_TIMEOUT)
                ->withOptions([
                    'connect_timeout' => self::URL_CONNECT_TIMEOUT,
                    'sink' => $temporaryPath,
                    'curl' => $curl,
                ])
                ->get($url);

            if (!$response->successful()) {
                throw new RuntimeException('Image URL answered with HTTP ' . $response->status() . '.');
            }

            $file = new File($temporaryPath);

            Validator::make(
                ['image' => $file],
                ['image' => 'required|mimes:' . self::IMAGE_MIMES . '|max:' . $maxKilobytes]
            )->validate();

            return self::storeFile($file);
        } finally {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }
    }

    /**
     * @param  string  $host
     * @return string
     */
    private static function resolvePublicIp(string $host): string
    {
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : (gethostbynamel($host) ?: []);

        if ($addresses === []) {
            throw new RuntimeException('Image host could not be resolved.');
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new RuntimeException('Image host is not allowed.');
            }
        }

        return $addresses[0];
    }

    /**
     * @return int
     */
    private static function urlMaxSize(): int
    {
        $configured = (int) config('laravel-backpack-editorjs.image_url_max_size');

        if ($configured > 0) {
            return $configured;
        }

        return (int) floor(SymfonyUploadedFile::getMaxFilesize() / 1024);
    }
}
