---
title: One page checkout
description: How every theme styles the one page checkout of the Live One Page Checkout plugin.
sidebar:
  order: 97
---

The [`live_one_page_checkout` plugin](../commands/plugins.md) replaces the checkout steps with a single page
(`/checkout/one-page`) on the channels that enable it. Every theme styles that page like its checkout steps, in both
[color schemes](color-schemes.md): there is nothing to configure.

```bash
castor sylius:add live_one_page_checkout
castor sylius:theme:setup canvas
```

Then tick **Enable one page checkout** in the channel form of the admin (**Configuration > Channels**).

## What the theme changes

- **Header**: the plugin page has a header of its own, which shows the Sylius logo. The theme renders its checkout
  header there instead: its brand (`storefront_brand()`), its category menu and its account link, like on the checkout
  steps.
- **Shipping and payment choices**: each choice is outlined, and the selected one is highlighted with the link color
  of the theme, which keeps a 4.5:1 contrast on its surfaces.
- **Summary**: the summary card is outlined on the page surface, so it stays visible on a dark page, and its loader
  uses the theme colors instead of the Sylius green.
- **Heading**: the page gets a level-one heading for assistive technologies ("Checkout", visually hidden).

The fields, buttons, headings and Bootstrap utilities of the page already follow the theme.

## How it works

The one page checkout styles are shared by every theme (`src/Themes/one_page_checkout/`, installed by
`OpenColibri\Starter\Themes\OnePageCheckout`, like the [color schemes](color-schemes.md) and the
[header layout](header-layout.md)), so a theme does not ship its own copy:

- `config/sylius/twig_hooks/shop/checkout/one_page_checkout.php` turns off the `logo` and `account` hookables of the
  `sylius_live_one_page_checkout.shop.checkout.header` hook and adds `themes_checkout_header`, which renders the
  `sylius_shop.checkout.common.header` hook of the checkout steps: the hookables the theme overrides there show up
  on the one page checkout too. It also adds `themes_checkout_title` (the level-one heading) to
  `sylius_live_one_page_checkout.shop.checkout.one_page.content`. The plugin hookables are turned off with
  `condition: '@=false'` rather than `enabled: false`: the plugin config is loaded after the app one, and its
  `template` would turn them back on. Without the plugin, nothing renders these hooks;
- `_one-page-checkout.scss`, imported at the root of each theme `app.scss`, styles `.sylius-one-page-checkout` from
  Bootstrap's runtime variables (`--bs-border-color`, `--bs-link-color`, `--bs-body-bg`…), which each theme sets for
  both color schemes.

With the [theme-bundle target](../commands/themes.md#one-theme-per-channel), the hooks are generated for each theme
(prefixed with its name), so each channel shows the checkout header of its own theme.

`castor qa:a11y` checks the one page checkout when the channel uses it (the checkout redirects there): see
[Accessibility](../contributing/accessibility.md).
