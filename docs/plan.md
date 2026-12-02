# Design: science hub for חט״ב סביון (מדעים סביון גני יהודה)

The approved design, which changes rarely. For what is built, live, unverified and next, read `docs/status.md`.
For the owner's requirements read `docs/brief.md`; its last section, "Changes agreed during planning", wins over
the rest of the brief. Where this file and the brief conflict, this file wins (it includes later agreements).

## Purpose

The school's science site began as a Google Sites alpha. This is the first real version: Hebrew only, right to
left, students without login, teachers with one shared password and an admin window, on InfinityFree's free plan,
deployed from the public repo `https://github.com/IdoSchoolComputer/ScienceSiteSavion.git`.
After handover **teachers have only the admin window and Gemini**; they never touch code, Git, FTP or Claude.

## Agreed changes to the brief (2026-11-29, and later)

| Brief said | Now |
|---|---|
| Shared game engine, points, ranks, avatar, practice by topic, review advice | **Dropped.** Games are complete HTML files; any scoring lives inside them. |
| Quiz editor, quiz tile "שאלות לחידון", quiz bulk import | **Dropped.** The tile is **"משחק"**. Quizzes live inside the HTML games. |
| Gemini import for quizzes and summaries | Import is for **summaries only**. The game screen has its own "העתקת הנחיה ל-Gemini". |
| Sample quiz items, deletable in one click | One clearly labelled sample game and one sample summary, deletable in one click. |
| Uploads: images and PDF only | Also **HTML games**, by **file upload only** (no paste box). |
| Alpha game rebuilt in the new site | Four finished games (`FinalGames/`, local only) are uploaded like any other game. |
| Game opens on its own player page | Games are **embedded inline on the topic page** (as in the alpha). The Google Sites module bar and links dialog are replaced by the topic page's own module bar. |

## Architecture

Plain PHP (8.1+, tested on 8.4), MariaDB/MySQL through PDO, vanilla JS and CSS. No framework, no Composer, no
build step, no external requests from pages except Google Slides embeds. Self-hosted Rubik Hebrew font.

```
LICENSE  README.md  CLAUDE.md  .gitignore  config.example.php
assets/logo.webp          the official logo (source); copies in public/assets/img/
docs/                     brief.md, plan.md, status.md, gemini-formats.md, design/ (redesign research, mockups)
public/                   uploaded to htdocs/
  index.php               front controller
  .htaccess               HTTPS, routing, blocks app/ config/ uploads/ and the deploy state file
  app/                    App.php (all routes), Auth, Backup, Config, Content, Db, Files, Games, Http, Slides,
                          Summaries, View, helpers, migrations/, templates/ (student, admin, errors)
  assets/                 css, js (admin, backup, player, topic, zip), fonts, img
  config/config.php       live and local settings: database and setup key. Never in Git.
  uploads/                runtime: files/, restore/, private/errors.log. Never in Git.
tests/                    run.php (dependency-free runner), js/*.test.mjs (node:test)
tools/                    dev.ps1, dev.sh, router.php, adapt-games.php
.github/workflows/        test.yml, deploy.yml
Never in Git: config, uploads, backups, dumps, ZIPs, reference/, FinalGames/, Precode*/, claude-code-prompt.md
```

### Database (InnoDB, utf8mb4)

| Table | Purpose |
|---|---|
| `settings` | name/value: password hash, session generation, schema version, last backup time |
| `grades` | id, name, position, hidden, deleted_at, version |
| `topics` | id, grade_id, name, description, position, hidden, deleted_at, version |
| `items` | id, topic_id, type (deck, summary, game, link, file), title, description, data (JSON text, Hebrew unescaped), status (draft/published), hidden, position, version, created_at, updated_at, published_at, deleted_at |
| `files` | id, random stored name, original name, mime, size, sha256 |
| `game_sources` | id, html (MEDIUMTEXT), size, sha256 |
| `login_attempts` | bucket, failures, locked_until, updated_at |
| `restore_jobs`, `restore_rows` | restore staging |
| `schema_migrations` | version, applied_at |

Migrations are numbered, additive and safe to re-run. They run automatically on the first request after a deploy,
under a lock, because a CI call would be blocked by the host's browser check. **One shared visibility query**
(published, not hidden, not deleted, parent topic and grade visible) is used by every student route, search,
file and game. Never write a second one. Every editable record carries `version`.

## Screens

**Students:** home (logo, "מדעים סביון", grades ז and ח, topics, search, recently added); grade page; topic page
(decks, summaries, games, links and files; empty sections hidden; friendly empty state); summary page; game
player; search results; Hebrew 404 and 500.

**Admin:** setup (once); login; "מה תרצו להוסיף?" with **מצגת, סיכום, משחק, קישור או קובץ, נושא חדש**; one short
form per type; preview, then "פרסום" or "שמירה כטיוטה"; content list (edit, duplicate, hide/show, up and down,
preview, delete to bin); grades and topics manager; recycle bin; backup and restore; change password; Hebrew
teacher guide with Gemini steps.

**Rules for every screen:** all validation, confirmations, file pickers and dates are our own Hebrew UI, never
browser defaults. Forms remember the last grade and topic. Saving over a newer `version` shows a Hebrew conflict
screen. **Target: a teacher who has never seen it adds a deck from a phone in under one minute.**

### Slides links

Accept edit, view, preview, present, share (`?usp=`), `/u/N/` and published `/d/e/…/pub` forms of
`docs.google.com/presentation`. Extract only the ID and build the embed URL ourselves with `hl=he`. Reject
everything else with a Hebrew explanation. The preview always shows how to fix sharing ("שיתוף ← כל מי שקיבל את
הקישור ← צופה") and asks the teacher to check in a private window; the server never claims to detect access.
Title fetching only ever contacts `docs.google.com` with an extracted ID. Drive-uploaded PowerPoint links get the
"save as Google Slides" advice.

## HTML games and the sandbox

**Do not loosen any of this.** A game is a whole HTML file written by a chatbot: untrusted code.

- **Upload:** `.html` only, up to 1 MB, valid UTF-8, stored as text in `game_sources` (never as a web-reachable
  file). Hebrew warnings for external links or CDNs (they will not load), no Hebrew or no `dir="rtl"`, use of
  `alert`/`confirm`, forms. Saved as a draft; the teacher previews before publishing.
- **Running:** there is **no endpoint that serves a game as its own page**. `/game/N` is a player page that
  passes the shared visibility query (drafts render only for a signed-in admin preview) and embeds the source as
  a JSON data block with every `<` written as `<`. Our script builds
  `<iframe sandbox="allow-scripts allow-downloads">` with `srcdoc`. `allow-downloads` is the only extra. Never add
  `allow-same-origin`, popups, forms, modals or top navigation. The topic page embeds `/game/N` in a same-origin
  frame, so its own policy also allows `frame-src 'self'` besides Google Slides.
- **Isolation promise:** a game cannot load anything from the internet or reach the site, the login or other
  pages. CSP does not cover every channel (WebRTC, for one), so we do not claim a game is fully offline.
- **Policies.** A `srcdoc` frame must satisfy both the player's header policy and its own:
  - Player page header, exactly: `default-src 'none'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src data: blob:; font-src 'self' data:; connect-src 'none'; frame-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'`. **Never add nonces, hashes or `'strict-dynamic'`**: they disable `'unsafe-inline'` and break the games. So the page has no other unescaped dynamic content.
  - Injected `<meta>` CSP: `default-src 'none'; script-src 'unsafe-inline' 'unsafe-eval'; style-src 'unsafe-inline'; img-src data: blob:; media-src data: blob:; font-src data:`.
  - Meta tag and storage shim go at the very start of the document (after any doctype), also for files without `<html>` or `<head>`.
  - `frame-src 'none'` stops the frame navigating itself elsewhere; a second `load` event also removes it.
- **Progress:** an injected shim replaces `localStorage` and `sessionStorage`, preserving the game's existing key
  names. Games read storage synchronously while loading, so the parent writes saved values (with `<` escaped) into
  the shim **before** building `srcdoc`; `postMessage` carries only writes. The parent checks the sender, limits
  size, stores per group (`savion:group:<name>`) or per game (`savion:game:<id>`) in the student's browser, and
  falls back to memory if storage is unavailable. A progress group lets selected games share points (the four
  supplied games use `scouts`). `alert()` is shown as an in-game message.
- **Display:** the game reports its height and the frames resize (cap 12000 px); fullscreen button (real
  fullscreen, or window-filling fallback with Escape on iPhones and iPads).
- **Tell teachers:** games cannot load anything from the internet, but a game can contain any wording, so preview
  and fact-check it.
- **Gemini game prompt (Hebrew):** one self-contained HTML file, Hebrew, `dir="rtl"`, mobile first, no external
  links, fonts or libraries, no personal details, no alert or forms, under 1 MB, filled with grade and topic, with
  room for lesson material.

### The four supplied games

`FinalGames/` (local, Git-ignored, never deployed, originals never modified): module 1 particles (453 KB),
module 2 cells (218 KB), module 3 body and reproduction (386 KB), module 4 energy and electricity (296 KB). All
under 1 MB, Hebrew RTL, no external resources or network calls, and they contain real quiz content, hence not in
the repo. They needed: removal of the Google Sites module bar and links dialog (it used `window.top.location`),
shared points and avatar across the four (progress group `scouts`), progress backup download (sandbox
`allow-downloads`), and `alert()` as an in-game message. `tools/adapt-games.php` writes adapted copies to
`reference/games/`; the owner uploads those through the admin like any teacher would. Suggested topics: module 1
→ ז / המודל החלקיקי ותכונות החומר; 2 → ח / התא; 3 → ח / מערכות בגוף ומאזן מים; 4 → ח / אנרגיה וחשמל.

## Summaries and the Gemini text format

Stored as blocks (section, paragraph, bullet, term and definition) and rendered by the server with all text
escaped; no rich HTML. Latin units, formulas and numbers (V, A, W, H₂O) are isolated left to right
(`text_with_ltr()`). The copied prompt (filled with grade, topic, length, level; room for lesson material)
requires exactly:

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

One PHP parser (`SummaryParser.php`) strips code fences, bold, `#`, numbering and bullets; normalizes quotes,
dashes, colons and invisible direction marks; joins continuation lines; works without the markers. Unrecognized
text is shown to the teacher, never dropped or guessed. Result: editable cards, Hebrew problems beside each
("בחלק 2 אין טקסט"), a correction request to copy back to Gemini, a fact-check reminder, and nothing published
without approval. Full rules: `docs/gemini-formats.md`. **Prompts, parser and that file change together**; a test
checks that the example in the prompt parses.

## Files, links, search

Images (JPG, PNG, WEBP, GIF) and PDF only, checked by content and extension, renamed randomly, at most the smaller
of 10 MB and PHP's limits, stored in `uploads/` (blocked from direct access, with its own deny file) and served
by PHP with the visibility check and `nosniff`. Links: `https` only, opened with `noopener noreferrer`. Search
covers titles, descriptions, topic and grade names and summary text; `%` and `_` are literal.

## Security

- Password only as `password_hash()`. Setup needs the setup key written into `config.php` through the File
  Manager and locks once a password exists. No default password. Reset: delete the `password_hash` row in
  phpMyAdmin; setup reopens and still needs the key.
- Rate limit by IP with growing waits (max 5 minutes). Planned: a separate counter for browsers that logged in
  before, so a shared school IP cannot lock teachers out.
- Cookies Secure, HttpOnly, SameSite=Lax; ID regenerated at login; idle expiry 8 h, absolute 24 h; logout; a
  password change requires the current one and ends other sessions.
- **One admin router enforces login on every admin route and CSRF on every change.** Hiding a button is not
  protection. A new admin route goes through it, with a test for both the signed-out and the missing-CSRF case.
- Prepared statements only; escape all output by default; security headers and CSP per page type; HTTPS redirect;
  PHP errors off and logged privately; drafts and bin items unreachable by students; students get no session.
- No student personal data, analytics or trackers; progress stays in the student's browser.

## Backup and restore

Done in the browser, so it needs neither ZipArchive nor large uploads nor long scripts. JavaScript (a small ZIP
writer and reader, uncompressed) downloads content and files one by one into one ZIP (`content.json`, files,
games; never password or config). Restore reads the ZIP on the teacher's device and sends it in small
authenticated pieces to staging tables, validates it exactly as normal editing does, previews counts, requires
the typed word "שחזור" and a backup downloaded in the last 3 hours, then applies in one transaction. Files are
copied in first and old files are never deleted. Nothing is stored in a public place.

## Hosting constraints (InfinityFree free plan)

Researched November 2026 from documentation and forums, not from the owner's account; verify before relying.

- PHP 8.4 and MySQL 8.0 / MariaDB 11.4 offered. PHP and MySQL only: no Node server, SSH or cron; no PHP email.
- Limits: 1 MB per HTML, PHP or JS file; 10 KB `.htaccess`; 10 MB for other files; oversized files are deleted
  silently. **50,000 hits a day; over it the site is offline for 24 hours.**
- A browser check on every URL blocks curl, bots and CI. So: no post-deploy health checks, no outside service may
  call the site, verify in a real browser. Same-origin fetches from a visitor's browser work after the check.
- Free SSL from the dashboard (renewal unverified); FTP with explicit TLS on `ftpupload.net:21`.
- **Hit budget:** every request counts. One CSS and one JS file per page, inline SVG icons, versioned asset names
  with long cache headers, no polling or autosave traffic.
- **"No English anywhere" cannot be fully guaranteed on this plan:** the host's browser-check, suspension and
  over-limit pages and some error pages are English, and Google's player and the phone's file chooser follow
  their own language. Premium hosting would remove the host pages but not Google's or the phone's. Accepted.

## Deployment

`test.yml` runs the PHP tests on PHP 8.4 with a MariaDB service, plus the Node ZIP tests. `deploy.yml` is manual
(`workflow_dispatch`), runs only from `main`, runs the tests first, then uploads `public/` by FTPS (SamKirkland
FTP-Deploy-Action pinned to a commit), excluding `config/**` and `uploads/**`, never with clean-slate. Credentials
(`FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`) are GitHub Secrets the owner enters. If FTPS fails, tell the owner
before any unencrypted option is considered. A manual upload fallback is documented in the README.

## Build stages and how each was checked

| Stage | Builds | Checked by |
|---|---|---|
| a. Foundation | structure, migrations, setup, login, headers, logo, test runner | setup lock, login, rate limit, session expiry, CSRF tests; Git-ignore check |
| b. Content | admin for decks, links, files, grades, topics; drafts, hide, duplicate, reorder, bin, conflicts; student pages, search; seeded decks | tests for Slides forms, visibility, permissions; phone and desktop walk-through |
| c. Games and summaries | game upload and sandbox, shim, prompts, summary editor and import | messy and broken replies, upload checks; hostile-game browser checks (no cookies, network, navigation or admin); storage persistence and blocked storage |
| d. Backup, guide, polish | backup and restore, teacher guide, README, accessibility | round-trip restore, damaged and hostile backups; every screen checked for English and RTL |
| e. Deploy | workflows, SSL, config, first deploy | live checklist below |
| f. Redesign | see `docs/design/plan.md` | after the owner chooses a direction |

Stages a to e are built; leftovers and the order of what remains are in `docs/status.md`.

## Done means (final verification)

Report each with what was and was not tested: phone and desktop RTL with no English in our UI (host exceptions
above); logo in header, home, login and browser icon; four decks open signed out; new deck and topic added from a
phone with no code change; a messy summary reply imports and a broken one gives Hebrew errors; admin actions fail
without login and CSRF; no secrets in the repo or its history; redeploy keeps content and a backup restores; the
live site works on the real host. Remind the owner to test on the school network and a student's phone.
