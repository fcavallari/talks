# 307pwnd.ddev.site

A **deliberately vulnerable** WordPress 7.0 site for the live WP2Shell demo in
*"WP2Shell: O impacto da IA em vulnerabilidades 0-day e a importancia da
divulgacao responsavel"* (307c, Sunday 6 Dec 2026, 13:00).

* WordPress **7.0** pinned. WP2Shell (CVE-2026-60137 SQLi in `WP_Query` via
  `author__not_in` + CVE-2026-63030 REST API batch-route confusion) affects
  7.0.0 to 7.0.1 and is fixed in **7.0.2**.
* Every update path is frozen by a mu-plugin, including the forced security
  auto-update WordPress.org pushed for WP2Shell.
* Zero plugins. The entry point is core itself.
* Theme inspired by the 307c site (Turbo Pascal IDE look, Perfect DOS VGA font).
* Fake, fun cybersecurity company "307pwnd Seguranca Ofensivamente Defensiva
  Ltda.": 9 posts, 5 pages, 5 authors, comments, categories, a `security.txt`.

> **Local only.** Never `ddev share` this project, never expose it on a
> network, never copy the mu-plugin to a real site. ddev's router listens on
> 127.0.0.1 by default; leave it that way.

## Layout

```
.ddev/config.yaml              ddev project (name 307pwnd, PHP 8.3, MariaDB 10.11, docroot wp/)
.ddev/commands/host/pwnd-setup build everything from scratch
.ddev/commands/host/pwnd-reset back to the clean pre-demo state (files + DB)
.ddev/commands/host/pwnd-status pre-demo checklist and "what changed" view
theme/307pwnd/                 the theme (copied into wp/ by setup)
mu-plugins/                    307pwnd-freeze-core.php (no core updates)
content/seed.php               fake content, run through WP-CLI
wp-cli.yml                     points WP-CLI at wp/
wp/                            WordPress itself (created by setup, git-ignored)
wp2shell-poc/                  the WP2Shell PoC
.pwnd/                         credentials, DB snapshot name, file baseline, evidence (git-ignored)
```

## Requirements

* [ddev](https://ddev.com) and a container engine (Docker Desktop or OrbStack).
* Python 3.8+ (standard library only) for the PoC in `wp2shell-poc/`.

## Build it (needs internet once)

```bash
cd 307c.tmp.br-2026
ddev pwnd-setup
```

This starts ddev, downloads WordPress 7.0, installs it at
https://307pwnd.ddev.site, freezes updates, removes Akismet/Hello Dolly,
installs the theme and pt_BR, seeds the content, then saves a DB snapshot and a
tarball of `wp/` as the clean state. The admin password is written to
`.pwnd/credentials.txt`.

Rebuild from zero any time with `ddev pwnd-setup --fresh`.

## Before going on stage

1. `ddev hostname 307pwnd.ddev.site 127.0.0.1` so the site works on venue
   Wi-Fi or with no internet (`*.ddev.site` normally resolves via public DNS).
2. `ddev pwnd-reset` then `ddev pwnd-status`. You want all `[ok]`: core 7.0,
   freeze present, zero plugins, `/batch/v1` route registered, only `admin`,
   `antizes.namorals` and `fernando.nomercys` in Administrators, no changed files.
3. Open https://307pwnd.ddev.site in the browser. The "100% seguro" dialog
   shows once per browser session (press **F1** to bring it back on stage).
4. Have the PoC ready in another terminal tab: `wp2shell-poc/` in this
   project (Python 3.8+, standard library only).
   Python already trusts ddev's mkcert CA, so `https://` works with no
   skip-verify flag. Warm-up, harmless: `cd wp2shell-poc && ./wp2shell.py check https://307pwnd.ddev.site`.

## Demo flow (suggested)

1. **Setup the joke.** Show the home page, then the post *"Nosso site eh
   100% seguro"* and *"Desligamos as atualizacoes automaticas"*. Footer shows
   `WordPress 7.0`.
2. **No login, no plugin.** `ddev wp plugin list --status=active` (empty) and
   the logged-out browser. A plain `ddev wp plugin list` also shows the
   must-use `307pwnd-freeze-core` (the update freeze), so use the filter or
   explain it.
3. **Run the PoC.** One anonymous request chain against the core:
   ```bash
   cd wp2shell-poc
   ./wp2shell.py check https://307pwnd.ddev.site --confirm-sqli   # route confusion + SQLi
   ./wp2shell.py read  https://307pwnd.ddev.site --preset users   # logins + hashes
   ./wp2shell.py shell https://307pwnd.ddev.site -i               # pre-auth bridge to shell
   ```
   The `shell` step uploads a plugin and creates a temporary administrator
   (the PoC removes both afterwards). Leftovers show up in `ddev pwnd-status`.
4. **Show impact.** Refresh the site / run your post-exploitation step.
5. **Forensics view.** `ddev pwnd-status` lists new administrators and every
   file added or changed since the clean state.
6. **The fix.** Patch live and rerun the PoC to show it failing:
   ```bash
   rm wp/wp-content/mu-plugins/307pwnd-freeze-core.php
   ddev wp core update --version=7.0.2
   ddev wp core version   # 7.0.2
   ```
7. **Reset.** `ddev pwnd-reset`. It prints what the attack dropped, keeps a
   copy in `.pwnd/evidence/<timestamp>/` (handy for YARA rules or slides),
   then restores files and DB, restarting ddev to rebuild the file mount. Back on 7.0 in well under a minute.

## Content cheat sheet (for jokes on stage)

| Post | Gag |
|---|---|
| Nosso site eh 100% seguro: WordPress 7.0, zero plugins | CISO bets a coffee nobody can hack it without login or plugin |
| Desligamos as atualizacoes automaticas | `AUTOMATIC_UPDATER_DISABLED` "approved by the committee" |
| Politica de senhas 2026 | `senha123` only with a coffee emoji |
| Post-mortem: o honeypot era a impressora | the APT was the lobby printer on SMB1 |
| APT-307 "Pato Laqueado" | threat actor serving decaf; fake IoCs + YARA |
| Nosso novo WAF: um estagiario | "he didn't know `/wp-json/batch/v1` existed. Neither did we." |
| Guia: report que nao vai pro spam | the do/don't list from your slides |
| Zero incidentes em 2026 | the SIEM was off |
| O %temp% nao para | announces your talk and the live demo |

Authors: `ciso`, `hackerman`, `estagiaria`, `pato`, `blueteam` (random
passwords, not needed for the demo). Extra administrators (easter egg):
`antizes.namorals` (Antizes NaMorals) and `fernando.nomercys` (Fernando
NoMercys). They show up in `read --preset users`, comment on the "100%
seguro" post, and are listed on the Equipe page. Pages: Sobre, Servicos, Equipe, Bug
Bounty, Contato.

## Tear down

```bash
ddev delete -O --yes 307pwnd   # removes containers, DB and snapshots
rm -rf wp .pwnd
```

## Credits

* Look and feel inspired by https://307c.tmp.br (Turbo Pascal forever).
* Perfect DOS VGA 437 font by Zeh Fernando (freeware), fetched at setup.
* Everyone and everything in the content is fictional.
