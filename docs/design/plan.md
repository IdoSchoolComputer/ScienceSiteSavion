# Design rework plan

Status: **proposal, waiting for the owner to choose a direction.** Nothing in the live site has changed yet.
Written 2026-12-02. Read with `docs/brief.md` §4 (language and design) and `docs/plan.md`.

![Today vs three directions](comparison.png)

The mockups are real pages: open `docs/design/mockups/a.html`, `b.html` or `c.html` from a checkout (they use the
official logo and the site's own Rubik font from the repo). `python3 docs/design/mockups/build.py` rebuilds them from
one shared content model, so the three differ only in design. Screens at 1280 and 390 px are in `docs/design/screens/`.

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

All three use the same content, layout skeleton and Rubik font, and every text/background pair was checked
against WCAG AA with a script (all pass; the lowest text pair is 5.1:1, white on a hovered card in C). Screens: `docs/design/screens/`.

### A. "מעבדה בהירה" (clear lab), recommended

![A home](screens/a-home-desktop.png)

- White cards on a cool light grey; ink text; yellow only as a marker (current menu item, a highlighted word,
  the current game module). Each topic gets a soft colour tile and its own icon (atom, cell, heart, bolt, book).
- Type: Rubik 800 for headings, 400 for text at 17 px; clear scale (about 58 / 26 / 22 / 17 px on desktop, scaling down on phones).
- Topic page: a header card with the topic colour, a row of jump links (משחק · מצגות · סיכומים · קישורים וקבצים),
  then each section as a card. Search sits in the header on desktop and in the hero.
- **For:** calmest and most readable; closest to what research recommends for teens and to Khan Academy and
  Bitesize; ages well; easiest to keep consistent in the admin; best on a projector.
- **Against:** the least "fun" of the three; personality comes from topic colours and icons only.

### B. "מחברת מעבדה" (lab notebook)

![B home](screens/b-home-desktop.png)

- Graph-paper background, a yellow header, thick black outlines with solid offset shadows, pastel "sticker" cards
  tilted by half a degree, black labels on section titles.
- **For:** most character; feels made for students rather than for a ministry; the yellow and black come straight
  from the logo.
- **Against:** busier: outlines and shadows everywhere compete with content; the tilt and grid can look
  gimmicky after a while and need care for reduced-motion and print; long Hebrew titles inside heavy boxes wrap
  less gracefully. Riskiest to keep tidy as teachers add content.

### C. "צבע נועז" (bold colour)

![C home](screens/c-home-desktop.png)

- Poster-like full-width blocks: a yellow hero, then one strong colour per grade (teal for ז, indigo for ח) with
  yellow headings and white text; very large type.
- **For:** strongest first impression; grades are unmistakable; high contrast reads well from the back of a class.
- **Against:** a new grade needs a new strong colour (the admin must offer a choice); dark blocks make long
  reading pages heavy, so summary pages must switch to white; card edges on the colour blocks are below 3:1
  (2.3 to 2.8:1), which is allowed for cards named by their text but should be strengthened if chosen.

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

**Type:** Rubik (already self-hosted, Hebrew + Latin, variable 300–900). Body 17 px / 1.65; headings 800.
Alternatives worth a side-by-side before building (not rendered here: the container could not download fonts):
Heebo (Hebrew extension of Roboto, very clean), Assistant (pairs with Source Sans), Varela Round (softer, rounder).
Changing font costs one more self-hosted file of about 30–40 KB; keep one family.

**Icons:** one set of inline SVG line icons (2 px stroke, rounded), drawn for this site, in a single PHP partial.
Each topic stores an icon and colour chosen by the teacher from a short list (needs a small migration:
`topics.icon`, `topics.color`, with defaults for existing topics). Emoji are removed everywhere.

**Components:** header (logo badge, name, grade menu, search, teacher link), hero with search, topic card, grade
section, recent list with type labels, topic header with jump links, section card, game frame with "התחלת המשחק"
(see below), deck card, summary card, resource row, buttons (primary, secondary, quiet, danger), chips, form fields,
notices, and the admin equivalents.

**Behaviour change proposed with the redesign:** load a game only when the student presses "התחלת המשחק"
(today every game on a topic page loads at once). This saves data on phones and requests against the daily limit,
and makes the topic page open faster. Needs the owner's OK.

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
3. Load games on "התחלת המשחק" instead of immediately? (Recommended: yes.)
4. Keep Rubik, or compare Heebo / Assistant / Varela Round on a real page first?
5. Hero wording ("לומדים מדעים, בקצב שלכם" is a placeholder).

## 8. Not verified

- Only Rubik was rendered; the other fonts are suggestions from the research, not tested on screen.
- The research pages could not be opened directly from this container; findings come from search summaries with
  links to the originals.
- No students have seen the mockups; a five-minute look by two or three students would be worth more than any
  guideline.
- Not tried on a real projector or on the school's computers.
