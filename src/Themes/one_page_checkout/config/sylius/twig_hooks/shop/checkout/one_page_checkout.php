<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

// Shipped with every theme: the one page checkout of the live_one_page_checkout plugin shows the header of the
// checkout steps of the theme (its brand, menu and account links) instead of the Sylius logo, and gets a level-one
// heading. Without the plugin, nothing renders these hooks.
//
// The plugin hookables are turned off with a condition, not with "enabled: false": the plugin config is loaded after
// the app one, and its "template" would turn them back into template hookables.
return App::config([
    'sylius_twig_hooks' => [
        'hooks' => [
            'sylius_live_one_page_checkout.shop.checkout.header' => [
                'logo' => [
                    'template' => '@SyliusShop/checkout/common/header/logo.html.twig',
                    'condition' => '@=false',
                ],
                'account' => [
                    'template' => '@SyliusShop/checkout/common/header/account.html.twig',
                    'condition' => '@=false',
                ],
                'themes_checkout_header' => [
                    'template' => 'shop/checkout/one_page_checkout/header.html.twig',
                    'priority' => 0,
                ],
            ],
            // A level-one heading for assistive technologies, before the flashes and the sections.
            'sylius_live_one_page_checkout.shop.checkout.one_page.content' => [
                'themes_checkout_title' => [
                    'template' => 'shop/checkout/one_page_checkout/title.html.twig',
                    'priority' => 100,
                ],
            ],
        ],
    ],
]);
