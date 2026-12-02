# Science hub for חט״ב סביון

Read `docs/brief.md` (the brief; its "Changes agreed during planning" section wins) and `docs/plan.md` (the approved design and build stages) before working.

## Non-negotiable rules

- Everything students and teachers see is in Hebrew, right-to-left.
- No secrets in Git or its history: no password or hash, database or FTP credentials, keys, real config, backups or uploads. The repo is public.
- A deploy or restore never silently overwrites teacher content, uploads or the production config.
- Ask before pushing, deploying, installing software, or anything that can delete live data.
- Never open, change, commit or deploy the `Precode {...}` folder, except to read a file the owner asks for by name or kind (so far: the logo).
- `FinalGames/` and `reference/` are never committed or deployed. Originals in `FinalGames/` are not modified.
- Teacher HTML games only ever run inside the sandbox described in `docs/plan.md`.
- No quiz engine, quiz editor, points, ranks or avatar: games are complete HTML files.
- Integrate no AI API and require no API keys. Teachers use Gemini by copy and paste only.
- Use only the official school logo from `assets/` (`logo.webp`). Never draw, recreate or generate one.
