# Gemini formats

Teachers use Gemini by copy and paste only. The site calls no AI service. The prompts are built in
`public/app/Summaries/GeminiPrompts.php`; the reader is `public/app/Summaries/SummaryParser.php`. Keep the
three in step, and keep the example inside the prompt parseable (a test checks it).

## Summary format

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

| Label | Becomes | Rules |
|---|---|---|
| `כותרת:` | the summary's title | once; a second one is shown as unrecognized |
| `תקציר:` | the abstract under the title and on the topic page | once, optional |
| `חלק:` | a section heading | |
| `פסקה:` | a paragraph | |
| `נקודה:` | a bullet; consecutive bullets form one list | |
| `מושג:` | a term and its explanation, split on ` - ` (spaces around the dash) or `:` | a hyphen inside a word (`תת-אטומי`) does not split |

Image blocks (`type: image`, `file_id`, the description in `text`) exist only in the editor: the format has no
image label and Gemini is never asked for one. Their problems (no file, no description) are marked `local` and
are left out of the correction request.

### What the reader tolerates

- Text before `=== סיכום ===` or after `=== סוף ===`: kept aside and shown to the teacher as "outside the summary".
  Without the markers, every line is read.
- Code fences, `**bold**`, `__bold__`, `*label:*`, `#` headings, `>` quotes, bullets (`-`, `*`, `•`), numbering
  (`1.`, `2)`, `(3)`, `א.`), blank lines.
- Odd characters: full-width and Hebrew colons, curly and Hebrew quotes, en and em dashes, maqaf, non-breaking
  spaces, tabs, Windows line ends, invisible direction marks and the byte-order mark.
- Wrapped lines: a line without a label directly after an abstract, paragraph, bullet or a term's explanation is
  joined to it. A label left empty (`פסקה:`) takes the next line as its text. After a blank line, or after a
  heading or a term without explanation, a line without a label is **not** joined: it goes to "טקסט שלא זוהה".

### What the teacher sees

Every block becomes an editable card. Problems are written in Hebrew beside the card and listed at the top,
for example `בפסקה 3 אין טקסט.` or `במושג 2 חסר הסבר. כותבים: מושג - הסבר.`. A "לבקש מ-Gemini לתקן" box
holds a ready correction request. Saving is refused while there are problems or text in the "טקסט שלא זוהה" box,
and nothing is published without the teacher pressing "פרסום". The screen reminds teachers to check the facts.

Rendering: all text is escaped; runs of Latin letters, digits, units and formulas (`5 V`, `H₂O`, `P = V · I`)
are wrapped in `<bdi dir="ltr">` so they never come out reversed.

## Game prompt

Asks for one self-contained Hebrew HTML file: `<!doctype html>`, `<html lang="he" dir="rtl">`, phone first, no
external links, fonts, libraries or images, no `alert`/`confirm`/`prompt` or forms, no personal details,
`localStorage` allowed but optional, under 1 MB, returned as `game.html` (or one code block). The teacher uploads
the file under "משחק"; it runs only in the sandbox described in `docs/plan.md`.
