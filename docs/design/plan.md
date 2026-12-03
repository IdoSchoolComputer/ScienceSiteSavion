# Design rework plan

Status: **the owner chose B2, "אלבום מדבקות" (sticker album), on 2026-12-03, and it is built** (see
`docs/status.md`, "Design rework"). The rest of this file is the record of how the choice was made.
Written 2026-12-02. Read with `docs/brief.md` §4 (language and design) and `docs/plan.md`.

![Today vs three directions](comparison.png)

The mockups are real pages (round 2, 2026-12-02): open `docs/design/mockups/a.html`, `b.html` or `c.html` from a
checkout. They use the official logo file and load each direction's fonts from Google Fonts for comparison (the site
itself will self-host the chosen font). `python3 docs/design/mockups/build.py` rebuilds them from one shared content
model, so the three differ only in design. Screens at 1280 and 390 px are in `docs/design/screens/`. The owner also has
a private showcase page with all screens at 2x, switchable by direction, page and device.

Round 2 changed, after the owner asked for better: real typefaces per direction, a science-specific signature element
in each, a "חדש באתר" card that previews real content (a drawn, labelled cell) instead of abstract circles, a richer
topic page (game preview with the cell drawing, a slide that looks like a slide, a term box in the summary), and fixes
found by checking every screen (label overlaps, a crowded slide on phones, grade ז stretched alone, one hover colour
below 4.5:1).

## 1. What is wrong today

Looked at the live-equivalent local site on a phone (390 px) and a desktop (1280 px):

| Problem | Where | Why it hurts |
|---|---|---|
| **Emoji as icons** (🔬 📑 🎮 📝 🔗) | topic tiles, section titles, admin | They look different on every phone and computer, and read as cheap and childish. Every topic tile has the same 🔬, so nothing tells topics apart. |
| **Muddy palette** | beige page (`#f6f5ec`), yellow-tinted cards, black pill buttons, thick yellow header line | Yellow and black are used everywhere at once, so nothing stands out; the overall feel is "warning sign" rather than "science". |
| **No hierarchy on the home page** | big logo on a white square inside a yellow gradient, then a stack of identical tiles | The hero spends most of a phone screen on the logo. Grades and topics are the same visual weight as everything else. |
| **Weak typography** | Rubik at one or two weights, small grey text | Headings barely differ from body text; grey secondary text is small. |
| **Monotonous lists** | "נוספו לאחרונה", topic page sections | Tall cards with little information, no type markers that can be scanned. |
| **Admin clutter** | rows of outlined black and red pills | Every action has equal weight; destructive and everyday actions look alike. |
| **Header on phones** | name and "כניסת מורים" wrap onto two lines, quick-links bar under it | Takes a lot of vertical space and looks unplanned. |

## 2. What the research says

Sources were read through search results; the sites themselves could not be opened from this container
(network policy), so each point below is attributed and should be treated as a summary, not a quotation.

**Teenagers (ages 13–17; our students are 12–15)**
- Teens dislike tiny text as much as adults, read impatiently and skim; content should come in short chunks with
  generous spacing. They do not want overly childish design, so heavy animation and loud colour schemes are to be
  used sparingly. ([NN/g, "Teenager's UX: Designing for Teens"](https://www.nngroup.com/articles/usability-of-websites-for-teenagers/);
  [NN/g report](https://www.nngroup.com/reports/teenagers-on-the-web/))
- School and government sites were among the worst for teen usability, mostly from dense content and poor
  navigation. (same NN/g sources)

**Children's design (BBC and GOV.UK)**
- BBC GEL's current guidance names seven pillars: positive feedback, be visual and reduce text, make the goal
  immediately clear, be heard, animation with personality, character-led experiences, forgiving design. It is written
  for ages 12 and under, so for us the useful parts are "visual, less text", "goal immediately clear" and "forgiving".
  ([BBC GEL, How to design for children](https://bbcstreaming.pages.dev/gel/features/how-to-design-for-children-2);
  [list summarised by a third party](https://rebekahleonard.notion.site/BBC-7-Design-Pillars-2dd7d588a537801a9c4ddc1e92119367))
- GOV.UK Design102: bright colour engages, but simpler designs work better, and too much playfulness can obscure
  the message. ([Design102](https://design102.blog.gov.uk/2022/11/04/learn-5-proven-tips-for-designing-for-children/))

**Education products we can learn from**
- Khan Academy rebuilt its colour system after finding several inaccessible colour systems and 100+ type styles;
  colours are split into core, learning and component roles. Lesson: few, named tokens.
  ([Khan Academy blog](https://blog.khanacademy.org/how-we-rebuilt-khan-academys-color-system-from-the-ground-up);
  [Wonder Blocks](https://www.github.com/Khan/wonder-blocks))
- Britannica School's redesign put content first, made navigation thumb-friendly on small screens and removed
  rotating carousels. ([Britannica](https://elearn.eb.com/britannica-school-new-ui-coming-soon/))
- Duolingo: a consistent, simple shape language with rounded geometry and exaggerated key details.
  ([Duolingo blog, shape language](https://blog.duolingo.com/shape-language-duolingos-art-style/))

**Accessibility (WCAG 2.2, level AA)**
- Text contrast at least 4.5:1, large text 3:1; UI components and focus or selected states 3:1.
  ([W3C, Contrast Minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html);
  [W3C, Non-text Contrast](https://www.w3.org/WAI/WCAG21/Understanding/non-text-contrast))
- Pointer targets at least 24×24 CSS px (AA); 44×44 is the better aim on phones.
  ([W3C, Target Size Minimum](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum))

**Hebrew and right-to-left**
- Set direction in HTML, use logical CSS properties (`margin-inline-start`, `text-align: start`), and isolate
  Latin runs. ([W3C Hebrew Layout Requirements](https://www.w3.org/TR/hebr-lreq/);
  [Mozilla RTL guidelines](https://firefox-source-docs.mozilla.org/code-quality/coding-style/rtl_guidelines.html))
- Hebrew tends to read smaller than Latin at the same size; about 16–17 px body with line height around 1.6–1.7 is
  a sensible start (community guidance, not a standard). Common screen fonts: Heebo, Assistant, Rubik, Noto Sans
  Hebrew. ([Hebrew RTL practices](https://skills.sh/skills-il/localization/hebrew-rtl-best-practices);
  [Awesome Hebrew Fonts](https://github.com/danielrosehill/Awesome-Hebrew-Fonts))

**What this means for us**
1. Clear first, playful second: one obvious path (grade, then topic), big readable type, short text.
2. Colour with a job: give each topic its own colour and icon so students can find it again; keep yellow for
   highlights and the current place, as in the logo.
3. Real icons, not emoji: one consistent line-icon style, drawn as inline SVG (no extra requests).
4. Accessible by construction: every colour pair checked, 44 px targets, visible focus, reduced motion.

## 3. Constraints that do not change

- Hebrew only, `dir="rtl"`; official logo file only (`assets/logo.webp`), never redrawn; palette based on the logo
  (yellow, black, white), with added colours allowed for topics.
- Phone first, but must read on a classroom projector (high contrast, large type, no thin grey text).
- One CSS and one JS file per page, self-hosted fonts, inline SVG icons: the free host allows 50,000 hits a day.
- Games keep their sandbox; the topic page only changes around the frame.
- The admin gets the same tokens and components, but stays calm and dense; the student side is where personality goes.

## 4. The options

All three use the same content and layout skeleton. Every text/background pair, including hover states and the
labels on the drawing, was checked against WCAG AA with a script: all pass, the lowest is 5.03:1. Screens:
`docs/design/screens/`.

### A. "מעבדה בהירה" (clear lab), recommended

![A home](screens/a-home-desktop.png)

- White cards on a cool light grey; ink text; yellow only as a marker (current menu item, a highlighted word,
  the current game module).
- **Signature:** each topic is a tile like an element in the periodic table: a number, a two-letter Hebrew symbol
  (תא, חמ, אח, גף, חז), its own colour and icon.
- Type: **Heebo** 800 for headings, 400 for text at 17 px; scale about 64 / 34 / 22 / 17 px on desktop.
- Topic page: a header card with the topic colour, a row of jump links (משחק · מצגות · סיכומים · קישורים וקבצים),
  then each section as a card. Search sits in the header on desktop and in the hero.
- **For:** calmest and most readable; closest to what research recommends for teens and to Khan Academy and
  Bitesize; ages well; easiest to keep consistent in the admin; best on a projector.
- **Against:** the least "fun" of the three; personality comes from topic colours and icons only.

### B. "מחברת מעבדה" (lab notebook)

![B home](screens/b-home-desktop.png)

- **Signature:** a lab notebook. Graph-paper background, a yellow header, thick black outlines with solid offset
  shadows, pastel cards, yellow index tabs on section titles, a strip of tape on the featured card, and short notes in
  handwriting.
- Type: **Secular One** for headings, **Assistant** for text, **Gveret Levin** (Hebrew handwriting) for notes only.
- **For:** most character; feels made for students rather than for a ministry; the yellow and black come straight
  from the logo.
- **Against:** busier: outlines and shadows everywhere compete with content; the tilt and grid can look
  gimmicky after a while and need care for reduced-motion and print; long Hebrew titles inside heavy boxes wrap
  less gracefully. Riskiest to keep tidy as teachers add content.

### C. "צבע נועז" (bold colour)

![C home](screens/c-home-desktop.png)

- **Signature:** poster-like full-width blocks: a yellow hero, then one strong colour per grade (teal for ז, indigo
  for ח) with a giant outlined grade letter behind yellow headings and white text.
- Type: **Fredoka** (rounded) for headings, **Rubik** for text.
- **For:** strongest first impression; grades are unmistakable; high contrast reads well from the back of a class.
- **Against:** a new grade needs a new strong colour (the admin must offer a choice); dark blocks make long
  reading pages heavy, so summary pages must switch to white.

### 4b. Round 3: three sharper takes on B (the owner's choice)

The owner picked B but found it "mid". What separates strong examples of this style (Gumroad's 2021 redesign,
Dodonut, Feastables) from weak ones, according to design write-ups: the raw look says something about the
content; hard, unblurred shadows mark only what can be pressed; hand-drawn touches are used sparingly (a few
headers or one button, not everything); body text stays clean and readable.
([Bejamas on neubrutalism](https://bejamas.com/blog/neubrutalism-web-design-trend);
[Gleam Studio, neo-brutalism verdict](https://www.gleamstudio.design/blog-post/neo-brutalism);
[ls.graphics, brutalism examples that work](https://www.ls.graphics/ideas/brutalism-on-the-web-examples-that-work);
[Smashing Magazine, hand-drawing style](https://www.smashingmagazine.com/2008/01/hand-drawing-style-in-modern-web-design/);
[daisyUI, scrapbook and sticker UI](https://trends.daisyui.com/trend/scrapbook-sticker-ui/);
[Gumroad, behind the design system](https://gumroad.com/blog/behind-gumroads-new-design-system))

Round 2's B broke those rules: every element had the same thick border and offset shadow, so nothing stood out;
the pastel cards looked like a template; the notebook idea showed only in the background grid and one note.

| | B1 · יומן מעבדה (recommended) | B2 · אלבום מדבקות | B3 · כרטיסיות ומרקר |
|---|---|---|---|
| Idea | A real lab journal: ruled paper, red double margin, spiral binding along the top; each topic is a numbered "ניסוי 01" entry | A student's sticker album: die-cut topic stickers, the newest game as a taped photo with a "חדש!" rubber stamp, titles on black label-maker tape | A tidy desk: a yellow ruler under the header, topics as ruled index cards with a red line and a punched hole, yellow marker on key words |
| Shadows | Hard 3–4 px, only on cards and buttons | Soft paper shadows | Almost none; cards feel physical |
| Handwriting | Small headers and margin notes in red and blue pen | One note and labels | One note |
| Readability | High | Medium (tilted stickers) | Highest |
| Risk | Ruled lines add a little noise on long reading pages (can be turned off there) | Can look young for 14–15; needs care to stay tidy | Least "wow" |

Fonts are the same for all three: Secular One (headings), Assistant (text), Gveret Levin (handwriting, sparingly).
All text pairs pass WCAG AA (lowest 5.14:1, red handwriting on paper). Screens: `docs/design/screens/b1-*`,
`b2-*`, `b3-*`; mockups `docs/design/mockups/b1.html` to `b3.html`.

![B1 home](screens/b1-home-desktop.png)

A sensible mix: B1 for the home and topic pages, with B3's calm index cards for long summary pages.

### Mixing

Parts combine well: A with B's yellow section labels for more character, or A for reading pages with C's colour
blocks on the home page only. Say which parts you like.

## 5. The design system to build (written for A; B and C change only tokens and a few components)

**Tokens** (CSS custom properties in `app.css`, replacing today's):

| Token | Value | Use |
|---|---|---|
| `--ink` | `#16181D` | text, primary buttons |
| `--muted` | `#565D6B` | secondary text (6.6:1 on white) |
| `--bg` / `--surface` | `#F6F7F9` / `#FFFFFF` | page / cards |
| `--line` | `#E3E6EB` | card borders (decorative) |
| `--field` | `#8A92A0` | input borders (3.1:1, meets 1.4.11) |
| `--yellow` / `--yellow-soft` | `#FFD21F` / `#FFF3BF` | logo yellow: markers, current item |
| `--link` | `#1F4FD1` | links, focus ring, main action |
| topic colours | teal `#0B6B62/#D9F2EF`, green `#2F6B1F/#E4F4D9`, violet `#5B3CC4/#ECE6FF`, coral `#B23A1E/#FFE6DE`, blue `#1F4FD1/#E3ECFF` | icon / tile pairs, all ≥ 5:1 |
| radius | 10 / 16 / 28 px | chips / cards / hero |
| spacing | 4-px steps: 4, 8, 12, 16, 24, 32, 48 | |

**Type:** Heebo for A (Hebrew and Latin, variable weights; OFL). Body 17 px / 1.65; headings 800. It replaces Rubik,
so the site still loads one family; the Hebrew and Latin subsets are self-hosted like Rubik today (about 30–40 KB
each, to be measured).

**Icons:** one set of inline SVG line icons (2 px stroke, rounded), drawn for this site, in a single PHP partial.
Each topic stores an icon and colour chosen by the teacher from a short list (needs a small migration:
`topics.icon`, `topics.color`, with defaults for existing topics). Emoji are removed everywhere.

**Components:** header (logo badge, name, grade menu, search, teacher link), hero with search, topic card, grade
section, recent list with type labels, topic header with jump links, section card, game frame with "התחלת המשחק"
(see below), deck card, summary card, resource row, buttons (primary, secondary, quiet, danger), chips, form fields,
notices, and the admin equivalents.

**Behaviour change proposed with the redesign:** load a game only when the student presses "התחלת המשחק"
(today every game on a topic page loads at once). This saves data on phones and requests against the daily limit,
and makes the topic page open faster. Approved by the owner on 2026-12-03 and built.

## 6. Build stages (after the owner chooses)

| Step | Work | Checked by |
|---|---|---|
| 1 | Tokens, type scale, icon partial; remove emoji | existing 198 tests; contrast script over every token pair (fails the build below 4.5:1 / 3:1) |
| 2 | Student pages: header, home, grade, topic, summary, search, error pages | screenshots at 390, 768, 1280 px and a 1920 px "projector" view, compared with the mockup; no horizontal scroll; English-word scan |
| 3 | Topic colour and icon in the admin (migration, picker, defaults) | tests for the new fields; visibility unchanged |
| 4 | Game frame "click to start" (if approved) | sandbox tests unchanged; browser check that progress still loads and saves |
| 5 | Admin restyle with the same components | every admin screen screenshotted on a phone; destructive actions visually distinct |
| 6 | Accessibility pass | keyboard-only walk-through, visible focus everywhere, 200% zoom, reduced motion, 44 px targets, screen-reader labels |
| 7 | Owner review on a real phone and the classroom projector, then deploy | owner |

Each step is a separate commit; the site keeps working after every step.

## 7. Decisions needed from the owner

1. Direction: A, B, C, or a mix (say which parts).
2. Topic colour and icon chosen by teachers in the admin, or fixed by the site? (Recommended: teachers choose from a short list.)
3. Load games on "התחלת המשחק" instead of immediately? **Decided: yes** (2026-12-03, built).
4. Hero wording: **decided: keep** "לומדים מדעים, בקצב שלכם" (2026-12-03).

## 8. Not verified

- Fonts were rendered from Google Fonts in Chromium; not checked on an iPhone or on Windows, where Hebrew
  rendering differs a little.
- The research pages could not be opened directly from this container; findings come from search summaries with
  links to the originals.
- No students have seen the mockups; a five-minute look by two or three students would be worth more than any
  guideline.
- Not tried on a real projector or on the school's computers.
