<?php

namespace App\Translation;

use App\Support\SiteTexts;
use Illuminate\Contracts\Translation\Loader;

/**
 * Loads translations from the language files, then lays the admin's changed
 * site texts (Admin → Site texts) over the JSON lines, so __() returns them.
 */
class SiteTextLoader implements Loader
{
    public function __construct(private Loader $files) {}

    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->files->load($locale, $group, $namespace);

        return $group === '*' && $namespace === '*'
            ? SiteTexts::apply($locale, $lines)
            : $lines;
    }

    public function addNamespace($namespace, $hint)
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->files->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->files->namespaces();
    }

    /**
     * Anything else the file loader offers (e.g. addPath) still works.
     *
     * @param  array<int, mixed>  $arguments
     */
    public function __call(string $method, array $arguments): mixed
    {
        return $this->files->{$method}(...$arguments);
    }
}
