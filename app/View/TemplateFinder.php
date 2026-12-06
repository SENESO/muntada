<?php

namespace App\View;

use Illuminate\View\ViewFinderInterface;

/**
 * Looks for an admin-edited copy of a template before falling back to the
 * template shipped in resources/views. Edited copies are materialised by
 * App\Services\TemplateRepository into storage/framework/muntada-templates.
 */
class TemplateFinder implements ViewFinderInterface
{
    public function __construct(protected ViewFinderInterface $inner)
    {
    }

    protected function overridePath(string $name): string
    {
        return storage_path('framework/muntada-templates/'.str_replace('.', '/', $name).'.blade.php');
    }

    public function find($name)
    {
        if (! str_contains($name, '::')) {
            $override = $this->overridePath($name);
            if (is_file($override)) {
                return $override;
            }
        }

        return $this->inner->find($name);
    }

    public function addExtension($extension)
    {
        $this->inner->addExtension($extension);
    }

    public function addLocation($location)
    {
        $this->inner->addLocation($location);
    }

    public function prependLocation($location)
    {
        $this->inner->prependLocation($location);
    }

    public function addNamespace($namespace, $hints)
    {
        $this->inner->addNamespace($namespace, $hints);
    }

    public function prependNamespace($namespace, $hints)
    {
        $this->inner->prependNamespace($namespace, $hints);
    }

    public function replaceNamespace($namespace, $hints)
    {
        $this->inner->replaceNamespace($namespace, $hints);
    }

    public function getHints()
    {
        return $this->inner->getHints();
    }

    public function getPaths()
    {
        return $this->inner->getPaths();
    }

    public function flush()
    {
        $this->inner->flush();
    }
}
