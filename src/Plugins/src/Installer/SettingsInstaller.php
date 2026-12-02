<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Plugins\Installer;

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Util\Composer;
use OpenColibri\Starter\Core\Util\Database;
use OpenColibri\Starter\Core\Util\Docker;
use OpenColibri\Starter\Core\Util\Symfony;
use OpenColibri\Starter\Plugins\PluginResourceCopier;

use function Castor\io;

final readonly class SettingsInstaller implements GroupedPluginInstallerInterface
{
    public const string PACKAGE = 'monsieurbiz/sylius-settings-plugin';

    /** The 2.x versions support Sylius 2. */
    public const string CONSTRAINT = '^2.0';

    public const string BUNDLE = 'MonsieurBiz\\SyliusSettingsPlugin\\MonsieurBizSyliusSettingsPlugin';

    public const string MIGRATIONS = 'MonsieurBiz\\SyliusSettingsPlugin\\Migrations';

    public const string LABEL = 'Settings';

    public function name(): string
    {
        return 'settings';
    }

    public function description(): string
    {
        return 'Settings panel in the admin, per channel and locale, for your app and plugins, by Monsieur Biz';
    }

    public function package(): string
    {
        return self::PACKAGE;
    }

    public function group(): string
    {
        return self::DEVELOPER;
    }

    public function __invoke(App $app): void
    {
        io()->title('Adding Settings plugin');

        Composer::allowContribRecipes($app);
        // Its recipe lives on the Monsieur Biz Flex endpoint, not on the contrib one, and the container does not
        // compile without its config: require it without scripts, and clear the cache once its config is there.
        Docker::run($app, \sprintf('composer require %s --no-scripts', escapeshellarg(self::PACKAGE . ':' . self::CONSTRAINT)));
        Symfony::addBundle($app, self::BUNDLE);

        // Its config (resources, Twig hooks, migrations) and its admin routes.
        PluginResourceCopier::copy($app, 'settings');

        Symfony::cacheClear($app);
        // The plugin ships its migrations: the table of the setting values.
        Database::migrate($app);
    }
}
