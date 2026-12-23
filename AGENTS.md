# AGENTS.md — Proxmotion WISECP module

Rules for every AI coding agent working in this repository. `CLAUDE.md` imports it.

## What this is

The WISECP server module of [Proxmotion](https://github.com/proxmotion-devs/proxmotion)
(AGPL-3.0), a VPS management panel for Proxmox VE. Proxmotion has no client panel: customers
manage their servers only through billing modules like this one. The panel's own rules,
architecture and API live in its `AGENTS.md` and `docs/api/openapi.yaml`; the design of this
module is its ADR 0014.

## Layout

```
coremio/modules/Servers/Proxmotion/   # copied into the WISECP root
  Proxmotion.php                      # WISECP\Modules\Servers\Proxmotion extends ServerModule
  config.php, hooks.php               # supported tools and cards; the public webhook route
  src/                                # namespace Proxmotion\Wisecp, loaded by src/autoload.php
  pages/tools/                        # tools added with add_tool(): apps, firewall, ssh-keys, snapshots, backups, usage
  lang/                               # en.php, tr.php
tests/                                # PHPUnit: WISECP imitated (stubs.php), API faked (FakeTransport)
README.md                             # setup and features for administrators
```

## Rules

- **WISECP 5, PHP 8.2**: `declare(strict_types=1)`, full types; PHPStan level 8 with
  `phpVersion` 8.2, CI lints on PHP 8.2.
- **WISECP is closed source and partly ionCube-encoded. Never copy WISECP code into this
  repository.** `tests/stubs.php` imitates the few WISECP classes the module uses and is written
  for the tests. A local copy of WISECP for reference (`WISECP-ORIGINAL-FILES/`) stays out of git.
- The module is a thin client of the panel's API v1: business logic stays in the panel. It
  shares no code with the WHMCS module; the API client, `WebhookSignature`, the receiver and
  `ServerOrder` are ported from it and kept in step by hand.
- Secrets (API token, root passwords, app inputs and outputs, webhook secret) are never stored
  in WISECP beyond what WISECP itself stores, and are masked in the module log.
- Webhooks: signature compared with `hash_equals`, timestamps more than 300 s off refused,
  event ids kept to drop repeats.
- Every string goes into both `lang/en.php` and `lang/tr.php` (`LanguageTest`).
- Code, comments, commit messages and docs in English; keep `README.md` current when
  behaviour changes. Conventional Commits (`feat: …`, `fix: …`).
- Never run anything against a live WISECP or a real Proxmotion; tests fake both.
- Do not report behaviour as working in a real WISECP unless it was run there.

## Commands

```bash
composer install
composer ci:check     # PHPStan (level 8, phpVersion 8.2) + PHPUnit
```

A task is done when `composer ci:check` passes.
