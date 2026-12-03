# מדעים סביון: school science hub

A Hebrew, right-to-left science site for a middle school. Students browse Google Slides decks and play
HTML learning games with no login. Teachers add content through an admin window with one shared password.

**AI is part of how this project is built and used, but none of it runs inside the site:**

- **Built with an AI coding agent.** The owner develops the site with Claude Code. The repository is set up so
  an agent can pick up work from any point: the rules, the brief, the approved design and the current status
  are all in the repo (see [Working on this repo with an AI agent](#working-on-this-repo-with-an-ai-agent)).
- **Teachers create content with Gemini.** Teachers get Gemini (Google's education edition), not developers.
  The admin will give them ready-made Hebrew prompts to copy into Gemini, and will take Gemini's reply back in.
  This is plain copy and paste: **the site calls no AI API, needs no API keys and sends no student data anywhere.**

Stack: plain PHP 8.1+ (tested on 8.4) and MariaDB/MySQL, vanilla JS and CSS. No framework, no Composer, no build
step. Hosted on InfinityFree (free plan). This is an early core, not the finished first version.

## Status at a glance

Full detail and next steps: `docs/status.md`.

| Area | State |
|---|---|
| Setup, shared-password login, CSRF, rate limit, sessions, security headers | Built, tested, live |
| Student home and topic pages, embedded Google Slides, the four seed decks | Built, live |
| Admin: add a deck (preview, draft or publish), add a topic, publish, remove | Built, live |
| Admin: edit, hide, duplicate, reorder, recycle bin, edit-conflict warning, grades and topics manager | Built, deployed 2026-12-02 |
| HTML games: upload, sandboxed player, inline on topic pages, shared progress, fullscreen | Built, deployed 2026-12-02 |
| Gemini prompts for summaries and games ("העתקת הנחיה ל-Gemini") | Built and tested locally, not yet tried in real Gemini |
| Summaries with Gemini import ("ייבוא חכם"), card editor, student summary pages | Built, deployed 2026-12-02 |
| Admin "קישור או קובץ": https links, image and PDF uploads served through PHP | Built, deployed 2026-12-02 |
| Student search, "נוספו לאחרונה", grade pages | Built, deployed 2026-12-02 |
| Change password, Hebrew teacher guide in the admin | Built, deployed 2026-12-02 |
| Backup and restore (browser-built ZIP, staged and previewed restore) | Built, deployed 2026-12-02 |
| Visual design B2 "אלבום מדבקות": self-hosted fonts, SVG icons, topic colours and icons | Live since 2026-12-03 (owner check pending) |
| Login limit: known browsers counted on their own (shared school address), global cap | Live since 2026-12-03 (owner check pending) |
| Server check page for the owner (`/admin/check`) | Live since 2026-12-03 (owner check pending) |
| Hebrew pages for blocked paths (`ErrorDocument`) and a static Hebrew 500 page | Live since 2026-12-03 (owner check pending) |
| Sample game and summary, added and removed with one click | Live since 2026-12-03 (owner check pending) |
| Drag reorder, deck title auto-fill, deck viewer page | Planned |
| GitHub Actions test and FTPS deploy workflows | Working: first deploy 2026-12-02 (Actions → Deploy → Run workflow) |

## How teachers use Gemini (the design)

Teachers never see code, JSON or English field names. The flow, described fully in `docs/plan.md` and `docs/gemini-formats.md`:

1. **Copy a prompt.** A button, "העתקת הנחיה ל-Gemini", copies a Hebrew prompt already filled in with the grade,
   topic, length and level, with room for the teacher to paste or attach lesson material.
2. **Ask Gemini.** The teacher pastes it into Gemini.
   - For a **game**, the prompt asks for one self-contained Hebrew HTML file: `dir="rtl"`, phone first, no
     external links, fonts or libraries, no personal details, no `alert` or forms, under 1 MB. The teacher
     uploads that file in the admin under "משחק".
   - For a **summary**, the prompt asks for a strict plain-text format with Hebrew labels:

     ```
     === סיכום ===
     כותרת: התא
     תקציר: משפט או שניים
     חלק: מבנה התא
     פסקה: טקסט
     נקודה: טקסט
     מושג: ממברנה - הקרום שעוטף את התא
     === סוף ===
     ```

3. **Bring the reply back.** Summaries go into "ייבוא חכם". The parser tolerates normal chatbot habits (code
   fences, an opening sentence, bold, numbering, odd quotes and dashes, direction marks). Every item becomes an
   editable card, problems are shown in plain Hebrew next to the item, and a button copies a correction request
   back to Gemini. Nothing is silently dropped or guessed.
4. **The teacher decides.** Nothing is published without the teacher's approval, and the screen reminds them to
   check the facts. AI output is a draft, never the final word.

### Why AI-made games are safe to run

A game is a whole HTML file written by a chatbot, so it is treated as untrusted code:

- It is stored in the database, never as a web-reachable file, and there is no URL that serves it as a page.
- It runs only in `<iframe sandbox="allow-scripts allow-downloads">` built with `srcdoc`, with a strict
  Content-Security-Policy on both the player page and the game. It cannot load anything from the internet,
  reach the site, the login or other pages, or navigate away.
- Its `localStorage` is replaced by a shim; progress stays in the student's own browser.
- Upload checks warn the teacher about external resources, missing Hebrew or `dir="rtl"`, `alert/confirm` and
  forms. The teacher must preview a game before publishing it.

The exact policies are in `docs/plan.md`, "HTML games and the sandbox". Do not loosen them.

## Working on this repo with an AI agent

The repo is written so an agent (or a person) can start cold. Read these first, in order:

| File | What it gives you |
|---|---|
| `CLAUDE.md` | The non-negotiable rules. Loaded automatically by Claude Code. |
| `docs/brief.md` | The owner's original brief. Its last section, "Changes agreed during planning", wins over the rest. |
| `docs/status.md` | What is done, live, unverified and next. Start here. |
| `docs/plan.md` | The approved design: architecture, sandbox and security rules, hosting limits, build stages. |

Rules an agent must follow (summarised from `CLAUDE.md`; that file is the source of truth):

- Everything students and teachers see is Hebrew and right-to-left. Code, comments and this README are English.
- The repo is public: no passwords, hashes, credentials, keys, real config, backups or uploads, ever.
- A deploy or restore never overwrites teacher content, uploads or the production config.
- **Ask the owner before** pushing, deploying, installing software, or anything that can delete live data.
- Never open or touch the `Precode {...}` folder. `FinalGames/` and `reference/` are never committed or deployed.
- No quiz engine, points, ranks or avatar: games are complete HTML files and only run in the sandbox.
- Use only the official logo, `assets/logo.webp`. Never draw or generate one.
- Integrate no AI API in the site. Gemini is used by teachers through copy and paste only.

Good habits for agent sessions:

- **Update `docs/status.md`** in the same commit when you finish or change something, so the next session
  knows where things stand. Note what you verified and what you could not.
- Run the tests before committing (see below) and add tests for new behaviour, especially anything touching
  login, CSRF, visibility, Slides links, game uploads or the Gemini parser.
- Check new screens for stray English (placeholders, browser-default messages, tab titles) and for reversed
  mixed content such as `H₂O`, `V`, `A` and numbers.
- Keep pages light: the free host allows 50,000 hits a day, and each request counts.

### Code map

```
public/                 uploaded to htdocs/ on the host
  index.php             front controller
  .htaccess             HTTPS, routing, blocks app/ config/ uploads/
  app/App.php           all routes; every admin route passes HTTPS, CSRF and login checks here
  app/Auth/             sessions, login, CSRF, rate limit, known-browser token (TrustedDevice)
  app/Content/          grades, topics, items; student pages read only visible content; Samples
  app/Diagnostics.php   the owner's server check page (/admin/check)
  error.html            static Hebrew page for server errors (ErrorDocument 500)
  app/Slides/           Google Slides link parsing and embed URLs
  app/Files/            image and PDF uploads (stored in uploads/files, served by PHP)
  app/Games/            game upload checks
  app/Summaries/        Gemini prompts and the summary reader (format: docs/gemini-formats.md)
  app/migrations/       numbered, additive, run automatically on the first request
  app/templates/        student, admin and error pages (Hebrew)
  assets/               css, js (topic.js: inline game frames; player.js: sandbox and storage shim), fonts, images
tests/run.php           dependency-free test runner
.github/workflows/      test.yml (every push), deploy.yml (by hand: tests, then FTPS upload)
tools/dev.ps1           local database + site, or tests (Windows)
tools/dev.sh            the same for Linux and macOS
tools/router.php        router for PHP's built-in server
tools/adapt-games.php   makes site-ready copies of FinalGames/ in reference/games/ (both Git-ignored)
```

## Run locally

### Windows

Needs PHP 8.4 and MariaDB 11.4 (`winget install PHP.PHP.8.4`, `winget install MariaDB.Server`).

```powershell
powershell -ExecutionPolicy Bypass -File tools\dev.ps1          # http://127.0.0.1:8080
powershell -ExecutionPolicy Bypass -File tools\dev.ps1 -Test    # automated tests
```

### Linux or macOS

Needs PHP 8.1+ with `pdo_mysql` and `mbstring`, and MariaDB
(Ubuntu: `sudo apt install php-cli php-mysql php-mbstring mariadb-server`).

```sh
tools/dev.sh            # http://127.0.0.1:8080
tools/dev.sh --test     # automated tests
tools/dev.sh --stop     # stop the local database
```

Both scripts keep the database in `.local/` (never committed). The first run creates `public/config/config.php` (never committed). Open `/admin` and use the setup key from
that file to choose a password.

### Other systems (and agent containers)

With PHP (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`) and a MariaDB or MySQL server you can reach:

```sh
# Tests: use a throwaway database whose name ends in _test (the runner wipes it).
SAVION_TEST_DB_HOST=127.0.0.1 SAVION_TEST_DB_PORT=3306 SAVION_TEST_DB_USER=root \
SAVION_TEST_DB_PASSWORD= SAVION_TEST_DB_NAME=savion_test php tests/run.php

# Site: create public/config/config.php from config.example.php first
# (local database, your own setup key, 'require_https' => false).
php -S 127.0.0.1:8080 -t public tools/router.php
```

## Deploy from GitHub (FTPS)

`.github/workflows/deploy.yml` runs only when started by hand, and only from `main`. It runs the tests,
then uploads `public/` to `htdocs/` over FTPS (encrypted FTP, port 21). It never uploads, replaces or deletes
`htdocs/config/` or `htdocs/uploads/`, and never wipes the folder.

One-time setup:
1. In dash.infinityfree.com open the hosting account and find **FTP Details**: the FTP hostname
   (`ftpupload.net`), the FTP username (`if0_...`) and the FTP password (the hosting account password).
2. On GitHub: repository **Settings → Secrets and variables → Actions → New repository secret**. Create
   `FTP_SERVER`, `FTP_USERNAME` and `FTP_PASSWORD` with those values. Type them only there.

To deploy: **Actions → Deploy → Run workflow** (branch `main`). Then open the site in your browser: the host's
browser check stops GitHub from testing it.

How it works: the action keeps a list of what it uploaded in `htdocs/.ftp-deploy-sync-state.json` (blocked
from the web by `.htaccess`) and later uploads only changes. The first run uploads everything. It only deletes
files it uploaded itself and that were later removed from `public/`. If the connection fails, check the log;
do not switch to plain `ftp` without deciding that unencrypted upload is acceptable.

## Deploy by hand

1. In the InfinityFree control panel, create a MySQL database.
2. Upload the **contents** of `public/` into `htdocs/`, except `public/config/`.
3. In the File Manager create `htdocs/config/config.php` from `config.example.php` and fill in the database
   details and your own long setup key.
4. Install the free SSL certificate for the domain.
5. Open `https://your-domain/admin`, enter the setup key and choose the teachers' password.

Never delete or overwrite `htdocs/config/` or `htdocs/uploads/`. Migrations run by themselves on the first
request after a deploy.

## Error log

If the site shows an error page, open `htdocs/uploads/private/errors.log` in the File Manager. It holds no
passwords or other config values.

To see what the host really allows (PHP version, upload limits, InnoDB, whether the files folder is writable,
how HTTPS is detected, the address the server sees), sign in and open **בדיקת השרת** (`/admin/check`) at the
bottom of the admin start page. Outside tools cannot check this, because of the host's browser check.

## Reset the teachers' password

In phpMyAdmin open the `settings` table and delete the row `password_hash`. `/admin` then asks for the setup key
and a new password, and old sessions stay signed out.

Login limits: after 5 wrong passwords an address waits 30 seconds, then longer, at most 5 minutes. A browser that
has signed in before keeps a `savion-device` cookie and is counted on its own, so wrong guesses from others on the
school's shared address do not lock it out. Unknown browsers are also limited together (50 wrong passwords an
hour). To clear every wait at once, empty the `login_attempts` table in phpMyAdmin.

## Backups

In the admin, "גיבוי" → "הורדת גיבוי" downloads one ZIP with all content: grades, topics, every item (drafts and
the recycle bin included), game sources and uploaded files. It holds no password, sessions or config. The ZIP is
built in the browser from `/admin/backup/content` and `/admin/backup/file?id=N`, so the server needs no ZipArchive.

**Restore** (same screen): choose the ZIP, press "בדיקת הגיבוי". The browser sends it in pieces to staging tables
(`restore_jobs`, `restore_rows`) and files to `uploads/restore/<job>/`; the server validates everything with the same
rules as normal editing and shows current vs backup counts. Nothing changes until the teacher types "שחזור", and
only if a backup of the current state was downloaded in the last three hours. Then all content is replaced in one
transaction. Files are copied in before the transaction and old files are never deleted, so a failed restore leaves
the site as it was. The password and sessions are untouched.

A phpMyAdmin export (Export → SQL) is a second safety net; it does not include `uploads/`.

Tests: the PHP suite covers a full round trip and hostile or damaged backups; the ZIP code has its own tests:

```sh
node --test 'tests/js/*.test.mjs'
```

## Credits and licence

Built by Ido Fellner (עידו פלנר) and Alon Genshaft (אלון גנשפט). Copyright © 2026, all rights reserved: see `LICENSE`. The repository is public
to read, but no licence is granted to copy, change or reuse the code. The fonts keep their own licence (OFL), the
school logo belongs to the school, and teacher content belongs to its authors. Versions up to commit `07038ea`
were released under the Apache License 2.0.
