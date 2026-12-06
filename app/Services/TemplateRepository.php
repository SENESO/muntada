<?php

namespace App\Services;

use App\Models\Template;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class TemplateRepository
{
    /** Where edited copies live so the view finder can pick them up. */
    public const DIR = 'framework/muntada-templates';

    public function root(): string
    {
        return storage_path(self::DIR);
    }

    public function path(string $key): string
    {
        return $this->root().'/'.str_replace('.', '/', $key).'.blade.php';
    }

    public function sourcePath(string $key): string
    {
        return resource_path('views/'.str_replace('.', '/', $key).'.blade.php');
    }

    /** Every template shipped with the product, as dotted names. */
    public function keys(): array
    {
        $keys = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());

            if (! str_ends_with($relative, '.blade.php')) {
                continue;
            }

            $keys[] = str_replace('/', '.', substr($relative, 0, -10));
        }

        sort($keys);

        return $keys;
    }

    public function original(string $key): ?string
    {
        $path = $this->sourcePath($key);

        return is_file($path) ? File::get($path) : null;
    }

    public function isModified(string $key): bool
    {
        return Template::where('key', $key)->exists();
    }

    public function content(string $key): ?string
    {
        $override = Template::where('key', $key)->value('content');

        return $override ?? $this->original($key);
    }

    public function save(string $key, string $content, ?int $userId = null): void
    {
        if (! in_array($key, $this->keys(), true)) {
            throw new InvalidArgumentException('That template does not exist.');
        }

        $this->assertCompiles($content);

        Template::updateOrCreate(
            ['key' => $key],
            ['content' => $content, 'updated_by' => $userId],
        );

        $this->write($key, $content);
    }

    public function revert(string $key): void
    {
        Template::where('key', $key)->delete();
        File::delete($this->path($key));
    }

    /** Make sure every stored edit has its file on disk. */
    public function sync(): void
    {
        foreach (Template::all() as $template) {
            $path = $this->path($template->key);

            if (! is_file($path) || File::get($path) !== $template->content) {
                $this->write($template->key, $template->content);
            }
        }
    }

    protected function write(string $key, string $content): void
    {
        $path = $this->path($key);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $content);
    }

    /** Reject a template that would take a page down. */
    public function assertCompiles(string $content): void
    {
        $php = app('blade.compiler')->compileString($content);

        try {
            token_get_all($php, TOKEN_PARSE);
        } catch (\ParseError $e) {
            throw ValidationException::withMessages([
                'content' => 'This template does not compile: '.$e->getMessage(),
            ]);
        }
    }
}
