<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Themes\Installer;

use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Component\InstallerInterface;
use OpenColibri\Starter\Core\Storefront\Brand;
use OpenColibri\Starter\Core\Storefront\Hero;
use OpenColibri\Starter\Core\Util\Assets;
use OpenColibri\Starter\Core\Util\Docker;
use OpenColibri\Starter\Core\Util\Javascript;
use OpenColibri\Starter\Core\Util\Symfony;
use OpenColibri\Starter\Core\Util\Yaml;
use OpenColibri\Starter\Themes\ColorScheme;
use OpenColibri\Starter\Themes\HeaderLayout;
use OpenColibri\Starter\Themes\OnePageCheckout;

use function Castor\finder;
use function Castor\fs;

final class CanvasInstaller implements InstallerInterface
{
    public function name(): string
    {
        return 'canvas';
    }

    public function description(): ?string
    {
        return 'https://github.com/opencolibri/starter/blob/main/docs/themes/canvas.md';
    }

    public function __invoke(App $app): void
    {
        Yaml::import($app, 'config/packages/_sylius.yaml', '../sylius/twig_hooks/**/**.php');
        Hero::install($app);
        Brand::install($app);
        ColorScheme::install($app);
        OnePageCheckout::install($app);
        HeaderLayout::install($app, $this->name());

        $resourcesDir = \dirname(__DIR__, 2) . '/resources/canvas';

        foreach (finder()->files()->in($resourcesDir)->files() as $file) {
            fs()->copy($resourcesDir . '/' . $file->getRelativePathname(), $app->directory() . '/' . $file->getRelativePathname());
        }

        Javascript::addImport($app, 'assets/shop/entrypoint.js', './styles/app.scss');

        Assets::install($app);
        Assets::build($app);
        Symfony::cacheClear($app);
    }
}
