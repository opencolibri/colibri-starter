---
title: Monorepo
description: The layout of the monorepo and its castor monorepo:* tasks.
sidebar:
  order: 1
---

This repository is the development monorepo of every `opencolibri/starter-*` package. Each package is split into its own
**read-only** repository by the CI: issues and pull requests always go here.

## Layout

```
src/
├── Core/              opencolibri/starter-core
│   ├── composer.json
│   ├── src/           OpenColibri\Starter\Core\
│   └── tests/
├── Plugins/           opencolibri/starter-plugins     (+ resources/)
├── Themes/            opencolibri/starter-themes      (+ resources/)
├── Menu/              opencolibri/starter-menu
├── Datasets/          opencolibri/starter-datasets    (+ datasets/)
├── Fixtures/          opencolibri/starter-fixtures    (+ resources/)
├── DatasetBuilder/    opencolibri/starter-dataset-builder
├── SalesKit/          opencolibri/starter-sales-kit   (+ resources/)
├── SalesKitBundle/    opencolibri/starter-sales-kit-bundle (Symfony bundle)
└── Upsun/             opencolibri/starter-upsun
tests/Integration/     cross-package tests
.castor/monorepo/      monorepo tooling (castor monorepo:*)
```

The `composer.json` of each package is the source of truth: the root `composer.json` (require, `replace`, autoload)
is **generated** from them. Internal dependencies use `self.version` so all packages are always released together.

The dependencies of a Symfony bundle (a package of type `symfony-bundle`, like the sales kit) go to the root
`require-dev` instead, listed in `extra.monorepo.bundle-dependencies`: `castor.composer.json` installs the root package
as a dependency, and Composer ignores the `require-dev` of a dependency, so the Castor runtime does not get their Symfony
and Sylius bundles. `composer install` at the root still installs them, for the tests and PHPStan.

A bundle is not part of `opencolibri/starter` either: its directory is `export-ignore`d in `.gitattributes`, its
namespace goes to the root `autoload-dev` and the root package does not `replace` it, so it never claims to provide a
bundle it does not ship. A Symfony app requires the bundle from its own split repository. `castor monorepo:validate`
fails when a bundle is missing from `.gitattributes`.

## Monorepo tasks

| Task                                               | What it does                                                                                           |
|----------------------------------------------------|--------------------------------------------------------------------------------------------------------|
| `castor monorepo:packages [--json]`                | Lists the packages (`--json` is used to build the CI matrix)                                           |
| `castor monorepo:merge`                            | Regenerates the root `composer.json` from the packages                                                 |
| `castor monorepo:validate`                         | Checks package metadata, internal dependencies and the root `composer.json`                            |
| `castor monorepo:split [<package>...]`             | Splits packages with [splitsh-lite](https://github.com/splitsh/lite) (dry-run without `--push`)        |
| `castor monorepo:lock-repositories [<package>...]` | Disables issues, pull requests, wiki and projects on the package repositories (`--dry-run` to preview) |

```bash
castor monorepo:split                              # dry-run, prints the split SHA of every package
castor monorepo:split core themes --push           # push the current branch of two packages
castor monorepo:split --ref=refs/tags/v0.1.0 --push
```

The remote of each package defaults to `git@github.com:{repository}.git` (`{repository}` = `opencolibri/starter-core`,
`{name}` = `opencolibri/starter-core`, `{short}` = `core`); override it with `--remote-pattern` or the `SPLIT_REMOTE_PATTERN` environment variable.

## Code shipped into the application

The developer of the shop may reorganize its `src/` (by domain, say): the packages must not depend on where its
classes live.

- Reach an entity of the application through its Sylius interface (`ProductInterface::class` works with
  `getRepository()` and in DQL) or the `sylius.model.<name>.class` parameter (`#[Autowire(param: …)]`, or
  `parameter("…")` in a service expression), never through `App\Entity\…`: `getManagerForClass()` needs the class,
  so pass it the parameter. `tests/Integration/AppLayoutContractTest.php` fails on any reference to an `App\Entity`
  class the packages do not ship themselves.
- Find the entity an installer changes with `Core\Util\Entity::extending()`, and a class a task generated and the
  developer may have moved with `Core\Util\AppClass::find()` (by its short name) or `AppClass::containing()`.
- Never write into a file of the application you did not create: give a generated class a name of its own
  (`MediaLibraryMenuListener`, not `AdminMenuListener`).

## Adding a package

1. Create `src/<Name>/` with `composer.json` (name `opencolibri/starter-<name>`, `OpenColibri\Starter\<Name>\` PSR-4
   autoload on `src/`, `"opencolibri/starter-core": "self.version"`), a `README.md` and a `LICENSE`.
2. Register its tasks from an autoloaded `src/functions.php` with `TaskProviderRegistry::register()`.
3. Run `castor monorepo:merge`, then `castor monorepo:validate` and `composer dump-autoload`.
4. Once its repository exists, run `castor monorepo:lock-repositories <name>` to make it read-only.
