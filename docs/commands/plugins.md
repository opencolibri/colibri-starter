---
title: Add or remove plugins
description: Install or uninstall Sylius plugins with a single command.
sidebar:
  order: 1
---

Install or uninstall Sylius plugins with simple commands. Provided by `opencolibri/starter-plugins`.

## Add plugins

A single command to add all the Sylius plugins you need (`sylius:add` is an alias of `sylius:plugin:add`):

```bash
castor sylius:add cms invoicing refund
```

![Adding multiple Sylius plugins with the sylius add command](../images/sylius-add-plugins.svg)

The plugins come by category, the ones the [dev-kit](../dev-kit/index.md) **Plugins** page groups and filters them by.
Their descriptions are the ones displayed next to each plugin in the interactive prompt, and end with the vendor
of the plugin, to credit its authors. The **License** column gives the license of each plugin, also shown in brackets
in the interactive prompt and next to the plugin in the dev-kit: check it before you deploy a plugin, a source-available
license (`BUSL-1.1`) restricts its production use.

### Payment gateways

Added and removed with the same commands:

```bash
castor sylius:add stripe
castor sylius:remove paypal
```

| Plugin | Package                        | Description                                                                      | License |
|--------|--------------------------------|----------------------------------------------------------------------------------|---------|
| adyen  | `sylius/adyen-plugin`          | Adyen payment gateway (cards, Apple Pay, Google Pay...), by Sylius               | `MIT`   |
| mollie | `sylius/mollie-plugin`         | Mollie payment gateway (cards, iDEAL, Bancontact, Klarna...), by Sylius          | `MIT`   |
| paypal | `sylius/paypal-plugin`         | PayPal payment gateway (PayPal Commerce Platform), by Sylius                     | `MIT`   |
| stripe | `flux-se/sylius-stripe-plugin` | Stripe payment gateway (Checkout, Payment Element, express checkout), by FLUX-SE | `MIT`   |

Once a gateway is added, create its payment method in the admin (**Configuration > Payment methods**) with your
account credentials. `castor docker:service:install sylius` also asks which payment gateways the new shop should have
(all of them by default): Sylius-Standard 2.3+ already requires Adyen, Stripe, Mollie and PayPal, so the ones you do
not pick are removed with `sylius:remove`, and the picked ones it lacks are added with `sylius:add`.

`adyen` installs `sylius/adyen-plugin` (and `sylius/refund-plugin`, which it requires): its contrib recipe imports its
config and routes, imports the plugin assets in the shop and admin entrypoints and adds the Adyen Web drop-in
(`@adyen/adyen-web`); the install wires the commodity code onto the `ProductVariant` entity, runs the plugin migrations
and builds the assets. Apple Pay and Google Pay are enabled in your Adyen Customer Area, then shown by the drop-in and the
express checkout buttons of the cart and product pages. The plugin sends telemetry data to Sylius (see its
`TELEMETRY_POLICY.md`). `sylius:remove adyen` rolls back its migrations and keeps the Refund plugin.

### Security and privacy

Protect the accounts and the forms, and handle personal data.

| Plugin    | Description                                                                                   | License    |
|-----------|-----------------------------------------------------------------------------------------------|------------|
| 2fa       | Two-factor authentication (authenticator app or email) for admin and shop users, by bitExpert | `MIT`      |
| altcha    | Add ALTCHA (self-hosted, privacy-friendly captcha) to customer registration, by tito10047     | `MIT`      |
| gdpr      | GDPR plugin for Sylius, by Synolia                                                            | `EUPL-1.2` |
| recaptcha | Add Google reCAPTCHA v3 to customer registration, by karser                                   | `MIT`      |

### Catalog and content

Pages, media, SEO and product bundles around the catalog.

| Plugin         | Description                                                           | License |
|----------------|-----------------------------------------------------------------------|---------|
| cms            | CMS plugin for Sylius applications, by Sylius                         | `MIT`   |
| media          | Media management bundle for Symfony applications, by JoliCode         | `MIT`   |
| product_bundle | Product bundle for Sylius, by Sylius                                  | `MIT`   |
| seo            | SEO metadata, OpenGraph, noindex rules and rich snippets, by Dedi     | `MIT`   |
| sitemap        | XML sitemap of the products, taxons and static pages, by Stefan Doorn | `MIT`   |

`seo` installs `dedi/sylius-seo-plugin`: metadata and OpenGraph for the channels, products, taxons and any shop URL
(**Marketing > SEO**), noindex rules, canonical and hreflang links, breadcrumb and product rich snippets, and Google
Analytics or Tag Manager per channel. It wires its interfaces and traits onto the `Product`, `ProductVariant`, `Taxon`
and `Channel` entities (the product and taxon descriptions and the first product image are the default metadata),
migrates its tables and columns, and overrides the shop layout
(`templates/bundles/SyliusShopBundle/shared/layout/base.html.twig`) for the SEO title: pages keep their own title when
no SEO content gives one.

`sitemap` installs `stefandoorn/sitemap-plugin`: `/sitemap.xml` redirects to `/sitemap_index.xml`, which links one
sitemap per provider (products and taxons with their hreflang alternates and images, the homepage and the contact
page). It adds no table: its contrib recipe registers the bundle and imports its config and routes. The sitemaps are
files, generated per channel in `var/sitemap` by the install, then by `bin/console sylius:sitemap:generate`: run it on
a schedule (once a day, say) in production, so new products show up. Their URLs take the channel hostname, and the
scheme of `DEFAULT_URI` (`http://localhost` in `.env`): set it to your `https://` URL in production, or the sitemaps
list `http://` URLs. `sylius:remove sitemap` also deletes the generated files.

### Orders and customers

What happens after the checkout, and what customers keep.

| Plugin                 | Description                                                                             | License    |
|------------------------|-----------------------------------------------------------------------------------------|------------|
| eu_vat                 | EU VAT number on addresses, checked with VIES, and the reverse charge rule, by FLUX-SE  | `MIT`      |
| invoicing              | Invoicing plugin for Sylius, by Sylius                                                  | `MIT`      |
| live_one_page_checkout | Checkout on a single page, updated live, enabled per channel, by Sylius                 | `BUSL-1.1` |
| refund                 | Basic refunds functionality for Sylius, by Sylius                                       | `MIT`      |
| terms                  | Terms checkboxes on checkout, registration and contact, and a page per terms, by Setono | `MIT`      |
| wishlist               | Wishlist plugin for Sylius, by Sylius                                                   | `MIT`      |

`eu_vat` installs `flux-se/sylius-eu-vat-plugin`: a VAT number field on the addresses (checkout, address book, admin
order), checked against the European Commission VIES service, and the reverse charge rule: a customer of another
member state with a valid VAT number pays no VAT. It wires its interfaces and traits onto the `Channel` and `Address`
entities and runs the migration the plugin ships. Each channel gets a base country, the country of its billing data,
and a European zone, the `EU` zone of the member states, created with the missing member states (disabled) when the
shop has none: change them in the admin channel form (**Configuration > Channels**). The VIES client needs the PHP
`soap` extension, part of the image since this plugin: on an older stack, run `castor docker:build` then `castor up`
first. `sylius:remove eu_vat` drops the VAT numbers and the channel settings, and keeps the `EU` zone and the countries.

`live_one_page_checkout` installs `sylius/live-one-page-checkout-plugin`: the address, shipping, payment and summary of
the checkout on one page, recalculated live (Symfony UX Live Components) as the customer fills it in. Its contrib
recipe registers the bundle, imports its config and routes, and imports its shop assets in `assets/shop/entrypoint.js`;
the install wires its interfaces and traits onto the `Channel` and `Order` entities, runs the migration the plugin ships
(the `one_page_checkout_enabled` column of the channels) and builds the assets. No channel uses it until you tick
**Enable one page checkout** in its admin form (**Configuration > Channels**). A custom order processor of your app
that changes the prices, promotions, shipping or taxes must also be tagged `sylius_live_one_page_checkout.order_processor`,
or the one page checkout does not run it. Every storefront theme styles the page like its checkout steps (see
[One page checkout](../themes/one-page-checkout.md)). `sylius:remove live_one_page_checkout` drops the column, and the
channels go back to the checkout steps.

Unlike the other plugins, it is not open source: its license, the Business Source License 1.1 (`BUSL-1.1`) of Sylius,
allows any non-production use, and production use only while the Sylius telemetry (`sylius/telemetry`, which the
plugin requires) stays enabled, and not to sell a competing offering. Each version becomes MIT four years after its release.
Read its [license](https://github.com/Sylius/LiveOnePageCheckoutPlugin/blob/main/LICENSE) before you deploy it.

`terms` installs `setono/sylius-terms-plugin` 3.x, the one for Sylius 2, still in beta: terms (terms and conditions,
privacy policy...) written in Markdown in the admin (**Configuration > Terms**), each with its own shop page
(`/{_locale}/terms/{slug}`) and a checkbox on the forms it is placed on (checkout complete, registration, contact),
required or optional. Every change of a terms text is kept as a new version. The plugin ships no migration: its tables
are migrated by the one generated on install. No terms exist until you create one, so no checkbox shows before.
`sylius:remove terms` drops the terms, and keeps the images uploaded in their contents (`public/media/terms`).

### Developer tools

Tooling and monitoring for the people who build the shop.

| Plugin       | Description                                                    | License |
|--------------|----------------------------------------------------------------|---------|
| ai_dev_tools | Dev-only AI tooling for Sylius, by Sylius                      | `MIT`   |
| bugsnag      | Official BugSnag notifier for Symfony applications, by Bugsnag | `MIT`   |

### Choosing the plugins interactively

Without arguments, `sylius:add` lists every plugin with the installed ones already checked. Check the plugins you
want: the new ones are installed. Uncheck an installed plugin to remove it: the command lists the unchecked plugins and
asks before removing them, since their data is dropped. Plugins that are not installed are never removed, and plugins
given on the command line are only added.

To declare the exact set of plugins of a shop instead, use the [dev-kit](../dev-kit/index.md): `castor dev-kit:apply`
only adds and removes what differs.

## Remove plugins

A single command to remove the Sylius plugins you do not need anymore (`sylius:remove` is an alias of
`sylius:plugin:remove`):

```bash
castor sylius:remove invoicing cms
```

![Removing multiple Sylius plugins with the sylius remove command](../images/sylius-remove-plugins.svg)

| Plugin                 | Description                                                                      | License    |
|------------------------|----------------------------------------------------------------------------------|------------|
| 2fa                    | Remove two-factor authentication from admin and shop users, by bitExpert         | `MIT`      |
| adyen                  | Adyen payment gateway (cards, Apple Pay, Google Pay...), by Sylius               | `MIT`      |
| ai_dev_tools           | Dev-only AI tooling for Sylius, by Sylius                                        | `MIT`      |
| altcha                 | Remove ALTCHA from customer registration, by tito10047                           | `MIT`      |
| api                    | Sylius API and its test tooling, by Sylius                                       | `MIT`      |
| bugsnag                | Official BugSnag notifier for Symfony applications, by Bugsnag                   | `MIT`      |
| cms                    | CMS plugin for Sylius applications, by Sylius                                    | `MIT`      |
| eu_vat                 | Remove the EU VAT plugin and the VAT numbers, by FLUX-SE                         | `MIT`      |
| gdpr                   | GDPR plugin for Sylius, by Synolia                                               | `EUPL-1.2` |
| invoicing              | Invoicing plugin for Sylius, by Sylius                                           | `MIT`      |
| live_one_page_checkout | Remove the one page checkout, back to the checkout steps, by Sylius              | `BUSL-1.1` |
| mollie                 | Mollie payment gateway (cards, iDEAL, Bancontact, Klarna...), by Sylius          | `MIT`      |
| paypal                 | PayPal payment gateway (PayPal Commerce Platform), by Sylius                     | `MIT`      |
| recaptcha              | Remove Google reCAPTCHA v3 from customer registration, by karser                 | `MIT`      |
| seo                    | Remove the SEO plugin and its SEO contents, by Dedi                              | `MIT`      |
| sitemap                | Remove the sitemap plugin and its generated sitemaps, by Stefan Doorn            | `MIT`      |
| stripe                 | Stripe payment gateway (Checkout, Payment Element, express checkout), by FLUX-SE | `MIT`      |
| terms                  | Remove the Terms plugin and its terms, by Setono                                 | `MIT`      |
| wishlist               | Wishlist plugin for Sylius, by Sylius                                            | `MIT`      |

## Plugin migrations

A migration that ran in production cannot be taken back by deleting it: commit the migrations the plugins generate
in the `migrations/` folder of the shop, so every environment follows.

- Plugins that add tables or columns without shipping migrations (`2fa`, `media`, `seo`, `terms`) generate theirs on install,
  with `doctrine:migrations:diff` restricted to the tables they change: it follows the installed plugin version and
  the database platform, and the schema drift of the other tables stays out of it.
- `sylius:remove` first tells whether the plugin may have been deployed, from git: its package is in the committed
  `composer.lock`, or the migration generated by its install is committed.
  - If so, it generates a migration that drops the tables and columns of the plugin, whether it shipped its migrations
    or not. It forgets the migrations the plugin shipped, so a reinstall runs them again, and it is skipped where none
    of these tables and columns exist (a plugin removed before it was deployed there).
  - Otherwise, the plugin never left your machine: its migrations are rolled back and the ones generated by its
    install are deleted, so the shop gets no migration for it at all.
    A plugin whose migrations only roll back on MySQL (`eu_vat`) is rolled back with a migration generated from the
    mapping instead, run then deleted.

  Outside a git repository, nothing proves the plugin was not deployed: it gets a migration.

## Your own `src/` layout

The plugins and the other packages do not expect the `src/` layout of sylius-standard: you (or an agent) can move
your entities and classes anywhere under `src/`, for example by domain (`src/Order/Entity/Order.php`).

- An installer or remover finds the entity it changes by the Sylius model it extends (`Order` is the class of `src/`
  that extends `Sylius\Component\Core\Model\Order`), wherever it lives.
- The code the packages copy into the shop reaches your entities through their Sylius interface (`ProductInterface`)
  or the `sylius.model.<name>.class` parameter, never through `App\Entity\…`.
- A class a task generates once and changes afterwards, such as the listener of
  [`sylius:menu:remove`](admin-menu.md), is found by its name wherever you moved it.

The files a package owns (the `Import*` classes of the fixtures and the sales kit, the storefront slots) are refreshed
in place: leave them where they are.

## Your own plugins

You can [register your own plugins](custom-plugins.md) with the `AsPluginInstaller` and `AsPluginRemover`
attributes.
