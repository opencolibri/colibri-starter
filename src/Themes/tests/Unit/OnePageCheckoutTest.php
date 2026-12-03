<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Themes\Tests\Unit;

use OpenColibri\Starter\Themes\OnePageCheckout;
use OpenColibri\Starter\Themes\ThemeBundle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

#[CoversClass(OnePageCheckout::class)]
final class OnePageCheckoutTest extends TestCase
{
    private const HEADER_HOOK = 'sylius_live_one_page_checkout.shop.checkout.header';

    public function testThePluginHeaderRendersTheCheckoutHeaderOfTheTheme(): void
    {
        $hooks = ThemeBundle::readHooks(OnePageCheckout::resourcesDir() . '/config/sylius/twig_hooks/shop/checkout/one_page_checkout.php');

        // A condition, not "enabled: false": the plugin config, loaded after the app one, would turn a hookable
        // without template back on.
        foreach (['logo', 'account'] as $hookable) {
            static::assertSame('@=false', $hooks[self::HEADER_HOOK][$hookable]['condition']);
            static::assertArrayHasKey('template', $hooks[self::HEADER_HOOK][$hookable]);
        }

        $template = $hooks[self::HEADER_HOOK]['themes_checkout_header']['template'];
        static::assertFileExists(OnePageCheckout::resourcesDir() . '/templates/' . $template);
        static::assertStringContainsString("_prefixes: ['sylius_shop.checkout.common']", (string) file_get_contents(OnePageCheckout::resourcesDir() . '/templates/' . $template));
    }

    public function testTheThemeBundleTargetKeepsThePluginHookablesOff(): void
    {
        $pluginLogo = [
            'template' => '@SyliusShop/checkout/common/header/logo.html.twig',
            'priority' => 100,
            'type' => 'template',
            'enabled' => true,
            'component' => null,
            'context' => [],
            'props' => [],
            'configuration' => [],
            'condition' => null,
        ];

        static::assertSame(
            ['template' => '@SyliusShop/checkout/common/header/logo.html.twig', 'priority' => 100, 'condition' => '@=false'],
            ThemeBundle::completeHookable($pluginLogo, ['template' => '@SyliusShop/checkout/common/header/logo.html.twig', 'condition' => '@=false']),
        );
    }

    public function testEveryThemeImportsTheStyles(): void
    {
        $themes = (new Finder())->directories()->in(\dirname(__DIR__, 2) . '/resources')->depth(0);
        static::assertNotEmpty(iterator_to_array($themes));

        foreach ($themes as $theme) {
            static::assertStringContainsString(
                '@import "one-page-checkout";',
                (string) file_get_contents($theme->getPathname() . '/assets/shop/styles/app.scss'),
                \sprintf('The "%s" theme does not import the one page checkout styles.', $theme->getFilename()),
            );
        }

        static::assertFileExists(OnePageCheckout::resourcesDir() . '/assets/shop/styles/_one-page-checkout.scss');
    }
}
