# Science hub for חט״ב סביון

A Hebrew, right-to-left science site: students browse Google Slides decks and play HTML games with no login;
teachers add content in an admin window with one shared password. Plain PHP + MariaDB, vanilla JS and CSS, on
InfinityFree's free plan. Live at https://sciencesavion.infy.click.

## Read first, in this order

1. `docs/status.md`: what is done, live, unverified and next. **Start here.**
2. `docs/plan.md`: the approved design, sandbox policies, security model, hosting limits.
3. `docs/brief.md`: the owner's original brief. Its last section, "Changes agreed during planning", wins over the rest.
4. `docs/gemini-formats.md` when touching prompts or the summary parser; `docs/design/plan.md` for the redesign.

Where files disagree: the brief's last section, then `docs/plan.md`, then the rest of the brief.

## Non-negotiable rules

- Everything students and teachers see is in Hebrew, right-to-left.
- No secrets in Git or its history: no password or hash, database or FTP credentials, keys, real config, backups or uploads. The repo is public.
- A deploy or restore never silently overwrites teacher content, uploads or the production config.
- Ask before pushing, deploying, installing software, or anything that can delete live data. Approving a plan or a commit is not approval to push or deploy.
- Never open, change, commit or deploy the `Precode {...}` folder, except to read a file the owner asks for by name or kind (so far: the logo).
- `FinalGames/` and `reference/` are never committed or deployed. Originals in `FinalGames/` are not modified.
- Teacher HTML games only ever run inside the sandbox described in `docs/plan.md`. Do not loosen its policies.
- No quiz engine, quiz editor, points, ranks or avatar: games are complete HTML files.
- Integrate no AI API and require no API keys. Teachers use Gemini by copy and paste only.
- Use only the official school logo from `assets/` (`logo.webp`). Never draw, recreate or generate one.
- The design is B2, "אלבום מדבקות" (`docs/design/plan.md` §4b, `docs/status.md`). Keep new screens in it; do not
  change direction without the owner. Every colour pair must pass `tests/js/contrast.test.mjs`.
- Never ask the owner to paste secrets into chat; say where to type them (File Manager, GitHub Secrets).

## Commands

```sh
tools/dev.sh                 # local site + database (Windows: tools\dev.ps1), http://127.0.0.1:8080
tools/dev.sh --test          # PHP tests (Windows: tools\dev.ps1 -Test)
node --test 'tests/js/*.test.mjs'   # ZIP and colour-contrast tests
SAVION_ADMIN_PASSWORD=... node tools/a11y-check.js   # accessibility check of a running local site
php tests/run.php            # needs SAVION_TEST_DB_* variables; the database name must end in _test (it is wiped)
```

No database in your container? See "Other systems" in `README.md`. Run all tests before every commit.

## Working conventions

- **Keep docs true.** In the same commit as a change, update `docs/status.md` (what changed, what you verified,
  what you could not). Change `docs/plan.md` only for design decisions, and `docs/gemini-formats.md` together
  with `GeminiPrompts.php` and `SummaryParser.php`. Keep the README status table in step.
- **Report faithfully.** Say what you actually tested and what you could not (the live host cannot be called from
  CI or from here: its browser check blocks it, so live checks are the owner's, in a real browser).
- **Hebrew UI.** No English in placeholders, validation messages, tab titles, error pages or confirmations; replace
  browser-default messages and file-picker labels. Check mixed content (`230 V`, `H₂O`, numbers) for reversal using
  `text_with_ltr()`. Brand names (Google, Gemini) may stay. Code, comments and the README are English.
- **Admin routes** go through the single admin router in `public/app/App.php` (login + CSRF), with tests for the
  signed-out and missing-CSRF cases. Never add a route that bypasses it.
- **Student content** is read only through the one shared visibility query. Drafts, hidden items and the bin must
  never reach students, search, files or games.
- **SQL:** prepared statements only. **Output:** escaped by default. **Migrations:** new numbered file, additive,
  safe to re-run; never edit an applied one.
- **Hosting limits shape the code:** files under 1 MB (HTML/PHP/JS), `.htaccess` under 10 KB, few requests per page
  (50,000 hits a day or offline for 24 h), no PHP mail, no cron. Keep dependencies at zero.
- **Tests first for risky areas:** login and permissions, CSRF, visibility, Slides links, uploads, the game sandbox,
  the Gemini parser, backup and restore. Add messy and hostile inputs, not only happy paths.
- **Check UI in a browser** (Chromium and Playwright are available in cloud sessions) at phone size (390 px) and
  desktop, with no horizontal scroll, before calling a screen done.
- **Do not add features beyond the request.** Put extra ideas in the "Extra ideas" list of `docs/status.md`.

## Git

- Work on the branch the session gives you; commit small, with a message saying why. Push only when asked.
- Never create a pull request unless the owner asks. Never force-push or rewrite history.
- Before committing, check `git status` for anything covered by the rules above (config, uploads, ZIPs, `*.sql`).
- The owner's global Git email is personal and the repo is public: do not change author settings without asking.

## Working with the owner

The owner is the only person who uses Claude Code. Give exact click-by-click steps for
dashboards (InfinityFree, GitHub), keep questions few and decision-ready, and give a recommendation rather than a
survey of options. If a requirement cannot be met on this hosting, say so and offer options; do not quietly weaken it.
