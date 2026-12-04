<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Core\Util;

use OpenColibri\Starter\Core\App;
use Symfony\Component\Finder\Finder;

/**
 * Finds a class of the application wherever it lives under src/, for the classes a task generates once and changes
 * afterwards: the developer may move them to another directory (and namespace) of src/.
 */
final readonly class AppClass
{
    /**
     * The path, relative to the application, of the class of src/ with this short name (PSR-4: its file name), or
     * null when there is none.
     *
     * @throws \RuntimeException when several classes of src/ have this name
     */
    public static function find(App $app, string $name): ?string
    {
        $directory = $app->directory() . '/src';

        if (!is_dir($directory)) {
            return null;
        }

        $paths = [];

        foreach ((new Finder())->files()->in($directory)->name($name . '.php')->sortByName() as $file) {
            $paths[] = 'src/' . $file->getRelativePathname();
        }

        if (\count($paths) > 1) {
            throw new \RuntimeException(\sprintf('Several classes of src/ are named "%s": %s.', $name, implode(', ', $paths)));
        }

        return $paths[0] ?? null;
    }

    /**
     * The paths, relative to the application, of the PHP files of src/ that contain this text.
     *
     * @return list<string>
     */
    public static function containing(App $app, string $text): array
    {
        $directory = $app->directory() . '/src';

        if (!is_dir($directory)) {
            return [];
        }

        $paths = [];

        foreach ((new Finder())->files()->in($directory)->name('*.php')->contains($text)->sortByName() as $file) {
            $paths[] = 'src/' . $file->getRelativePathname();
        }

        return $paths;
    }

    /**
     * The namespace of a file of src/, by the PSR-4 mapping of sylius-standard (App\ on src/).
     */
    public static function namespaceOf(string $path): string
    {
        $directory = \dirname($path);

        if ('src' !== $directory && !str_starts_with($directory, 'src/')) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a file of src/.', $path));
        }

        return rtrim('App\\' . str_replace('/', '\\', substr($directory, 4)), '\\');
    }
}
