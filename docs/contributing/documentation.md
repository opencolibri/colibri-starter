---
title: Documentation website
description: Preview the documentation website locally while editing the docs/ pages.
sidebar:
  order: 5
---

The pages of this documentation live in the `docs/` folder of the monorepo. The website that publishes them on
[starter.opencolibri.org/docs](https://starter.opencolibri.org/docs/) is built with Astro Starlight
from the `website/docs-site/` folder, next to the landing page of `website/`: the `Website` workflow deploys both
when `website/` or `docs/` change on `main`, and builds them on pull requests, so a broken link fails the check.

Serve the pages of your checkout:

```bash
castor docs:up               # http://localhost:4321/docs/, follows the changes of docs/
castor docs:up --port=4322   # on another port
castor docs:stop
```

`castor docs:up` installs the website dependencies on the first run and starts its dev server in the background. It
always runs the `website/docs-site/` of the main checkout, but serves the `docs/` of the checkout it runs from: run it
from a [worktree](worktrees.md) to preview the pages of its branch. Only one server runs at a time, so it replaces any
server started from another checkout. Set `DOCS_SITE_DIR` to serve another `docs-site/` folder (to preview a change of
the documentation website itself from a worktree, for example).
