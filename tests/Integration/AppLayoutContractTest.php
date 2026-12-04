<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * The developer (or an agent) may move the entities of the application anywhere under src/, for example by domain.
 * The code the packages ship into the application, and the code they generate there, must keep working: it reaches an
 * entity through its Sylius interface or the sylius.model.<name>.class parameter, never through its class
 * (App\Entity\Product\Product), only the App\ classes the packages ship themselves.
 */
#[CoversNothing]
final class AppLayoutContractTest extends TestCase
{
    public function testPackagesReferenceNoEntityOfTheApplication(): void
    {
        $root = \dirname(__DIR__, 2);
        $files = (new Finder())
            ->files()
            ->in([$root . '/src/*/resources', $root . '/src/*/src'])
            ->exclude('node_modules')
            ->name(['*.php', '*.yaml', '*.yml', '*.twig', '*.xml'])
        ;
        $shipped = [];
        $references = [];

        foreach ($files as $file) {
            // In YAML and in PHP strings, namespace separators may be escaped.
            $code = str_replace('\\\\', '\\', $file->getContents());

            if (preg_match('/^namespace (App(?:\\\\\w+)*);/m', $code, $namespace) && preg_match('/^(?:final |abstract |readonly )*(?:class|interface|trait|enum) (\w+)/m', $code, $class)) {
                $shipped[$namespace[1] . '\\' . $class[1]] = true;
                $shipped[$namespace[1]] = true;
            }

            preg_match_all('/App\\\\Entity(?:\\\\\w+)+/', $code, $matches);

            foreach ($matches[0] as $reference) {
                $references[$reference][] = substr($file->getPathname(), \strlen($root) + 1);
            }
        }

        $violations = [];

        foreach ($references as $reference => $paths) {
            if (!isset($shipped[$reference])) {
                $violations[] = \sprintf('%s in %s', $reference, implode(', ', array_unique($paths)));
            }
        }

        static::assertSame([], $violations, 'Reach the entities of the application through their Sylius interface or the sylius.model.<name>.class parameter.');
    }
}
