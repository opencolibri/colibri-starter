---
title: Your own plugins
description: Register your own plugins in the sylius:add and sylius:remove commands, from your castor.php or a Composer package.
sidebar:
  order: 6
---

The [plugin list](plugins.md) is not closed: you can add your own plugins to `sylius:add` and `sylius:remove`, from
your own `castor.php` (or from any file it `import()`s). Once registered, your plugin is offered in the interactive
prompt of the commands **and** is callable by name on the command line, exactly like a built-in one.

Themes work the same way, see [Your own themes](../themes/custom-themes.md).

## Available attributes

The attributes live in `OpenColibri\Starter\Plugins\Attribute`, take a required `name` argument, and can be put on a
function or on a class.

| Attribute                                                                                     | Command                       | Called when                      |
|-----------------------------------------------------------------------------------------------|-------------------------------|----------------------------------|
| `#[AsPluginInstaller(name: '…', description: '…', package: '…', group: '…', license: '…')]` | `castor sylius:add <name>`    | `sylius:add` picks the plugin    |
| `#[AsPluginRemover(name: '…', description: '…')]`                                             | `castor sylius:remove <name>` | `sylius:remove` picks the plugin |

`name` is the identifier you type on the command line, so keep it shell friendly: lowercase letters and underscores.

The optional `description` is displayed next to the name in the interactive prompt of `sylius:add` and
`sylius:remove`. Omit it and the plugin is listed by its name alone.

The optional `package` of an installer is the Composer package the plugin requires: the [dev-kit](../dev-kit/index.md)
reads it to tell from `composer.json` whether the plugin is installed, and the interactive prompt of `sylius:add` checks
the installed plugins. Omit it for a plugin that requires no package.

The optional `group` of an installer is the category of the plugin, the one the [dev-kit](../dev-kit/index.md) groups
and filters the plugins by: `GroupedPluginInstallerInterface::PAYMENT` (`'payment'`), `SECURITY`, `CATALOG`, `ORDERS`
or `DEVELOPER` (see `PluginCategory`), or a name of your own, shown as its own category. A payment gateway
(`PAYMENT`) is also offered next to Adyen, Stripe, Mollie and PayPal when `castor docker:service:install sylius` asks which
payment gateways to add. A class implements `GroupedPluginInstallerInterface` for the same result.

The optional `license` of an installer is the SPDX identifier of the license of the plugin (`MIT`, `BUSL-1.1`...):
the interactive prompts of `sylius:add` and `sylius:remove` show it in brackets after the description, and the
dev-kit **Plugins** page next to the plugin. A class implements `LicensedPluginInstallerInterface` for the same result.

## Declaring a plugin

### As a function

The most direct option, and a good fit for a plugin living in your `castor.php`:

```php
<?php

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Plugins\Attribute\AsPluginInstaller;
use OpenColibri\Starter\Plugins\Attribute\AsPluginRemover;
use OpenColibri\Starter\Plugins\PluginRemoval;
use OpenColibri\Starter\Core\Util\Assets;
use OpenColibri\Starter\Core\Util\Composer;
use OpenColibri\Starter\Core\Util\Database;
use OpenColibri\Starter\Core\Util\Docker;
use OpenColibri\Starter\Core\Util\Symfony;

use function Castor\io;

#[AsPluginInstaller(name: 'acme_loyalty', description: 'Acme loyalty programme for Sylius', package: 'acme/sylius-loyalty-plugin')]
function install_acme_loyalty(App $app): void
{
    io()->title('Adding the Acme Loyalty plugin');

    Composer::allowContribRecipes($app);
    Docker::run($app, 'composer require acme/sylius-loyalty-plugin');
    Docker::run($app, 'yarn install');
    Database::migrate($app);
    Assets::build($app);
    Symfony::cacheClear($app);
}

#[AsPluginRemover(name: 'acme_loyalty', description: 'Acme loyalty programme for Sylius')]
function remove_acme_loyalty(App $app): void
{
    io()->title('Removing the Acme Loyalty plugin');

    // Rolls back a plugin never committed, or prepares a migration dropping its tables (see Plugin migrations).
    $removal = PluginRemoval::start($app, 'Acme Loyalty', 'acme/sylius-loyalty-plugin', 'Acme\SyliusLoyaltyPlugin\Migrations');

    Composer::allowContribRecipes($app);
    Docker::run($app, 'composer remove acme/sylius-loyalty-plugin');
    Assets::build($app);
    Symfony::cacheClear($app);
    $removal->finish($app);
}
```

It is now part of the plugin commands:

```bash
castor sylius:add acme_loyalty
castor sylius:remove acme_loyalty
```

### As a class

Handy when the plugin needs a bit of logic, or when you would rather not pollute the global function namespace. The
class is instantiated once, without arguments, and called on install or remove:

```php
<?php

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Util\Database;
use OpenColibri\Starter\Core\Util\Docker;
use OpenColibri\Starter\Core\Util\Symfony;
use OpenColibri\Starter\Plugins\Attribute\AsPluginInstaller;

#[AsPluginInstaller(name: 'acme_loyalty', description: 'Acme loyalty programme for Sylius', package: 'acme/sylius-loyalty-plugin')]
final class AcmeLoyaltyInstaller
{
    public function __invoke(App $app): void
    {
        Docker::run($app, 'composer require acme/sylius-loyalty-plugin');
        Database::migrate($app);
        Symfony::cacheClear($app);
    }
}
```

The plugin receives the targeted application as an [`App` instance](../getting-started/toolbox.md), and can use the
[helpers](../getting-started/toolbox.md#helpers) of the core.

## In a Composer package

A plugin of your `castor.php` serves one project. To reuse it across shops, or to share it with your team, put it in
a Composer package: once required in `castor.composer.json`, its plugins show up in `sylius:add` and `sylius:remove`
(interactive prompt included) and in the [dev-kit](../dev-kit/index.md), exactly like the built-in ones. It is how
`opencolibri/starter-plugins` itself is built.

### Layout

```
acme-starter-plugins/
├── composer.json
├── resources/
│   └── loyalty/          copied into the app
└── src/
    ├── functions.php     registers the plugins
    ├── Installer/
    │   └── LoyaltyInstaller.php
    └── Remover/
        └── LoyaltyRemover.php
```

### composer.json

Require `opencolibri/starter-plugins`, autoload your classes, and list `src/functions.php` in `autoload.files`: Castor
loads the Composer autoloader of `castor.composer.json` at boot, so this file runs before Castor looks for listeners.

```json
{
    "name": "acme/starter-plugins",
    "description": "Acme plugins for Colibri Starter",
    "type": "library",
    "require": {
        "php": ">=8.3",
        "opencolibri/starter-plugins": "*"
    },
    "autoload": {
        "psr-4": {
            "Acme\\StarterPlugins\\": "src/"
        },
        "files": [
            "src/functions.php"
        ]
    }
}
```

### The installer and the remover

An installer implements `PluginInstallerInterface` (`name()`, `description()`, `package()` and `__invoke()`), or
`GroupedPluginInstallerInterface` to also give its category with `group()` (see
[the attributes](#available-attributes) for what each value is used for). A remover implements
`OpenColibri\Starter\Core\Component\RemoverInterface`, with the same `name()`. Both receive the targeted
[`App`](../getting-started/toolbox.md) and can use the [helpers](../getting-started/toolbox.md#helpers) of the core.

```php
<?php

declare(strict_types=1);

namespace Acme\StarterPlugins\Installer;

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Util\Assets;
use OpenColibri\Starter\Core\Util\Composer;
use OpenColibri\Starter\Core\Util\Database;
use OpenColibri\Starter\Core\Util\Docker;
use OpenColibri\Starter\Core\Util\Symfony;
use OpenColibri\Starter\Plugins\Installer\GroupedPluginInstallerInterface;

use function Castor\fs;
use function Castor\io;

final readonly class LoyaltyInstaller implements GroupedPluginInstallerInterface
{
    public const string PACKAGE = 'acme/sylius-loyalty-plugin';

    public function name(): string
    {
        return 'acme_loyalty';
    }

    public function description(): string
    {
        return 'Loyalty points and rewards, by Acme';
    }

    public function package(): string
    {
        return self::PACKAGE;
    }

    public function group(): string
    {
        return self::ORDERS;
    }

    public function __invoke(App $app): void
    {
        io()->title('Adding the Acme Loyalty plugin');

        Composer::allowContribRecipes($app);
        Docker::run($app, 'composer require ' . self::PACKAGE);
        // The config and templates the package ships, at the same paths in the app.
        fs()->mirror(\dirname(__DIR__, 2) . '/resources/loyalty', $app->directory());
        Database::migrate($app);
        Assets::build($app);
        Symfony::cacheClear($app);
    }
}
```

```php
<?php

declare(strict_types=1);

namespace Acme\StarterPlugins\Remover;

use Acme\StarterPlugins\Installer\LoyaltyInstaller;
use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Component\RemoverInterface;
use OpenColibri\Starter\Core\Util\Assets;
use OpenColibri\Starter\Core\Util\Composer;
use OpenColibri\Starter\Core\Util\Docker;
use OpenColibri\Starter\Core\Util\Symfony;
use OpenColibri\Starter\Plugins\PluginRemoval;

use function Castor\io;

final readonly class LoyaltyRemover implements RemoverInterface
{
    public function name(): string
    {
        return 'acme_loyalty';
    }

    public function description(): string
    {
        return 'Remove the Acme loyalty plugin and its points, by Acme';
    }

    public function __invoke(App $app): void
    {
        io()->title('Removing the Acme Loyalty plugin');

        $removal = PluginRemoval::start($app, 'Acme Loyalty', LoyaltyInstaller::PACKAGE, 'Acme\SyliusLoyaltyPlugin\Migrations');

        Composer::allowContribRecipes($app);
        Docker::run($app, 'composer remove ' . LoyaltyInstaller::PACKAGE);
        Assets::build($app);
        Symfony::cacheClear($app);
        $removal->finish($app);
    }
}
```

Never change the schema with hand-written SQL in an installer or a remover: reuse `Database` and `PluginRemoval`, as
explained in [Plugin migrations](plugins.md#plugin-migrations).

### Registering the plugins

`src/functions.php` adds the installers and removers once Castor has booted, from a listener:

```php
<?php

declare(strict_types=1);

namespace Acme\StarterPlugins;

use Acme\StarterPlugins\Installer\LoyaltyInstaller;
use Acme\StarterPlugins\Remover\LoyaltyRemover;
use Castor\Attribute\AsListener;
use Castor\Event\AfterBootEvent;
use OpenColibri\Starter\Plugins\Tasks\PluginTasks;

#[AsListener(AfterBootEvent::class)]
function register_plugins(AfterBootEvent $event): void
{
    PluginTasks::addInstaller(new LoyaltyInstaller());
    PluginTasks::addRemover(new LoyaltyRemover());
}
```

Keep the functions of this file in your own namespace, so they never clash with the ones of another package.

#### Why not the attributes?

`#[AsPluginInstaller]` and `#[AsPluginRemover]` are found by scanning the functions and the classes **already loaded**
when Castor boots. In a package:

- **on a function** of `src/functions.php`, they work: the file is loaded by Composer, so its functions are declared;
- **on a class**, they do not: Composer only loads a class when it is first used, so the scan never sees it, and the
  plugin silently does not show up. Register classes with `PluginTasks::addInstaller()` / `addRemover()`, as above.

### Using the package

During development, point `castor.composer.json` to your local copy with a `path` repository, symlinked so your edits
apply at once:

```json
{
    "require": {
        "opencolibri/starter": "@dev",
        "acme/starter-plugins": "@dev"
    },
    "repositories": [
        {
            "type": "path",
            "url": "../acme-starter-plugins",
            "options": {
                "symlink": true
            }
        }
    ]
}
```

```bash
castor composer update acme/starter-plugins
```

Once published (on Packagist, or in a private Git repository declared with a `vcs` repository), require it like any
package:

```bash
castor composer require acme/starter-plugins
```

The plugin is then available in every Sylius service of the project:

```bash
castor sylius:add acme_loyalty
castor sylius:remove acme_loyalty
```

## Good to know

- **Plugins are discovered at boot.** Castor scans the functions and classes it has loaded, once, when the
  application starts. Put them in your `castor.php`, or in a file added with `import(__DIR__ . '/…')`: a class living in
  a file nobody imports is never seen. In a package, a class is loaded only when first used: register it
  [from a listener](#registering-the-plugins).
- **Names are unique.** The `name` is the CLI argument and the label of the interactive prompt. Registering it twice,
  or reusing a built-in name, replaces the previous plugin. In a package, prefix yours with your vendor
  (`acme_loyalty`).
- **Pair your installers with removers.** `sylius:remove` warns when the remover is missing.
- **Classes must be constructible and callable.** They are instantiated with no arguments and must expose an
  `__invoke()` method; a constructor with required arguments, or a class without `__invoke()`, fails at boot with a
  configuration error.
- **A plugin can also be a task.** Nothing prevents you from adding `#[AsTask]` next to the attribute, if you want
  the very same code to be reachable as a standalone command. A package registers
  [its own tasks](custom-tasks.md) in `TaskProviderRegistry`, from the same `functions.php`.
