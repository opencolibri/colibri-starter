<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Plugins\Remover;

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Component\RemoverInterface;
use OpenColibri\Starter\Core\Util\Composer;
use OpenColibri\Starter\Core\Util\Docker;
use OpenColibri\Starter\Core\Util\Symfony;
use OpenColibri\Starter\Plugins\Installer\SettingsInstaller;
use OpenColibri\Starter\Plugins\PluginRemoval;

use function Castor\finder;
use function Castor\fs;
use function Castor\io;

final readonly class SettingsRemover implements RemoverInterface
{
    public function name(): string
    {
        return 'settings';
    }

    public function description(): string
    {
        return 'Remove the Settings plugin and the setting values, by Monsieur Biz';
    }

    public function __invoke(App $app): void
    {
        io()->title('Removing Settings plugin');

        // Rolls back a plugin that never left this application, or prepares the migration dropping its table. The
        // migrations the plugin ships are written for MySQL only: roll them back with a generated one.
        $removal = PluginRemoval::start($app, SettingsInstaller::LABEL, SettingsInstaller::PACKAGE, SettingsInstaller::MIGRATIONS, rollbackWithDiff: true);

        Composer::allowContribRecipes($app);

        foreach (finder()->files()->in(\dirname(__DIR__, 2) . '/resources/settings') as $file) {
            fs()->remove($app->directory() . '/' . $file->getRelativePathname());
        }

        $bundles = $app->directory() . '/config/bundles.php';
        $content = fs()->readFile($bundles);
        $replaced = preg_replace(\sprintf('/^\s*%s::class\s*=>.*\R/m', preg_quote(SettingsInstaller::BUNDLE, '/')), '', $content);

        if (null !== $replaced && $replaced !== $content) {
            fs()->dumpFile($bundles, $replaced);
        }

        // The settings the shop declared (monsieurbiz_sylius_settings in its own config) stay: remove them first, or
        // the container no longer compiles.
        Docker::run($app, 'composer remove ' . SettingsInstaller::PACKAGE);
        Symfony::cacheClear($app);
        $removal->finish($app);
    }
}
