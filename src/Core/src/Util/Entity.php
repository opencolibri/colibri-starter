<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Core\Util;

use OpenColibri\Starter\Core\App;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use Symfony\Component\Finder\Finder;

/**
 * Finds the entities of the application by the Sylius model they extend, wherever they live under src/, the way the
 * Sylius Rector rules target them.
 */
final readonly class Entity
{
    /**
     * The path, relative to the application, of the concrete class of src/ that extends this model, directly or
     * through other classes of src/.
     *
     * @throws \RuntimeException when no class of src/, or several, extend it
     */
    public static function extending(App $app, string $model): string
    {
        return self::find($app, $model) ?? throw new \RuntimeException(\sprintf('No class of src/ extends "%s".', $model));
    }

    /**
     * Like extending(), for an entity the application may not have: null when no class of src/ extends this model.
     *
     * @throws \RuntimeException when several classes of src/ extend it
     */
    public static function find(App $app, string $model): ?string
    {
        $parents = self::parents($app);
        $found = [];

        foreach ($parents as $class => ['path' => $path, 'abstract' => $abstract]) {
            if ($abstract || !self::inherits($parents, $class, $model)) {
                continue;
            }

            // An application class extending this one is the entity: Sylius maps the most derived class.
            foreach ($parents as ['parent' => $other]) {
                if ($other === $class) {
                    continue 2;
                }
            }

            $found[$class] = $path;
        }

        if (\count($found) > 1) {
            throw new \RuntimeException(\sprintf('Several classes of src/ extend "%s": %s.', $model, implode(', ', array_keys($found))));
        }

        return [] === $found ? null : reset($found);
    }

    /**
     * @param array<string, array{parent: ?string, path: string, abstract: bool}> $parents
     */
    private static function inherits(array $parents, string $class, string $model): bool
    {
        $seen = [];

        while (null !== ($parent = $parents[$class]['parent'] ?? null) && !isset($seen[$parent])) {
            if (strcasecmp($parent, $model) === 0) {
                return true;
            }

            $seen[$parent] = true;
            $class = $parent;
        }

        return false;
    }

    /**
     * Every class of src/ with the class it extends.
     *
     * @return array<string, array{parent: ?string, path: string, abstract: bool}>
     */
    private static function parents(App $app): array
    {
        $directory = $app->directory() . '/src';

        if (!is_dir($directory)) {
            return [];
        }

        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $finder = new NodeFinder();
        $parents = [];

        foreach ((new Finder())->files()->in($directory)->name('*.php')->sortByName() as $file) {
            $code = $file->getContents();

            // Most files of src/ are not classes extending another: skip parsing them.
            if (!str_contains($code, 'extends')) {
                continue;
            }

            try {
                $ast = $parser->parse($code) ?? [];
            } catch (\PhpParser\Error) {
                continue;
            }

            $ast = (new NodeTraverser(new NameResolver()))->traverse($ast);

            foreach ($finder->findInstanceOf($ast, Class_::class) as $class) {
                if (null === $class->namespacedName) {
                    continue;
                }

                $parents[$class->namespacedName->toString()] = [
                    'parent' => $class->extends?->toString(),
                    'path' => 'src/' . $file->getRelativePathname(),
                    'abstract' => $class->isAbstract(),
                ];
            }
        }

        return $parents;
    }
}
