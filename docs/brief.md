# Task: Build the science hub for חט״ב סביון

You are building a real website for a middle school. I (the repo owner) am the only person who will use Claude Code. After handover, **teachers will have only the website's admin window and Gemini Pro (Google's education edition)**. They must never need to touch code, Git, FTP, the hosting panel, or Claude.

## 1. What exists today

- Early alpha (Google Sites): https://sites.google.com/educ.org.il/madaim-hativasavion/%D7%91%D7%99%D7%AA
- Site name: **מדעים סביון גני יהודה**. Home heading: **מדעים סביון**.
- Pages: בית, חומרים כיתה ז, התא כיתה ח, מערכות בגוף ומאזן מים, אנרגיה וחשמל.
- The home page embeds four Google Slides decks. Seed the new site with them (check each title against the deck itself; grade and topic must stay editable):

| Title | Grade | Google Slides ID |
|---|---|---|
| המודל החלקיקי ותכונות החומר - מדריך לחזרה | ז | `1EywiYQLEzdZuqL7SkRZ02VggYCIxk56iKAZz1DJEZak` |
| מדעים לכיתה ח' - סיכום מלא ללמידה עצמית | ח | `1kh-PijCWDZKIDKIgErRuYQv46NqQqMJLv46e05CKzVU` |
| התא - מבנה, תפקוד וחלוקת התא - מדריך חזרה | ח | `1a1N7pYgVIjOOJOdN9keY7wnOttAMLuXrtewPxBOJFD8` |
| מדעים לכיתה ח' - אנרגיה וחשמל | ח | `1aaVhx4zmmLsrfNZPqGoacnNvnazai6CjZF-tcnkxQdI` |

- Each subpage embeds a custom HTML learning game, "הרפתקת המדע בצופים". It has four modules (particle model; the cell; human body, water and reproduction; energy and electricity), points, ranks, a customizable avatar, a learning center with summaries, a practice and quiz arena with topic selection, and a recommendation to review after mistakes. It also makes someone paste page URLs into a "Google Sites links" dialog. The new site must not need anything like that.
- The alpha shows what the site should do. It is not a design to copy. If `reference/` in the repo contains the game's source or screenshots, study them. Otherwise, try to read the live pages, and ask me for the source if you can't.

## 2. Fixed decisions

- **Repo:** https://github.com/IdoSchoolComputer/ScienceSiteSavion.git (public; it started with only a LICENSE file, which you should keep).
- **Hosting:** InfinityFree (dash.infinityfree.com). I already have the domain and hosting set up. Ask me for the domain, the plan type and the PHP version when you need them.
- **Students:** no login. They browse slides and play games.
- **Teachers:** they edit through an admin window, signing in with **one shared password**. No individual accounts.
- **Quizzes:** I have them but need to edit them first, and I'll add them later. Build the game and quiz system now. Do **not** write real quiz content or copy the alpha's questions. For testing, use a few clearly labeled sample items that I can delete in one click.

## 3. Hosting constraints (design around these)

Check these against InfinityFree's current documentation and my account before relying on them. They were researched in November 2026, and some come from the free plan.

- PHP and MySQL only on the server. No Node.js server, SSH or cron, and don't depend on PHP email.
- File limits: 1 MB for each HTML, PHP or JS file, 10 KB for `.htaccess`, 10 MB for other files. Oversized files are deleted automatically even when the upload looks successful. There are also file-count and daily-hit limits.
- Free accounts have a mandatory browser check that blocks automated requests to the site (curl, bots, external API clients). Don't design anything that needs outside services to call the site, including post-deploy health checks. Same-origin requests from a real visitor's browser are the normal path; test them on the live host.
- Prefer plain PHP, HTML, CSS and JavaScript with few or no dependencies. If you use a build step, it runs locally or in GitHub Actions, and only its output is uploaded.
- Keep slide decks in Google Slides and embed them; don't host the files. A teacher should be able to paste **any** normal Slides link (edit, view, present, share or published). Extract what you need and show a preview. If students who aren't signed in can't open a deck, tell the teacher in plain Hebrew how to fix its sharing. Don't assume the server can detect this, and don't assume the school's Google account allows public sharing: have me test it in a private window.

## 4. Language and design

- **No English anywhere a student or teacher can see it:** menus, buttons, placeholders, validation messages, error pages, empty states, login, admin, confirmation dialogs, tab titles, dates and the teacher guide. Replace browser-default messages and file-picker labels that could appear in English. Set Google embeds to Hebrew where supported. Brand names such as Google and Gemini may stay as they are, or be written in Hebrew. Code, comments and the developer README may be in English.
- Full right-to-left layout (`lang="he" dir="rtl"`). Check mixed content such as units, formulas (V, A, W, H₂O) and numbers so it doesn't render reversed.
- **School logo:** use the official file I put at `assets/logo.png` (or SVG) in the header, home page, login screen and browser icon. If it's missing, ask me for it. Never redraw, recreate or AI-generate it. You may crop empty white margins and make resized copies. Base the color palette on the logo.
- The look should feel like a lively science hub for ages 12–15: clear, friendly, not childish. Mobile comes first, since many students will use phones; it must also work well on a classroom projector.
- Accessibility: keyboard navigation, visible focus, good contrast, text that can be enlarged, reduced-motion support and labeled controls.

## 5. Student side

- Home: logo, site name, clear entry by grade (ז, ח), then topic, plus recently added materials and search.
- Topic page: its slide decks, summaries and games or quizzes together. Hide empty sections.
- Games: carry over the alpha's points, ranks, avatar, practice by topic and "go back and review" recommendation, running on content stored in the database. Use one shared game engine for every topic, never a copy of the code per module. Keep the scouts theme for now, but keep its names and artwork in one place so it can be changed easily.
- Progress stays in the student's own browser. Don't collect names, emails or any other personal data from students, and don't add analytics or ad trackers. The site must still work if browser storage is unavailable.

## 6. Admin window (the most important part)

The test: **a teacher who has never seen it can add a slide deck from a phone in under one minute without instructions.**

- A clear "מה תרצו להוסיף?" start screen with large choices: מצגת, סיכום, שאלות לחידון, קישור או קובץ, נושא חדש.
- Short guided forms with as few required fields as possible. Remember the last grade and topic used.
- Preview exactly what students will see before publishing. Support drafts; hide and show; edit; duplicate; and reorder (with up and down buttons as well as drag).
- Add, rename and reorder grades and topics from the admin, with no code changes. New topics appear in navigation automatically.
- Deleting moves items to a recycle bin they can be restored from. Warn before overwriting if two teachers edit the same item, since everyone shares one login.
- Quiz editor for the question types the alpha uses (confirm which ones by inspecting it): add one question at a time, or import many at once. Include an optional explanation for each answer.
- One-click backup of all content, including uploaded files, and a safe restore with a preview. Keep backups out of public access.
- Allow only the upload types actually needed (images and PDF), within the hosting limits. Show Hebrew errors for files that are too big or the wrong type.

### Gemini-assisted import

Teachers will create content with Gemini by copy and paste. **Don't integrate any AI API and don't require API keys.**

1. In the quiz and summary screens, add a button, "העתקת הנחיה ל-Gemini". It copies a ready Hebrew prompt, filled in with the grade, topic, question count, question types and difficulty. It also leaves room for the teacher to paste or attach lesson material.
2. That prompt asks Gemini to reply in one strict, simple **plain-text format with Hebrew labels**, so teachers never see JSON or English field names. Document the format and show one example inside the prompt.
3. The teacher pastes the reply into "ייבוא חכם". The parser must tolerate normal chatbot habits: code fences, an opening or closing sentence, markdown bold, numbering, extra blank lines and different quote or dash characters.
4. Show every parsed item as an editable card. Mark problems next to the item in plain Hebrew, such as "בשאלה 3 לא סומנה תשובה נכונה", and offer a "copy correction request to Gemini" button. Never silently drop or guess content. Nothing is published without teacher approval, and the screen reminds teachers to check that the facts are correct.

Write parser tests using messy sample replies. Before handover, give me the copied prompt so I can try it in real Gemini, then fix whatever fails. I'll use this same import for my own quizzes.

## 7. Security

The repo is public and the users are children, so these are required.

- Never commit the teacher password or its hash, database or FTP credentials, secret keys, real config files, backups or uploads. Commit an example config only, and set up `.gitignore` before the first commit that could contain secrets. Don't ask me to paste secrets into the chat: tell me where to enter them myself.
- Store the password only with `password_hash()`. First-time setup must be protected so a visitor can't claim the admin, and must lock itself afterward. No default password.
- Rate-limit failed logins without locking all teachers out for long. Use secure session cookies, session expiry, logout, and HTTPS only (walk me through enabling SSL on the host).
- Check authentication and CSRF on the server for every admin action. Hiding a button isn't protection.
- Use prepared statements. Escape all output. Sanitize any rich text. Accept embeds only from an allowlist, and never let teachers paste raw HTML or scripts. Validate uploads on the server, rename them, and make sure nothing in the upload folder can execute.
- Changing the password requires the current one and ends other sessions. Give me, as owner, a documented way to reset it through the hosting panel.
- Turn off visible PHP errors in production. Drafts and deleted items must not be reachable by students.

## 8. Code and deployment

- Content lives in the database and uploads folder, never in Git. **A deploy must never overwrite or delete teacher content, uploads or the production config.** Version database schema changes and make them safe to run.
- Deploy from GitHub to InfinityFree with GitHub Actions over FTP or FTPS (check what the account supports and tell me if the connection isn't encrypted). Credentials go in GitHub Secrets, which I'll enter. The first deploy is triggered manually. Also document a manual upload fallback.
- Make it runnable locally with a few documented commands.
- Add automated tests for login and permissions, Slides link handling, the Gemini import parser, and backup and restore.
- Deliver: `README.md` (English, for me: setup, deploy, reset password, restore backup) and a short **Hebrew teacher guide inside the admin**, including how to use Gemini.

## 9. How to work

1. **You're starting in plan mode.** Stay read-only: don't create or edit files, install anything or change anything. Inspect the repo and the alpha, and check the hosting limits. If you can't access something in plan mode, say so and don't guess; put any step that needs changes, such as cloning the repo, into the plan.
   - Ask me the questions that affect the design **before** you present the plan (for example the plan type, PHP version, domain, missing logo or game source).
   - The plan should cover file structure, database tables, screens, the Gemini text format, security, deployment, the build stages with how you'll check each one, what you need from me, and anything you couldn't verify.
   - Make the plan stand on its own, so nothing important is lost if the context is cleared after approval. Its first step after approval is to save this whole brief as `docs/brief.md`, and to create a short `CLAUDE.md` that points to it and lists the non-negotiable rules (Hebrew only, no secrets in Git, never overwrite teacher content, ask before push or deploy).
   - Present the plan for my approval through plan mode. Approving it doesn't approve pushing or deploying.
2. After approval, build in stages, showing me a working result and committing after each one: (a) foundation, database and secure login; (b) admin plus student browsing with the four decks; (c) games, quiz editor and Gemini import; (d) backup, guide and polish; (e) deployment.
3. Ask before pushing to GitHub, deploying, or doing anything that can delete live data. When I need to do something in a dashboard, give me exact steps.
4. If a requirement can't be met on this hosting, tell me and offer options. Don't quietly weaken it.
5. This is the first real version after a very early alpha. Build what's described here well, and list extra ideas separately without building them.

## 10. Done means

Verify each of these and report what you actually tested, and what you couldn't.

- [ ] A phone-sized screen and a desktop both work in Hebrew right-to-left, and a pass through every screen and error state finds no English UI.
- [ ] The official logo appears in all the required places.
- [ ] All four decks open for a visitor who isn't signed in (or you've told me which sharing settings block them).
- [ ] A new deck and a new topic can be added from the admin on a phone, with no code changes.
- [ ] A messy Gemini-style reply imports correctly, and a broken one gives useful Hebrew errors.
- [ ] Admin actions fail without a valid login and CSRF token.
- [ ] No secrets are in the repo or its history.
- [ ] A redeploy keeps all content, and a backup restores correctly.
- [ ] The live site works on the real host. Remind me to also test it on the school's network and on a student's phone, in case filtering blocks it.

---

## Changes agreed during planning (2026-11-29)

| Brief said | Now |
|---|---|
| Shared game engine, points, ranks, avatar, practice by topic, review advice (§5) | **Dropped.** Games are complete HTML files; whatever scoring they have lives inside them. |
| Quiz editor, quiz tile "שאלות לחידון", quiz bulk import (§6) | **Dropped.** The tile becomes **"משחק"**. Quizzes live inside the HTML games. |
| Gemini import for quizzes and summaries | Import is for **summaries only**. The game screen gets its own "העתקת הנחיה ל-Gemini" button. |
| Sample quiz items deletable in one click | Becomes one clearly labelled sample game and sample summary, deletable in one click. |
| Uploads: images and PDF only | Also **HTML games**, by **file upload only** (no paste box). |
| Alpha game rebuilt in the new site | You supplied four finished games in `FinalGames/`; they are uploaded like any other game, not rebuilt. |

Where this section conflicts with the brief above, this section wins. See `docs/plan.md` for the approved design.
