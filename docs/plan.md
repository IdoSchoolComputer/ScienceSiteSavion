# Plan: science hub for חט״ב סביון (מדעים סביון גני יהודה)

## Context

The school's science site is an early Google Sites alpha. We are building the first real version: Hebrew-only, right-to-left, students without login, teachers using one shared password and an admin window, hosted on InfinityFree (free plan), deployed from the public repo `https://github.com/IdoSchoolComputer/ScienceSiteSavion.git`. The full brief is `docs/brief.md`.

## Step 0 (first thing after approval)

1. Save the whole brief as `docs/brief.md`, followed by the section "Changes agreed during planning" (copied from below). Where they conflict, the changes win.
2. Create a short `CLAUDE.md` that points to `docs/brief.md` and this plan (copy it to `docs/plan.md`), with the non-negotiable rules:
   - Hebrew only in everything students and teachers see; RTL.
   - No secrets in Git or its history.
   - A deploy or restore never silently overwrites teacher content, uploads or production config.
   - Ask before push, deploy, installing software, or anything that can delete live data.
   - Never open, change, commit or deploy the `Precode {...}` folder.
   - Teacher HTML games only ever run inside the sandbox described here.
   - No quiz engine (see changes).

## Changes agreed during planning (2026-11-29)

| Brief said | Now |
|---|---|
| Shared game engine, points, ranks, avatar, practice by topic, review advice (§5) | **Dropped.** Games are complete HTML files; whatever scoring they have lives inside them. |
| Quiz editor, quiz tile "שאלות לחידון", quiz bulk import (§6) | **Dropped.** The tile becomes **"משחק"**. Quizzes live inside the HTML games. |
| Gemini import for quizzes and summaries | Import is for **summaries only**. The game screen gets its own "העתקת הנחיה ל-Gemini" button. |
| Sample quiz items deletable in one click | Becomes one clearly labelled sample game and sample summary, deletable in one click. |
| Uploads: images and PDF only | Also **HTML games**, by **file upload only** (no paste box). |
| Alpha game rebuilt in the new site | You supplied four finished games in `FinalGames/`; they are uploaded like any other game, not rebuilt. |

## What was checked

- **Repo:** one branch `main`, only `LICENSE`. `gh` is logged in as IdoSchoolComputer.
- **Local folder:** not a Git repo; no `assets/logo.png`, no `reference/`. Contains `Precode {CLAUDE CODE DO NOT TOUCH AND DO NOT DEPLOY}` (file names seen in a listing; contents never opened).
- **Local tools:** Git, Node, `gh`, winget present. **No PHP, MySQL/MariaDB, Composer or Docker.**
- **Decks:** all four answered HTTP 200 to a request with no Google login, on both `/embed` and `/preview`. Titles match the brief, except deck 1's real title ends with "לכיתה ז". The new site seeds the real titles. Your private-window test is still required.
- **Alpha:** home page embeds the four decks; a subpage embeds the game as inline HTML.
- **InfinityFree (documentation and forum, not your account):** home page lists PHP 8.4 and MySQL 8.0 / MariaDB 11.4; 50,000 hits a day (over it: offline 24 h); per-file limits 1 MB HTML/PHP/JS, 10 KB `.htaccess`, 10 MB other (forum posts), oversized files deleted; browser check on every URL of free accounts, same-origin fetch after passing it described as working; free SSL from the dashboard; FTP with explicit TLS on `ftpupload.net:21` (forum posts, some report connection trouble).

## Architecture

Plain PHP (compatible with 8.1+, tested on 8.4), MariaDB/MySQL via PDO, vanilla JS and CSS. No framework, no Composer, no build step, no external requests from pages except Google Slides embeds.

```
LICENSE  README.md  CLAUDE.md  .gitignore
docs/            brief.md, plan.md, gemini-formats.md
assets/logo.png  your official file (source)
config.example.php
public/          uploaded to htdocs/
  .htaccess      HTTPS, front controller, block app/ config/ uploads/, Hebrew error pages
  index.php      front controller
  assets/        css, js, fonts (self-hosted Hebrew font), img (logo copies, icons)
  app/           Db, Auth, Content, Slides, Summary, Games, Files, Backup, View
    templates/   student, admin, errors, guide
    migrations/  001_init.php, ...
tools/           local dev router, logo resize/margin crop
tests/           run.php (small dependency-free runner) + *Test.php; js/*.test.mjs (node:test)
.github/workflows/  test.yml, deploy.yml
Never in Git: config/config.php, uploads/, backups, reference/, FinalGames/, Precode*/, claude-code-prompt.md
```
`public/config/config.php` (live and local) holds DB credentials and a setup key.

### Database (InnoDB, utf8mb4)

| Table | Columns / purpose |
|---|---|
| `settings` | name, value: password hash, session generation, schema version, setup lock |
| `grades` | id, name, position, hidden, deleted_at, version |
| `topics` | id, grade_id, name, description, position, hidden, deleted_at, version |
| `items` | id, topic_id, type (deck/summary/game/link/file), title, description, data (JSON text), status (draft/published), hidden, position, version, created_at, updated_at, published_at, deleted_at |
| `files` | id, random stored name, original name, mime, size, sha256 |
| `game_sources` | id, html (MEDIUMTEXT), size, sha256 |
| `login_attempts` | bucket, failures, locked_until, updated_at |
| `restore_jobs`, `restore_rows` | staging for restore |
| `schema_migrations` | version, applied_at |

Migrations run automatically on the first request after a deploy (a CI call would be blocked by the browser check), under a lock, additive and safe to re-run. One shared visibility query (published, not hidden, not deleted, parent topic and grade visible) is used by every student route, search, file and game.

## Screens

**Students:** home (logo, "מדעים סביון", grade ז / ח, topics, recently added, search); grade page; topic page (decks, summaries, games, links and files; empty sections hidden; friendly empty state); deck viewer; summary page; game player (full screen button, "restart"); search results; Hebrew 404/500.

**Admin:** setup (once); login; "מה תרצו להוסיף?" with **מצגת, סיכום, משחק, קישור או קובץ, נושא חדש**; one short form per type; preview then "פרסום" or "שמירה כטיוטה"; content list (filter by grade/topic; edit, duplicate, hide/show, up/down and drag, delete); grades and topics manager; recycle bin; backup and restore; change password; Hebrew teacher guide (with Gemini steps).

Forms remember the last grade and topic. All validation, confirm dialogs, file pickers and dates are our own Hebrew UI (no browser-default messages). Every editable record carries `version`; saving over a newer version shows a Hebrew conflict screen with both versions.

**Fast deck add (under a minute on a phone):** paste link → preview appears, title filled automatically (server reads the Google page title; if that fails, or Google answers with a sign-in page because the deck is private, the field stays empty) → grade/topic preselected → publish.

### Slides links

Accept edit, view, preview, present, share (`?usp=`), `/u/N/` and published `/d/e/…/pub` forms of `docs.google.com/presentation`; extract only the ID and build the embed URL ourselves with `hl=he`. Reject everything else with a Hebrew explanation. The preview always shows how to fix sharing ("שיתוף ← כל מי שקיבל את הקישור ← צופה") and asks the teacher to check in a private window; the server does not claim to detect access. Drive-uploaded PowerPoint links get a message explaining how to save as Google Slides.

Seed data (editable): ז / המודל החלקיקי ותכונות החומר: deck 1. ח / חזרה וסיכום: deck 2. ח / התא: deck 3. ח / אנרגיה וחשמל: deck 4. ח / מערכות בגוף ומאזן מים: empty topic. IDs are in the brief.

## HTML games and the sandbox

- **Upload:** `.html` only, up to 1 MB, valid UTF-8, stored as text in the database (never as a web-reachable file). Checks give Hebrew warnings: external links/CDNs (they will not load), no Hebrew or no `dir="rtl"`, use of `alert/confirm` or forms (blocked). Teacher must open the preview before publishing.
- **Running:** there is **no source endpoint** and no URL that serves a game as a page. The player page embeds the source as a JSON data block (every `<` written as the six characters `\u003c`); it passes the shared visibility query, and drafts render only for a logged-in admin preview. Our script builds `<iframe sandbox="allow-scripts allow-downloads">` via `srcdoc`. `allow-downloads` is the only extra. No `allow-same-origin`, popups, forms, modals or top navigation.
- **Isolation promise:** games cannot load anything from the internet or reach the site, the login or other pages. (CSP does not cover every channel, such as WebRTC, so we do not claim a game is fully offline.) A `srcdoc` frame must satisfy both the player's header policy and its own:
  - Player page header, exactly: `default-src 'none'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src data: blob:; font-src 'self' data:; connect-src 'none'; frame-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'`. **Never add nonces, hashes or `'strict-dynamic'`** here: they disable `'unsafe-inline'` and break the games. The page therefore has no other unescaped dynamic content.
  - Injected `<meta>` CSP: `default-src 'none'; script-src 'unsafe-inline' 'unsafe-eval'; style-src 'unsafe-inline'; img-src data: blob:; media-src data: blob:; font-src data:`.
  - Meta tag and storage shim go at the very start of the document (after any doctype), also for files without `<html>` or `<head>`.
  - `frame-src 'none'` is meant to stop the frame navigating itself elsewhere; a second `load` event also removes the frame.
- **Progress:** an injected shim replaces `localStorage`/`sessionStorage`. Games read storage synchronously while loading, so the parent writes the saved values (with `<` escaped) into the shim **before** building `srcdoc`; `postMessage` carries only writes. Parent checks the sender, limits size, stores per game in the student's browser, and falls back to memory if storage is unavailable. Optional advanced field: share progress between selected games (used by the four supplied games).
- **Limits to tell teachers:** games cannot load anything from the internet; a game can still contain any wording or content, so preview and fact-check it.
- **Gemini prompt (Hebrew):** one self-contained HTML file, Hebrew, `dir="rtl"`, mobile first, no external links/fonts/libraries, no personal details asked, no alert/forms, under 1 MB, filled with grade and topic, plus space for lesson material.

### The four finished games (`FinalGames/`, inspected 2026-11-29 by script)

`science_scouts_module1_particles.html` (453 KB), `module2_cells` (218 KB), `module3_body_repro` (386 KB), `module4_energy_electricity` (296 KB). All under 1 MB, `lang="he" dir="rtl"`, no external resources (images are embedded PNG/JPEG data), no network calls, forms, eval or cookies. They contain real quiz content: `FinalGames/` is Git-ignored and never deployed.

What they need, and how it is handled:
- **Module bar and "Google Sites links" dialog** (uses `window.top.location`): the brief forbids this. I make adapted copies in `reference/games/` with the bar, dialog, `goModule`, `applySavedLinks`, `saveLinks` and related text removed; originals stay untouched. A small local script does it, so newer versions you send can be re-adapted.
- **Shared points, avatar and rank** across the four (`science_scouts_*` keys): the four are placed in one shared-progress group. Without this each would start from zero.
- **Progress backup download and restore** (blob download, hidden file input): the sandbox gets `allow-downloads` in addition to `allow-scripts`. This lets a game offer a file download, which is the one extra permission; restore needs none.
- **`alert()` messages** (restore result): browser dialogs stay blocked; the shim shows the same Hebrew text as an in-game message.
- **Storage:** they already fall back to memory; the shim must preserve their existing key names.

Seeding: you upload the adapted copies through the admin (the same path teachers use). Suggested topics: module 1 → ז / המודל החלקיקי ותכונות החומר; module 2 → ח / התא; module 3 → ח / מערכות בגוף ומאזן מים; module 4 → ח / אנרגיה וחשמל.

## Summaries and the Gemini text format

Stored as blocks (heading, paragraph, bullet list, term + definition, image added in the editor) and rendered by the server with all text escaped; no rich HTML. Latin units, formulas and numbers (V, A, W, H₂O) are isolated left-to-right.

The copied prompt (filled with grade, topic, length, level; room for lesson material) requires exactly:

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

Parser (PHP, one implementation): strips code fences, bold, `#`, numbering and bullet marks; normalizes quotes, dashes, colons and invisible direction marks; joins continuation lines; works without the markers. Anything unrecognized or outside the block is shown to the teacher, never dropped. Result: editable cards with Hebrew problems beside each ("בחלק 2 אין טקסט"), a "copy correction request to Gemini" button, a fact-check reminder, and nothing published without approval.

## Files, links, search

Images (JPG, PNG, WEBP, GIF) and PDF only, checked by content and extension, renamed randomly, max the smaller of 10 MB and the server's PHP limit, stored in `uploads/` (blocked from direct access, created at runtime with its own deny file) and served by PHP with the visibility check and `nosniff`. Links: `https` only. Search: titles, descriptions, topic names, summary text.

## Security

- Password only as `password_hash()`. Setup needs the setup key you write into `config.php` via the File Manager; it locks once a password exists. No default password.
- Reset (documented): delete the password row in phpMyAdmin; setup reopens and still needs the key.
- Rate limit by IP with short growing waits (max 5 minutes). A browser that logged in before gets its own counter, so someone on the school's shared IP cannot lock teachers out.
- Cookies Secure, HttpOnly, SameSite=Lax; ID regenerated at login; idle expiry 8 h, absolute 24 h; logout; password change requires the current one and ends other sessions.
- A single admin router enforces login on every admin route and CSRF on every change.
- Prepared statements only; escaping by default; security headers and CSP per page type; HTTPS redirect; HSTS only with a short max-age and no preload (first check whether the free certificate renews automatically, because an expired one under HSTS blocks visitors; README gets a renewal note); PHP errors off and logged privately.
- Title fetching only ever contacts `docs.google.com` with an extracted ID.
- No student personal data, analytics or trackers.

## Backup and restore

Done in the browser, so it needs neither PHP's ZipArchive nor large uploads or long scripts: JavaScript (own small ZIP writer/reader, uncompressed) downloads content in pages and files one by one and builds one ZIP (`content.json`, `files/`, `games/`; no password or config). Restore reads the ZIP on the teacher's device, sends it in small authenticated pieces to staging tables, shows a preview (counts, what will be added, replaced and removed), requires typed confirmation, requires downloading a current backup first, then applies in one transaction. Replaced files are kept until the new state is verified. The server validates everything exactly as in normal editing. Nothing is stored in a public place.

## Daily-hit budget (50,000; exceeding it takes the site offline for 24 h)

Every request counts. One CSS and one JS file per page, inline SVG icons, versioned asset names with long cache headers (check in a2 that the host honours them), no polling or autosave traffic. In a2, estimate hits per page view and what a class of students costs.

## Hosting limitation to accept (brief §9.4)

**"No English anywhere" cannot be fully guaranteed on the free plan.** InfinityFree's browser-check page, its suspension and over-limit pages, and some of its error pages are controlled by the host. Google's embedded player and the phone's own file chooser follow their own language settings. Options: accept this (my plan), or move to premium hosting, which removes the host pages but not Google's or the phone's. Everything we control is Hebrew.

## Build stages (show a working result and commit after each)

**Before (a):** with your OK, install PHP 8.4 and MariaDB (11.4 if offered) with winget. `git init`, connect the remote, check out `main` keeping `LICENSE`; the first commit includes `.gitignore` (Precode, `FinalGames/`, `reference/`, `claude-code-prompt.md`, config, uploads, backups, dumps, ZIPs, local Claude settings). Commit author set for this repo only.

| Stage | Builds | Checked by |
|---|---|---|
| a. Foundation | structure, migrations, setup, login, security headers, logo and palette, local run commands, test runner, a protected diagnostics page (PHP version, extensions, upload limits, InnoDB, writability, HTTPS detection) | tests: setup lock, login, rate limit, session expiry, CSRF; Git ignore check |
| a2. Optional early live probe (asks first) | deploy the skeleton | real values from diagnostics; FTPS works; uploading a scripted HTML file is not blocked by the host; sandbox runs behind the browser check |
| b. Content | admin for decks, links, files, grades, topics; drafts, hide, duplicate, reorder, recycle bin, conflicts; student pages and search; four decks seeded | tests: Slides link forms, visibility, permissions; phone and desktop walk-through; timed phone-size deck add |
| c. Games and summaries | upload, sandbox, shim, game prompt; summary editor, prompt, import | tests: messy and broken replies, upload checks; browser tests that a hostile sample game cannot read cookies, reach the network, navigate away or touch admin; storage persists and survives blocked storage. **You:** try both copied prompts in real Gemini and send me the results; I fix failures. The four games tried: play, shared points, progress backup and restore, no links dialog. |
| d. Backup, guide, polish | backup/restore, Hebrew teacher guide, README, accessibility (keyboard, focus, contrast, 200% text, reduced motion), error states | round-trip restore test, damaged and hostile backup files; every screen and error checked for English and RTL |
| e. Deploy (asks first) | workflows, SSL, config, first manual deploy | live checklist below |

**Deployment:** `test.yml` runs the PHP tests on PHP 8.4 with a MariaDB service, plus a Node step with dependency-free `node:test` tests for the browser ZIP writer/reader (round trip, damaged and hostile archives). `deploy.yml` is manual (`workflow_dispatch`), runs tests, then uploads `public/` with SamKirkland FTP-Deploy-Action (pinned to a commit), `protocol: ftps`, port 21, excluding `config/**` and `uploads/**`, never with clean-slate. Its state file is blocked from the web. If FTPS fails I tell you before any unencrypted option is used. README documents manual File Manager/FTP upload. No post-deploy HTTP checks; verification is in your browser.

## What I need from you

| When | Item |
|---|---|
| Before (a) | Official logo at `assets/logo.png` (or SVG). It will be public in the repo. Without it I leave the space empty, with no substitute. |
| Before (a) | OK to install PHP and MariaDB, and to download one open-licensed Hebrew font (I'll name file, source and size). |
| Before first commit | Commit email: your global Git email is a personal Gmail and the repo is public. I recommend the GitHub no-reply address. |
| Before first commit | `docs/brief.md` will be public and says it is your son's school. Keep that wording or remove it? |
| Before (b) | Confirm the seed grades and topics above. Topic names "המודל החלקיקי ותכונות החומר" and "חזרה וסיכום" are my proposals (the alpha's grade-7 page is called "חומרים כיתה ז"). All are renameable in the admin. |
| Stage c | Upload the adapted game copies and play each one; Gemini tests. |
| a2 / e | Domain; PHP version shown in the panel; SSL via dash.infinityfree.com → Free SSL Certificates (exact steps given then); database created in the panel; `config.php` created in File Manager (you type secrets there, never in chat); GitHub Secrets for FTP host, user, password; approval to push and deploy. |
| e | Private-window test of the four decks; test on the school network and a student's phone. |

## Not yet verified

Your account's PHP version and extensions; PHP upload limit (forum figures 10 or 20 MB), execution time; InnoDB availability; whether the host's filters block HTML uploads (if so, I bring you options); sandbox + `srcdoc` + `frame-src` behaviour (tested in stage c); how client IPs appear behind the host; whether teachers can **get an `.html` file out of Gemini on a phone** (upload-only depends on it; you test in stage c, and if it is hard we reconsider a paste box); whether the school's Google account keeps allowing public sharing.

## Final verification ("done means")

Report for each, with what was and wasn't tested: phone and desktop RTL with no English in our UI (host exceptions above); logo in header, home, login, browser icon; four decks open signed out; new deck and topic added from a phone with no code change; messy summary reply imports and broken one gives Hebrew errors; admin actions fail without login and CSRF; secret scan of repo and history; redeploy keeps content and backup restores; live site works on the real host, with a reminder to test school network and a student phone.

## Extra ideas (not being built)

Paste box for game code; printable summaries; QR code per topic for the projector; teacher-visible change history; automatic backup reminder.

## Status (updated 2026-12-02)

Live: everything on `main` up to 98e388c, deployed 2026-12-02 by the GitHub Actions FTPS workflow (see "Live deployment").

At the owner's request, only a minimal working core was built first (2026-11-29). Continue from here.

### Design rework (2026-12-02)

The owner finds the current look ugly. `docs/design/plan.md` has the diagnosis, research with sources, mockups
(`docs/design/mockups/`, screenshots in `docs/design/screens/`), a design system outline and build stages.
The owner chose direction B, "מחברת מעבדה", and asked for a stronger version; round 3 offers B1 (lab journal,
recommended), B2 (sticker album) and B3 (index cards). **Do not restyle the site until the owner picks one.**

### Backup and restore, built on 2026-12-02 (198 PHP checks + 9 ZIP tests)

- **"גיבוי"** in the admin nav (`/admin/backup`). Backup: the browser fetches `/admin/backup/content` (all grades, topics, items incl. drafts and bin, game sources, file metadata; never password, sessions or config) and each file from `/admin/backup/file?id=N`, builds an uncompressed ZIP with `assets/js/zip.js`, and downloads `savion-science-backup-YYYY-MM-DD.zip`. The download time is recorded (`settings.last_backup_at`).
- Restore: the ZIP is read in the browser; `content.json` goes to `restore_rows` in pieces (migration 003), files to `uploads/restore/<job>/` (checked by content). Preview validates with the editing rules (`Backup::validate`), checks file checksums, and shows current vs backup counts. Apply needs the typed word "שחזור" and a backup downloaded in the last 3 hours; files are copied in first, then one transaction replaces all content; old files are never deleted; the job and staging are removed; a job can be used once.
- Tests: full round trip through the routes (restored data equals the backup), typed word, CSRF, fresh-backup rule, hostile backup (javascript: link, `../` file name), damaged JSON, changed file bytes, non-image file, cancel, newer format version, signed-out access. `tests/js/zip.test.mjs`: round trip, CRC, damaged, cut-off, unsafe and duplicate names, compressed entries, bad offsets, entry limit; added as a `js` job in `test.yml`.
- Checked in Chromium at phone size: download, change, check (preview table), refuse without the word, restore (home page identical to before), damaged ZIP message.
- **Exception to "no English"**: the downloaded file is named `savion-science-backup-….zip`; a Hebrew name came out as "download" in headless Chromium, so I chose the reliable name.
- **To verify on the live host**: PHP upload and post limits for restore pieces (512 KB) and files; time for a backup with the four games (~1.4 MB) and some images.

### Password change, teacher guide, PowerPoint links, built on 2026-12-02 (179 automated checks)

- **"החלפת סיסמה"** (`/admin/password`, linked next to "יציאה"): needs the current password, rate-limited, min 8 characters; stores a new hash and a new session generation, so every other device is signed out while this one stays in. Tested with a second signed-in device.
- **"מדריך למורים"** (`/admin/guide`, in the admin nav): short Hebrew sections for decks (sharing and the private-window check), summaries with Gemini, games with Gemini (sandbox limits), links and files, editing and the bin, grades and topics, working together, password and safety. Backup is not in it yet (not built).
- **Deck form**: a PowerPoint link from Drive, or one opened in Slides without converting (`rtpof=true`), gets the "שמירה כ-Google Slides" advice instead of being saved.
- **Test**: the visible text of 14 admin and student pages is scanned for English words (brand names allowed).

### Search, recently added, grade pages, built on 2026-12-02 (166 automated checks)

- Home: search box in the hero and a "נוספו לאחרונה" list (6 newest published materials). Grade headings link to `/grade/N`, which lists the grade's topics; topic breadcrumbs link there too.
- `/search?q=`: every word (2+ letters, up to 6) must appear in the title, topic, grade or summary text; `%` and `_` are literal. Results: matching topics, then materials with grade and topic. Only visible content; drafts never appear. Checked at phone and desktop size, no cookies set for visitors.
- Item data JSON is now stored with Hebrew unescaped (so summary text is searchable). Older rows written with `\u` escapes are still read correctly but their summary text is not searchable until saved again (only the local test data had any).

### Links and files, built on 2026-12-02 (155 automated checks)

- **Admin "קישור או קובץ"** (`/admin/link`): title, topic, and either an `https://` link or one image (JPG, PNG, WEBP, GIF) or PDF, up to the smaller of 10 MB and PHP's upload limits. A Google Slides link is sent to "מצגת" instead. Publish or draft; edit (title, topic, link), hide, duplicate, reorder and bin like other items.
- **Checks**: extension and real content must agree (magic bytes; no `fileinfo` needed); Hebrew errors for too big, wrong type, both or neither given. Stored as `uploads/files/<32 hex>.<ext>`, original name kept only for display (paths and direction marks removed). `uploads/.htaccess` (Require all denied) is created as a second guard; the main `.htaccess` already blocks `uploads/`.
- **Serving**: `/file/N` (item ID) only for visible items, drafts for a signed-in teacher (no-store); `nosniff`; images with `default-src 'none'; sandbox`; PDFs keep the default policy so the browser viewer works. Students get no session.
- **Topic page**: "קישורים וקבצים" section: images inline, PDFs with size, links open in a new tab with `noopener noreferrer`.
- **Hebrew file picker** on the game and file forms (own "בחירת קובץ" button and "לא נבחר קובץ"), checked with an English-language browser.
- Config gained optional `uploads_dir` (tests use a temporary folder).
- **To verify on the live host**: PHP upload limits (the form shows the real limit), that `uploads/files` is created and blocked, PDF opening on phones.

### Summaries and Gemini prompts, built on 2026-12-02 (137 automated checks; on branch `claude/awesome-carson-rialhe`)

- **Admin "סיכום"** (`/admin/summary`): step 1 copies a Hebrew Gemini prompt filled with grade, topic, length and level (menus update it by themselves; a button without JavaScript). Step 2, "ייבוא חכם", takes Gemini's whole reply. Also "כתיבת סיכום בלי Gemini".
- **Card editor**: title, abstract, topic, and one card per block (section, paragraph, bullet, term) with up/down/delete and "+ חלק/פסקה/נקודה/מושג"; Hebrew problems beside each card and at the top; a correction request to copy back to Gemini; chatbot text outside the markers shown apart; a "טקסט שלא זוהה" box that must be emptied before saving; a fact-check reminder; a live preview of what students see. Draft, publish, edit (same editor) and the same conflict warning as other items. Everything is plain form posts; Enter submits "בדיקה", never a card button.
- **Students**: summaries listed on the topic page (title and abstract) and shown at `/summary/N`. All text escaped; Latin units and formulas isolated left-to-right (`text_with_ltr()`).
- **Game prompt**: "אין לכם עדיין משחק? יוצרים אותו עם Gemini" on the game upload screen, filled with grade and topic.
- `docs/gemini-formats.md` documents the format, what the reader tolerates and what it refuses to guess.
- Checked in Chromium at iPhone size: copy button fills the clipboard, messy reply imports, problems show on the right card, published page renders `230 V`, `P = V · I`, `H₂O` correctly; no English text, no horizontal scroll, no script errors.
- **Owner to do**: paste both copied prompts into real Gemini and send the replies (or problems) back, as the brief asks. Also check whether a teacher can get an `.html` file out of Gemini on a phone.
- **Not built**: images inside summaries (uploads now exist; the editor needs an image block), the sample summary and sample game deletable in one click, search over summaries.

### Admin management, built on 2026-12-02 (97 automated checks; on `main`, deployed 2026-12-02)

- **Content list** (`/admin`) grouped by grade and topic, including hidden items and empty topics, with per-item: edit, hide/show, duplicate (a draft copy), move up/down, preview (games), publish (drafts), remove (to the recycle bin). Admin nav: ראשי, כיתות ונושאים, סל המחזור, the student view.
- **Edit** (`/admin/item?id=N`): title, topic (moving to another topic puts it last there), deck link, game progress group. Saves only over the version the teacher opened; otherwise a Hebrew conflict screen shows the saved title and offers "שמירה בכל זאת" or discarding. This fixes the known data issue: the body-systems deck can now be moved to its topic from the admin.
- **Grades and topics** (`/admin/structure`): add a grade; rename; move a topic to another grade; reorder, hide, remove. Removing a grade or topic takes its contents with it; restoring brings them back.
- **Recycle bin** (`/admin/bin`): removed grades, topics and items with Hebrew dates and restore; warns when the parent is also in the bin. There is no permanent delete.
- New topic form remembers the grade of the last topic used. Admin topic pickers include hidden topics (marked "מוסתר").
- All new actions go through the admin router (login + CSRF), tested both ways. Checked in Chromium at iPhone size: no English text, no horizontal scroll; conflict flow tried with two tabs.
- **Not built:** drag-to-reorder (buttons only), conflict detection for grade/topic renames (items only), replacing a game's file in place (upload again instead).

### Docs, 2026-12-02 (on GitHub `main`, commits f2f0c48 and a63982f)

- `README.md` rewritten for the owner and for AI coding agents: what AI is used for (Claude Code to build; Gemini for teachers by copy and paste, no AI API in the site), a status table, the Gemini flow and summary format, why AI-made games are sandboxed, files to read first, agent rules and habits, a code map, and local run commands for systems other than Windows (those commands were not run). Deploy, error log, password reset and backup sections unchanged.
- `CLAUDE.md` gained the rule: integrate no AI API and require no API keys; teachers use Gemini by copy and paste only.
- Agents: keep this Status section current after each change.

### Games, built on 2026-12-02 (63 automated checks; on GitHub `main` as commit 4d080e0, deployed 2026-12-02)

Changes agreed with the owner, which win over the earlier text of this plan:
- **Games are embedded inline on the topic page**, like the early alpha, instead of only a link to a player page. The topic page embeds `/game/N` in a same-origin frame; that player page carries the strict policy below and runs the game in a nested sandboxed `srcdoc` frame. The topic page's own policy now allows `frame-src 'self'` as well as Google Slides.
- **The Google Sites module bar and links dialog are replaced by live-site links.** The adapted copies have the bar, the dialog and the top-window navigation removed. The topic page draws its own module bar: the topics that have a published game in the same progress group (across grades, in site order), each linking to its topic page, plus a "המצגות של הנושא" button that jumps to that topic's slide decks.
- **Games show in full**: the game reports its height; the player and the topic page resize the frames so there is no inner scrollbar (capped at 12000 px).
- **Fullscreen**: a "מסך מלא" button on every game. Real fullscreen where the browser allows it; otherwise the game fills the window with a close button and Escape (iPhones, iPads). The player page has its own button when opened alone.
- **Upload** (admin, "משחק"): `.html` up to 1 MB, valid UTF-8, stored in `game_sources` (no migration needed), saved as a draft, previewed at `/game/N` (teachers only for drafts), then published. Warnings for external resources, missing Hebrew or `dir="rtl"`, `alert/confirm`, forms. Optional progress group name (use `scouts` for the four module games).
- **Progress** is kept per group in the student's browser (`savion:group:<name>` or `savion:game:<id>`); the game sees a replacement `localStorage`/`sessionStorage`, and `alert()` shows an in-game message. Checked in a browser: points set in module 1 appeared in module 2.
- `tools/adapt-games.php` makes the adapted copies from `FinalGames/` into `reference/games/` (both Git-ignored).
- **Still to verify**: progress backup download inside the sandbox, the in-game `alert` message, real fullscreen with a genuine click, phone width, and the same on the live host (including the live host's upload limits: upload module 1, 453 KB, first).
- **Known data issue**: the seed files the body-systems deck under "חזרה וסיכום", so the topic "מערכות בגוף ומאזן מים" has no slides. It can now be moved with "עריכה" in the admin (a teacher or the owner does it on the live site).
- **Looks**: new stylesheet (gradient hero, topic tiles with icons, breadcrumbs, rounded cards, phone layout). The home page does not show the decks; the 2x2 deck grid was written, then dropped by the owner ("nvm"; it is in `git stash`).

### Built and tested locally (39 automated checks, plus an HTTP smoke test)

- Foundation: front controller, automatic migrations, database sessions, security headers, Hebrew error pages, local run script, test runner.
- Setup protected by the setup key, shared password, login, logout, CSRF, rate limit by IP, session expiry, HTTPS requirement for the admin.
- Admin: add a Google Slides deck (preview, publish or draft), add a topic, publish a draft, remove (soft delete).
- Students: home by grade and topic, topic page with embedded decks.
- Seed: grades ז and ח, topics, the four decks (seed names still need the owner's confirmation).

### Not built yet

Stage a leftovers
- (Done: official logo, browser icons and logo-based palette.)
- (Done: change-password screen.) Diagnostics page (PHP version, extensions, limits, InnoDB, writability, HTTPS detection).
- Separate rate-limit counter for previously trusted browsers, and the global limit (today: per IP only, so a shared school IP can delay teachers up to 5 minutes).
- Custom Hebrew messages for any browser-default validation; `ErrorDocument` pages in `.htaccess`.

Stage b leftovers
- (Done 2026-12-02: edit, duplicate, hide/show, reorder with buttons, recycle bin, conflict warning, grades and topics manager.) Drag reorder still to do.
- (Done: links, images and PDF uploads, grade page, recently added, search.) Deck viewer page.
- (Done: Drive PowerPoint message; last grade remembered.) Deck title auto-fill.
- Timed phone-size deck add and a visual phone and desktop walk-through (not done).

Stage c (games and summaries done locally, see above)
- One sample game and sample summary, deletable in one click.
- Owner's real-Gemini test of both prompts, then fixes.

Stage d
- (Done: browser-side backup and restore with `node:test` tests.)
- (Done: Hebrew teacher guide, including backup.) README sections for backup/restore and the deploy workflow (the rest of the README is written); accessibility pass; check every screen for English and RTL.

Stage e
- `.github/workflows/test.yml` and `deploy.yml`, GitHub Secrets, push (ask first).
- SSL, HSTS decision and renewal note, cache headers and daily-hit estimate, live checklist.

## Live deployment

### 2026-12-02, first automatic deploy (GitHub Actions, FTPS)

- Deploy workflow run 46842636186, started by hand from `main` at commit 98e388c. Tests passed (PHP and JS), then FTPS to `ftpupload.net:21` worked from GitHub's servers: 75 files uploaded in about 45 s, nothing deleted, `config/` and `uploads/` not touched. The sync state file is `htdocs/.ftp-deploy-sync-state.json` (blocked by `.htaccess`); later deploys upload only changes.
- Now live: everything up to 98e388c: games, admin management, summaries and Gemini import, links and files, search, recently added and grade pages, password change, teacher guide, backup and restore, and the fix that keeps student game pages free of sessions. Migration 003 (restore staging tables, additive) runs on the first request.
- The owner confirmed the site works after the deploy. Not yet checked live one by one: the new features above, game upload limits (module 1, 453 KB, first), file uploads, backup and restore on the host, phone and school network.
- Next deploys: Actions → Deploy → Run workflow on `main`. GitHub warns that the pinned `actions/checkout` (v4.2.2) runs on deprecated Node 20; update the pin when convenient.

### 2026-11-29, by hand through the File Manager

- Site: https://sciencesavion.infy.click, free plan.
- The MySQL database was created in the control panel (connection details stay in the live config only).
- The contents of `public/` at commit 9e62c3e were uploaded to `htdocs/` with "Upload & Extract". `htdocs/config/config.php` was created with placeholders; the owner fills in the database password and setup key.
- Seen live: HTTPS, rewrite rules, Hebrew error page, CSS and fonts, long cache headers, `app/` and `config/` blocked. Not yet verified: database connection, migrations, setup, login, decks (all need the owner's config), PHP version, InnoDB.
- Blocked and unknown pages: a blocked path redirects to the host's own (English) error page.
- The host's placeholder `htdocs/index2.html` is still there (English; owner may delete it).
- Code on the live host until 2026-12-02: up to commit 94243c4 (superseded by the automatic deploy above).
- Fixed on the live host: `app/Config.php` had been left out by a case-insensitive ignore rule. A private log (`uploads/private/errors.log`) was added.
- Verified live (2026-11-29): database connection, migrations, seed, home page, all five topic pages, a deck rendering, redirect to setup. Still to verify live: setup, login, adding content, PHP version, InnoDB, signed-out and school-network deck access, phone.
- Added: quick links bar, the official logo (`assets/logo.webp`, 170x150, white background) with browser icons, and a palette taken from it. A higher-resolution logo would look sharper on a projector.
- Verified live by the owner's session: first-time setup and login work (admin screen reached).
