<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Reads and writes the .env file during installation.
 *
 * The package ships with an empty APP_KEY, so the installer has to be able to
 * create one before it can start a session at all. This class is the only
 * place that touches .env.
 */
class Environment
{
    public static function path(): string
    {
        return base_path('.env');
    }

    public static function read(): string
    {
        if (File::exists(static::path())) {
            return File::get(static::path());
        }

        return File::exists(base_path('.env.example')) ? File::get(base_path('.env.example')) : '';
    }

    /** Make sure the application has an encryption key, creating one when needed. */
    public static function ensureAppKey(): string
    {
        $key = (string) config('app.key');

        if ($key !== '') {
            return $key;
        }

        $key = 'base64:'.base64_encode(random_bytes(32));

        static::write(['APP_KEY' => $key]);
        config(['app.key' => $key]);
        app()->forgetInstance('encrypter');

        return $key;
    }

    /** Merge KEY=value pairs into the .env file, creating it from .env.example when missing. */
    public static function write(array $values, ?string $path = null): void
    {
        File::put($path ?? static::path(), static::render(static::read(), $values));
    }

    /** Apply KEY=value pairs to the contents of an .env file. */
    public static function render(string $env, array $values): string
    {
        foreach ($values as $name => $value) {
            $line = $name.'='.static::format((string) $value);
            $pattern = '/^'.preg_quote($name, '/').'=.*$/m';

            if (preg_match($pattern, $env)) {
                $env = preg_replace($pattern, str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $env);
            } else {
                $env = rtrim($env, "\n")."\n".$line."\n";
            }
        }

        return $env;
    }

    protected static function format(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/^[A-Za-z0-9_.:\/@+=-]+$/', $value)) {
            return $value;
        }

        if (! str_contains($value, "'")) {
            return "'".$value."'";
        }

        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }
}
