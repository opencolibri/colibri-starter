# Agent guidelines — website

## Before editing

**Always re-read files in this directory (`website/` of the monorepo) before modifying them.**

The user may edit files manually between sessions. Do not overwrite their changes — check the current file state (indentation, content, structure) before applying a patch.

## Source of truth

The documentation website lives in `docs-site/`, with its own `package.json`: see `docs-site/AGENTS.md`. Its pages
are in the `docs/` folder at the root of the repository.

The site is built with **Astro** from `src/`.

| Action | File |
|--------|------|
| Copy + locale metadata | `src/i18n/*.json` |
| HTML structure | `src/components/Landing.astro` |
| CSS | `src/styles/global.css` |
| Build | `npm run build` → `dist/` |

Do not edit a legacy root `index.html` if present. Prototype HTML files outside `src/` are not part of the build.

## Commands

```bash
npm install
npm run dev      # local development
npm run build    # generates dist/
```

Run commands from this `website/` folder. The deployment is described in `DEPLOY.md`.

## Commits

Write no AI attribution lines in a commit message or a PR body: no `Co-Authored-By` line for an AI model and no `Claude-Session` line.
