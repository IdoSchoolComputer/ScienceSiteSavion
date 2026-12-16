# Status and next steps

The living log. `docs/plan.md` holds the design that rarely changes; this file holds what is done, what is live,
what is unverified and what comes next. **Update it in the same commit as the change it describes.**
Last reconciled: 2026-12-03.

## Where things stand

- **Live** at https://sciencesavion.infy.click (InfinityFree free plan). Deployed by the GitHub Actions FTPS
  workflow on 2026-12-03 from commit `f030dfa` (run succeeded in about 1.5 minutes): design B2, the accessibility
  fixes, games on "התחלת המשחק", game file replacement, rename conflicts and summary images are live. Not yet
  looked at by the owner on the live site.
- **Tests:** 270 PHP checks (`tests/run.php`), 9 ZIP tests and 44 contrast checks (`tests/js/*.test.mjs`). All run
  in `test.yml`.
- **Design:** the owner chose **B2, "אלבום מדבקות" (sticker album)** on 2026-12-03. Built and deployed (see
  "Design rework" below).
- **Credits and licence (2026-12-03, owner's request):** footer on every page "נבנה על ידי עידו פלנר ואלון
  גנשפט · © כל הזכויות שמורות"; `LICENSE` changed from Apache 2.0 to all rights reserved (fonts, logo and teacher
  content excluded; versions up to `07038ea` stay under Apache 2.0). Not deployed yet.
- **Topic of the week (2026-12-16, owner's request, not committed, not deployed):** a teacher marks one topic with
  "נושא השבוע" in "כיתות ונושאים" (setting `weekly_topic`, no migration). The home page shows it as a sticker above
  the grades, only while the topic and its grade are visible. Pressing the button again clears it. PHP checks added to
  `tests/run.php` (signed out, missing CSRF, hidden, removed, restored, cleared); **written but not run**: no database
  in the agent's container. Not looked at in a browser at 390 px or on desktop.
- **Brief changes in force:** no quiz engine; games are uploaded HTML files; Gemini import is for summaries only
  (`docs/brief.md`, last section).

## Next steps, in order

1. **Owner:** look at the new design (deployed 2026-12-03) on a phone, a computer and the classroom projector. (Decided
   2026-12-03: games load only on "התחלת המשחק", built; the hero wording "לומדים מדעים, בקצב שלכם" stays.)
2. **Owner:** paste both copied prompts (summary, game) into real Gemini; send back the replies or the problems.
   Also check whether a teacher can get an `.html` file out of Gemini on a phone. Agent fixes whatever fails.
3. **Owner, on the live site:** upload the four adapted games (module 1, 453 KB, first), then check progress backup
   download, the in-game `alert` message, real fullscreen, phone width; try an image and a PDF upload; run a
   backup and a restore. Private-window test of the four decks; school network; a student's phone.
4. **Owner, on the live site:** open **בדיקת השרת** (`/admin/check`) and report what it shows; that settles most of
   "Not yet verified" below. Open `/app/` and check it shows the Hebrew "הדף לא נמצא" (the host honours
   `ErrorDocument`).
5. (Done 2026-12-02: sample game and summary; server check page; known-browser login counter and global limit;
   Hebrew `ErrorDocument` pages; no browser-default validation message can appear.)
6. **Agent:** deck title auto-fill (server reads the Google page title; empty on failure) and the deck viewer page.
7. **Agent:** drag reorder. (Done 2026-12-03: replacing a game's file in place; conflict detection for grade and
   topic renames; image blocks in summaries.)
8. (Done 2026-12-03: accessibility pass with `tools/a11y-check.js`, see "Design rework".) **Agent:** a pass over every
   error state for English and RTL, timed phone-size deck add, daily-hit estimate per page view.
9. **Decision pending:** HSTS. Check that the free certificate renews on its own first; an expired certificate
    under HSTS locks visitors out. If enabled: short max-age, no preload, renewal note in the README.

## Not yet verified

- The account's PHP version and extensions, PHP upload and post limits, execution time, InnoDB. (The upload limit
  matters for restore pieces of 512 KB, game files and images.)
- Whether the host's filters block `.html` game uploads through the admin (not yet tried on the live host).
- Sandbox plus `srcdoc` plus `frame-src` behaviour in the browsers students use, on the live host.
- How client IPs appear behind the host (affects the rate limit; `/admin/check` shows it).
- Whether InfinityFree honours `ErrorDocument` in `.htaccess` (checked only under Apache locally).
- Time for a backup with the four games (about 1.4 MB) and some images; PDF opening on phones; that `uploads/files`
  is created and blocked on the host.
- Whether the school's Google account keeps allowing public sharing. All four decks answered HTTP 200 without a
  login on 2026-11-29; the private-window test by a person is still required.
- Hits per page view and per class against the 50,000 a day limit; whether the host honours the long cache headers.
- Real Gemini output for both prompts.
- Fonts were checked in Chromium only, not on an iPhone or Windows.

## Known limitations and data issues

- "No English anywhere" cannot be fully met on the free plan: the host's browser-check, suspension, over-limit
  and some error pages are English, and Google's
  player and the phone's file chooser follow their own language. Everything the site controls is Hebrew.
- The downloaded backup is named `savion-science-backup-YYYY-MM-DD.zip` (English): a Hebrew name came out as
  "download" in headless Chromium.
- The seed filed the body-systems deck under "חזרה וסיכום", so the topic "מערכות בגוף ומאזן מים" has no slides.
  Move it with "עריכה" in the admin, on the live site.
- Summary rows saved before the Hebrew-unescaped JSON change are readable but not searchable until saved again
  (only local test data had any).
- The host's placeholder `htdocs/index2.html` is still there (English); the owner may delete it.
- The logo (`assets/logo.webp`, 170x150, white background) is small and looks soft on a projector; a larger copy
  would help.
- Deleting is always to the recycle bin; there is no permanent delete.
- Old game versions stay in `game_sources` after a file is replaced, and backups carry every stored version, so
  each replacement can add up to 1 MB to the database and the backup. Fine at school scale; pruning unused sources
  would need a decision (it ends the "nothing is ever lost" rule).

## What was built (all on `main` and live unless marked)

### Foundation
Front controller, automatic additive migrations, database sessions, security headers, Hebrew error pages, local
run scripts, test runner. Setup protected by the setup key; shared password; login, logout, CSRF; rate limit by
IP (waits grow to 5 minutes); session expiry; HTTPS required for the admin. Official logo, browser icons and a
logo-based palette. Change password (needs the current one, min 8 characters, ends other sessions).

### Content and admin
- Admin deck form (any Slides link form, preview, draft or publish; PowerPoint-in-Drive links get the "save as
  Google Slides" advice), topic form, content list grouped by grade and topic (edit, hide/show, duplicate, up/down,
  preview, publish, bin), grades and topics manager, recycle bin, edit-conflict screen for items, and (2026-12-03) for grade and topic renames: each form carries the version it was drawn from; a stale
  save changes nothing (name, grade, colour) and the page shows both names and the saved version. The last grade
  and topic used are remembered.
- Students: home (grades, topics, search, "נוספו לאחרונה"), grade pages, topic pages with decks, summaries, games,
  links and files; search over titles, topics, grades and summary text.
- Seed (editable): ז / המודל החלקיקי ותכונות החומר, ח / חזרה וסיכום, ח / התא, ח / אנרגיה וחשמל,
  ח / מערכות בגוף ומאזן מים (empty), with the four decks.

### Games
Upload `.html` (up to 1 MB, UTF-8) as a draft, preview at `/game/N`, publish. Embedded inline on the topic page in
a same-origin frame that runs the game in the nested sandbox (`docs/plan.md`). Shared progress groups (`scouts`
for the four module games), the module bar built by the topic page, "המצגות של הנושא" button, auto-height frames
(cap 12000 px), fullscreen with an iPhone fallback. `tools/adapt-games.php` makes the adapted copies of the four
supplied games. Checked in a browser: points set in module 1 appeared in module 2.
**Replacing a game's file** (2026-12-03): the game's "עריכה" page takes an optional new
file, checked like an upload. It keeps the game's place, title, status and progress group; the save goes through
the same version check as any edit (on a conflict the teacher picks the file again). A new `game_sources` row is
written, so a copy made with "שכפול" keeps the old game and the old source stays in the database. A published
game changes for students at once; the form and the message say so. Teacher guide updated. Tests: bad file, over
1 MB, missing CSRF, signed out, stale version, success, copy unchanged, save without a file. Checked in Chromium at
390 and 1280 px: upload through the page, no sideways scroll.

### Summaries and Gemini
`/admin/summary`: copy a Hebrew Gemini prompt, import the reply ("ייבוא חכם"), editable cards with problems
beside each, correction request, fact-check reminder, live preview, or write without Gemini. Format and parser
rules: `docs/gemini-formats.md`. Game prompt on the game upload screen. Checked at iPhone size: `230 V`,
`P = V · I`, `H₂O` render correctly.

**Image blocks** (2026-12-03): the summary editor has "+ תמונה" with the site's own file
picker. The image is stored like any upload (`FileStore`: content-sniffed, random name, outside the web root);
only JPG, PNG, WEBP and GIF are accepted here. A chosen image is added whichever button is pressed, so it is never
dropped. Each image needs a description (up to 300 characters): it is the `alt` text and the caption under the
image. Students load it from `/summary/{id}/image/{file}`, served only while that summary is visible and only for
files it uses; the editor preview uses `/admin/summary/image` (teachers only). An image block may point only at a
stored image (a hostile or missing ID shows as "חסר קובץ"). Backups carry them; a restored summary pointing at a
missing image is refused. Tests: no file, PDF, PHP named `.png`, CSRF, signed out, missing description, hostile
IDs, picked file with another button, escaping, serving, unused file, hidden summary, admin preview, backups.
Checked in Chromium at 390 and 1280 px: upload, preview, publish, student page; no sideways scroll; a11y passes.
An image added and then removed before saving stays in `uploads/files` (nothing is deleted for good).

### Links and files
`/admin/link`: `https://` links, one image (JPG, PNG, WEBP, GIF) or PDF up to the smaller of 10 MB and PHP's
limits. Extension and magic bytes must agree; random stored name; served by PHP at `/file/N` for visible items
only, `nosniff`, images with `default-src 'none'; sandbox`. Own Hebrew file picker.

### Backup and restore
Browser-built uncompressed ZIP (`assets/js/zip.js`): content, game sources and files; no password, sessions or
config. Restore: ZIP read in the browser, sent in 512 KB pieces to staging tables (migration 003) and
`uploads/restore/<job>/`, validated by the normal editing rules, preview of counts, typed word "שחזור", a backup
downloaded in the last 3 hours required, one transaction, old files never deleted, a job usable once. Tests cover
a full round trip, hostile and damaged archives, changed file bytes and signed-out access.

### Login limit, server check, error pages, samples (2026-12-02)
- **Login limit:** a browser that signed in before gets a signed `savion-device` cookie (HttpOnly, SameSite=Lax,
  path `/admin`, one year, `__Secure-` over HTTPS; HMAC with `settings.device_secret`). Its failures are counted on
  their own, so a shared school address cannot lock it out. Unknown browsers: per address, plus a global bucket
  (50 failures an hour). The token grants no access. Tests include a forged token.
- **Server check** `/admin/check` (linked at the bottom of the admin start page): PHP version and extensions,
  display_errors, database version, InnoDB per table, schema version, upload/post limits against the 1 MB game
  size, the file size the site accepts, time and memory limits, files folder writable, HTTPS detection, the
  address the server sees. No config values or paths. Checked at phone width.
- **Hebrew error pages:** `ErrorDocument 403/404 /index.php` (blocked paths still get the 403 first, then our
  Hebrew "not found"); `ErrorDocument 500 /error.html`, a static Hebrew page. The dev router mirrors it. Checked
  under Apache 2.4 + mod_php locally with 15 paths (code, config, uploads, dot files, `/index.php/app/...`,
  encoded and uppercase); none leaks a file.
- **Samples:** "דוגמאות לניסיון" on the admin start page adds a sample game and summary ("דוגמה:", drafts, last
  topic used); one click moves them all to the bin. Tracked by ID in `settings.sample_items`, so edits keep them
  tracked. Never added by a deploy. Checked in Chromium: points survive a reload inside the sandbox.
- Every form with input rules has `novalidate`; the others have none, so no English browser message can appear.

### Teacher guide
`/admin/guide`: decks and sharing, summaries and games with Gemini, links and files, editing and the bin,
grades and topics, working together, backup, password and safety, the sample buttons.

### Deploy
`test.yml` (every push: PHP 8.4 with MariaDB 11.4, plus the Node ZIP tests) and `deploy.yml` (by hand, `main`
only, tests first, FTPS to `ftpupload.net:21`, excludes `config/` and `uploads/`, no clean-slate). First run:
75 files in about 45 s, nothing deleted. `actions/checkout` is pinned by commit to v7.0.1 with no saved
credentials. State file `htdocs/.ftp-deploy-sync-state.json` is blocked from the web. Verification is done in a
browser, because the host's browser check blocks automated requests.

Live-host notes: database connection, migrations, seed, home page, topic pages, deck rendering, setup and login
were verified by the owner's session. HTTPS, rewrite rules, long cache headers, and blocked `app/` and
`config/` were seen. A private error log is at `htdocs/uploads/private/errors.log`.

## Design rework

2026-12-02: the owner found the old look ugly; research, three directions, then three takes on the lab notebook
(`docs/design/plan.md`). 2026-12-03: the owner chose **B2, "אלבום מדבקות"**, and it was built (on `main`, not yet
deployed):

- **Fonts** self-hosted, OFL (`public/assets/fonts/OFL.txt`): Secular One (headings), Assistant (text, variable
  400–800), Gveret Levin (handwriting, a few notes only); Hebrew and Latin subsets, about 86 KB in all, loaded
  only when used. Rubik removed.
- **Icons:** one inline SVG set in `icon()` (`helpers.php`); every emoji is gone (a test scans 11 pages).
- **Topic sticker colour and icon** (migration 004, `TopicStyle`): six colours, twelve icons with Hebrew names.
  Existing topics got a guess from their name (matter: atom/sky, the cell: cell/mint, body: heart/pink, energy:
  bolt/lilac, review: book/lemon). New topics: "לפי השם" by default; teachers change them in "כיתות ונושאים"
  under "צבע וסמל". Unknown values fall back to flask/sky. Backups now carry them; older backups get a guess.
- **Student pages:** dark header with the logo as a round sticker and grade menus; home with label-tape titles,
  die-cut topic stickers (numbered, alternately tilted, straight on hover), the newest game as a taped photo with a
  "חדש!" stamp (the logo as a big sticker when there is no game); topic page with a sticker header in the topic's
  colour, jump links with counts, games in a taped frame; grade, search, summary and error pages to match.
- **Admin:** same tokens and components, no tilt.
- **Checks:** all text/background pairs pass WCAG AA (`tests/js/contrast.test.mjs` reads the tokens from
  `app.css`). Checked in Chromium at 1280 and 390 px: home, topic, grade, search, summary, not-found, admin start,
  topics manager, new topic, summary import; no horizontal scroll, fonts load, no script errors. Reduced motion
  removes tilts and transitions.
- **Accessibility pass (2026-12-03):** `tools/a11y-check.js` (Playwright, local site) checks 19 student and admin
  pages at 1280 and 390 px: alt text, names for links and buttons, labels for fields, 24 px targets, one h1 and no
  skipped heading levels, landmarks, lang/dir, no tilt with reduced motion, no sideways scroll at 200% text, and a
  visible focus ring on everything Tab reaches. Fixed: sideways scroll at 200% (skip link, long topic titles, phone
  grade menu, server-check table now scrolls in its own box); a skipped heading level in "כיתות ונושאים"; no focus
  ring on game and deck frames (browsers style no iframe while focus is inside it, so `topic.js` marks the frame's
  box). All 19 pages pass. axe-core could not be used: the CDNs are blocked here and installing was not approved.
- **Games load on "התחלת המשחק" (2026-12-03, owner's decision):** the topic page shows a start card in the topic's
  colour instead of the game; pressing it puts the game frame in its place, moves focus into it and shows "מסך מלא".
  Nothing is requested from `/game/` until then (saves phone data and daily hits). Without script the button
  opens the game in its own window. Checked in Chromium at 1280 and 390 px: no `/game/` request before the press,
  one after, focus in the game, no sideways scroll, sample game progress kept across a reload; a11y check passes.
  Also: a `[hidden]` rule so buttons styled as flex stay hidden until script shows them.
- **Not verified:** iPhone and Windows rendering, the projector, real screen readers (VoiceOver, NVDA). The 2x2 deck grid on the home page was
written then dropped by the owner; it is in `git stash`, not in the repo.

## Extra ideas (not being built)

Paste box for game code; printable summaries; QR code per topic for the projector; teacher-visible change
history; automatic backup reminder.

## History

- 2026-11-29: plan approved; minimal core built (39 checks); first manual deploy through the File Manager. A file
  missing from that upload (`app/Config.php`, hidden by a case-insensitive ignore rule) was fixed live.
- 2026-12-02: games, admin management, summaries, links and files, search, password change and guide, backup and
  restore, then the first automatic deploy; design research and mockups; docs rewrite.
