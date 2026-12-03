<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Themes;

use OpenColibri\Starter\Core\App;
use Symfony\Component\Finder\Finder;

use function Castor\fs;

/**
 * The one page checkout of the live_one_page_checkout plugin, in the look of every theme.
 *
 * The plugin page has a header hook of its own, which shows the Sylius logo: the shared hook config renders the
 * header of the checkout steps of the theme there instead. _one-page-checkout.scss styles its sections, its shipping
 * and payment choices and its summary card from Bootstrap's runtime variables, so it follows the palette of each
 * theme in both color schemes. Without the plugin, nothing renders the hook and the styles match nothing.
 *
 * Every theme installer calls install(), every theme remover calls remove(), like ColorScheme.
 */
final readonly class OnePageCheckout
{
    /** Outside resources/, which only holds themes (one directory each). */
    public static function resourcesDir(): string
    {
        return \dirname(__DIR__) . '/one_page_checkout';
    }

    public static function install(App $app): void
    {
        foreach ((new Finder())->files()->in(self::resourcesDir()) as $file) {
            fs()->copy($file->getPathname(), $app->directory() . '/' . $file->getRelativePathname(), true);
        }
    }

    public static function remove(App $app): void
    {
        foreach ((new Finder())->files()->in(self::resourcesDir()) as $file) {
            fs()->remove($app->directory() . '/' . $file->getRelativePathname());
        }
    }
}
