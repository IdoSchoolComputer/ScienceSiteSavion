#!/usr/bin/env python3
"""Design-direction mockups, round 2: static HTML built from one shared content model.

Run:   python3 docs/design/mockups/build.py
Open:  docs/design/mockups/a.html, b.html, c.html (#home and #topic are two screens on one page)

Mockups only, not site code. They load their fonts from Google Fonts to compare typefaces; the real site will
self-host the chosen font. The school logo is the official file, linked unchanged. All drawings are simple SVG
made for these mockups (icons, a cell diagram), never the logo.
"""
from pathlib import Path
from html import escape

HERE = Path(__file__).resolve().parent
LOGO = '../../../assets/logo.webp'

ICONS = {
    'atom': '<circle cx="12" cy="12" r="1.6" fill="currentColor"/><ellipse cx="12" cy="12" rx="10" ry="4"/><ellipse cx="12" cy="12" rx="10" ry="4" transform="rotate(60 12 12)"/><ellipse cx="12" cy="12" rx="10" ry="4" transform="rotate(120 12 12)"/>',
    'cell': '<path d="M12 3c5 0 9 3.6 9 8.5S17.5 21 12 21 3 17 3 11.5 7 3 12 3z"/><circle cx="13" cy="10" r="3"/><circle cx="13" cy="10" r=".8" fill="currentColor"/><ellipse cx="7.5" cy="14.5" rx="2" ry="1.1" transform="rotate(-25 7.5 14.5)"/><circle cx="16.5" cy="16" r=".7" fill="currentColor"/>',
    'heart': '<path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z"/><path d="M7.5 12h2.5l1-2 2 4 1-2h2.5"/>',
    'bolt': '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
    'book': '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M19 19v2H6"/><path d="M8 7h7M8 10h5"/>',
    'slides': '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M12 16v4M8 20h8"/>',
    'game': '<rect x="2" y="7" width="20" height="11" rx="5.5"/><path d="M7 12.5h4M9 10.5v4"/><circle cx="16" cy="11.5" r=".9" fill="currentColor"/><circle cx="18" cy="13.5" r=".9" fill="currentColor"/>',
    'summary': '<path d="M6 3h9l4 4v14H6z"/><path d="M9 11h7M9 15h7M9 7h3"/>',
    'link': '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
    'file': '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/><path d="M9 13h6M9 17h4"/>',
    'search': '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'arrow': '<path d="M19 12H5M11 6l-6 6 6 6"/>',
    'play': '<path d="M8 5v14l11-7z" fill="currentColor" stroke="none"/>',
    'lock': '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    'expand': '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
    'spark': '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M18 6l-2.5 2.5M8.5 15.5 6 18"/>',
}


def icon(name, cls='ic'):
    return (f'<svg class="{cls}" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" '
            f'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{ICONS[name]}</svg>')


# A labelled drawing of a cell, for the game preview (drawn for the mockup; colours come from CSS variables).
CELL_ART = '''<svg class="cell-art" viewBox="0 0 400 260" role="img" aria-label="איור של תא">
  <path class="membrane" d="M200 18c104 0 178 46 178 112s-74 112-178 112S22 196 22 130 96 18 200 18z"/>
  <path class="cyto" d="M200 30c96 0 164 41 164 100s-68 100-164 100S36 189 36 130 104 30 200 30z"/>
  <circle class="nucleus" cx="226" cy="118" r="46"/><circle class="nucleolus" cx="238" cy="108" r="13"/>
  <g class="mito"><ellipse cx="108" cy="160" rx="36" ry="17" transform="rotate(-18 108 160)"/><path d="M80 166c8-14 14 8 22-6s14 8 22-6s12 6 16 0" transform="rotate(-18 108 160)"/></g>
  <g class="mito"><ellipse cx="300" cy="190" rx="28" ry="13" transform="rotate(14 300 190)"/><path d="M278 190c6-10 11 6 17-4s11 6 17-4" transform="rotate(14 300 190)"/></g>
  <path class="er" d="M150 82c18-10 30 6 46-4M146 100c20-10 30 8 48-2M150 118c14-8 24 4 36-2"/>
  <g class="ribo"><circle cx="160" cy="200" r="4"/><circle cx="178" cy="212" r="4"/><circle cx="300" cy="150" r="4"/><circle cx="316" cy="132" r="4"/><circle cx="96" cy="104" r="4"/></g>
  <path class="leader" d="M338 98 358 78"/>
  <g class="tags"><text x="226" y="186" text-anchor="middle">גרעין</text><text x="112" y="202" text-anchor="middle">מיטוכונדריה</text><text x="318" y="114" text-anchor="middle">קרום התא</text></g>
</svg>'''

# Topics with an element-style symbol and number (signature of direction A, used lightly by the others).
TOPICS = {
    'matter': ('המודל החלקיקי ותכונות החומר', 'חמ', 1, 'atom', 'teal', ['מצגת', 'משחק'], 'חלקיקים, מצבי צבירה ומעברים ביניהם'),
    'cell': ('התא', 'תא', 2, 'cell', 'green', ['מצגת', 'משחק', 'סיכום'], 'מבנה התא, האברונים וחלוקת התא'),
    'body': ('מערכות בגוף ומאזן מים', 'גף', 3, 'heart', 'coral', ['משחק'], 'מערכת הנשימה, ההובלה וההפרשה'),
    'energy': ('אנרגיה וחשמל', 'אח', 4, 'bolt', 'violet', ['מצגת', 'משחק', 'סיכום'], 'מתח, זרם, הספק ומעגלים חשמליים'),
    'review': ('חזרה וסיכום', 'חז', 5, 'book', 'blue', ['מצגת'], 'סיכום מלא ללמידה עצמית'),
}
GRADES = [('כיתה ז', 'ז', 'g7', ['matter']), ('כיתה ח', 'ח', 'g8', ['cell', 'energy', 'body', 'review'])]
RECENT = [
    ('summary', 'סיכום', 'חשמל בבית: מתח, זרם והספק', 'כיתה ח · אנרגיה וחשמל', 'לפני יומיים'),
    ('game', 'משחק', 'הרפתקת המדע: מודול התא', 'כיתה ח · התא', 'השבוע'),
    ('slides', 'מצגת', 'המודל החלקיקי ותכונות החומר - מדריך לחזרה', 'כיתה ז · המודל החלקיקי', 'השבוע'),
    ('file', 'קובץ', 'דף עבודה: אברוני התא', 'כיתה ח · התא', 'החודש'),
]


def count_text(n):
    return 'נושא אחד' if n == 1 else f'{n} נושאים'


def header(sid):
    nav = ''.join(f'<a href="#">{g[0]}</a>' for g in GRADES)
    return f'''
<header class="site">
  <div class="site-in">
    <a class="brand" href="#"><span class="badge"><img src="{LOGO}" alt="סמל חט״ב סביון" width="170" height="150"></span>
      <span class="brand-text"><strong>מדעים סביון</strong><small>חט״ב סביון גני יהודה</small></span></a>
    <nav class="main-nav" aria-label="ניווט ראשי"><a href="#" aria-current="page">בית</a>{nav}</nav>
    <form class="search mini" role="search"><label class="sr" for="q-{sid}">חיפוש באתר</label>{icon('search')}<input id="q-{sid}" type="search" placeholder="חיפוש באתר"></form>
    <a class="teacher" href="#">{icon('lock')}<span>כניסת מורים</span></a>
  </div>
  <div class="binding" aria-hidden="true"></div><div class="ruler" aria-hidden="true"></div>
</header>'''


def element(key, big=False):
    name, sym, num, ic, color, kinds, desc = TOPICS[key]
    return f'<span class="el c-{color}{" big" if big else ""}" aria-hidden="true"><span class="el-num">{num}</span><span class="el-sym">{sym}</span>{icon(ic, "ic el-ic")}</span>'


def topic_card(key):
    name, sym, num, ic, color, kinds, desc = TOPICS[key]
    chips = ''.join(f'<span class="chip">{k}</span>' for k in kinds)
    grade = 'כיתה ז' if key == 'matter' else 'כיתה ח'
    return f'''
        <li><a class="topic c-{color}" href="#"><span class="hole" aria-hidden="true"></span>{element(key)}
          <span class="topic-body"><span class="entry">ניסוי {num:02d} · {grade}</span><strong>{escape(name)}</strong><span class="desc">{escape(desc)}</span><span class="chips">{chips}</span></span>
          {icon('arrow', 'ic go')}</a></li>'''


def home():
    grades = ''
    for name, letter, gid, keys in GRADES:
        cards = ''.join(topic_card(k) for k in keys)
        grades += f'''
    <section class="grade {gid}" aria-labelledby="h-{gid}">
      <span class="grade-letter" aria-hidden="true">{letter}</span>
      <div class="grade-head"><h2 id="h-{gid}">{name}</h2><span class="count">{count_text(len(keys))}</span>{'<span class="margin-note" aria-hidden="true">מתחילים כאן ↓</span>' if gid == 'g7' else ''}</div>
      <ul class="topics">{cards}
      </ul>
    </section>'''
    recent = ''.join(f'''
        <li><a href="#" class="recent-item"><span class="type t-{k}">{icon(k)}<span>{label}</span></span>
          <span class="recent-body"><strong>{escape(t)}</strong><small>{escape(where)}</small></span><span class="when">{when}</span></a></li>''' for k, label, t, where, when in RECENT)
    return f'''
<main class="page home">
  <section class="hero">
    <div class="hero-in">
      <div class="hero-text">
        <p class="eyebrow">אתר המדעים של חט״ב סביון</p>
        <h1>לומדים מדעים, <span class="mark">בקצב שלכם<svg class="scribble" viewBox="0 0 300 20" preserveAspectRatio="none" aria-hidden="true"><path d="M4 14c40-8 90-10 140-7s100 6 152-4"/><path d="M20 18c50-6 120-7 190-4"/></svg></span></h1>
        <p class="lead">מצגות, משחקים וסיכומים לחזרה ולמידה. בוחרים כיתה ונושא, ומתחילים.</p>
        <form class="search big" role="search"><label class="sr" for="hq">חיפוש באתר</label>{icon('search')}<input id="hq" type="search" placeholder="מה תרצו ללמוד?"><button type="button">חיפוש</button></form>
        <p class="note-hand" aria-hidden="true">אפשר לחפש גם "תא" או "חשמל" ←</p>
      </div>
      <a class="featured" href="#">
        <span class="tape tape-1" aria-hidden="true"></span><span class="tape tape-2" aria-hidden="true"></span><span class="stamp" aria-hidden="true">חדש!</span>
        <span class="featured-label">{icon('spark')} חדש באתר</span>
        <span class="featured-art">{CELL_ART}</span>
        <span class="featured-body"><strong>הרפתקת המדע: מודול התא</strong><small>משחק · כיתה ח · התא</small></span>
        <span class="featured-play">{icon('play')} לשחק</span>
      </a>
    </div>
  </section>
  <div class="grades">{grades}
  </div>
  <section class="recent" aria-labelledby="h-recent">
    <div class="recent-in">
      <h2 id="h-recent">נוספו לאחרונה</h2>
      <ul class="recent-list">{recent}
      </ul>
    </div>
  </section>
</main>'''


def topic():
    return f'''
<main class="page topic-page">
  <section class="topic-hero c-green">
    <div class="topic-hero-in">
      <nav class="crumbs" aria-label="מיקום באתר"><a href="#">בית</a><span aria-hidden="true">‹</span><a href="#">כיתה ח</a></nav>
      <span class="tape tape-1" aria-hidden="true"></span><span class="margin-note" aria-hidden="true">מומלץ להתחיל מהמשחק ↓</span>
      <div class="topic-title">{element('cell', True)}<div><h1>התא</h1><p>מבנה התא, האברונים ותפקידיהם, וחלוקת התא.</p></div></div>
      <nav class="jump" aria-label="בדף הזה"><a href="#" aria-current="true">{icon('game')}משחק</a><a href="#">{icon('slides')}מצגות <b>1</b></a><a href="#">{icon('summary')}סיכומים <b>1</b></a><a href="#">{icon('link')}קישורים וקבצים <b>2</b></a></nav>
    </div>
  </section>
  <div class="topic-body-in">
  <section class="block game-block" aria-labelledby="h-game">
    <div class="block-head"><h2 id="h-game"><span class="tab">{icon('game')} משחק</span> הרפתקת המדע: מודול התא</h2>
      <a class="btn ghost" href="#">{icon('expand')} מסך מלא</a></div>
    <nav class="modules" aria-label="מודולים בסדרה"><span class="modules-label">בסדרה:</span><a href="#"><b>1</b> החומר</a><a href="#" aria-current="page"><b>2</b> התא</a><a href="#"><b>3</b> הגוף</a><a href="#"><b>4</b> חשמל</a></nav>
    <div class="game-frame"><span class="tape tape-1" aria-hidden="true"></span><span class="tape tape-2" aria-hidden="true"></span>{CELL_ART}<div class="game-cta"><p>מגלים את חלקי התא, עונים על שאלות וצוברים נקודות. ההתקדמות נשמרת במכשיר שלכם.</p><button type="button" class="btn primary">{icon('play')} התחלת המשחק</button></div></div>
  </section>
  <section class="block" aria-labelledby="h-decks">
    <div class="block-head"><h2 id="h-decks"><span class="tab">{icon('slides')} מצגות</span></h2></div>
    <article class="deck"><div class="slide" aria-hidden="true"><span class="slide-kicker">מדריך חזרה · כיתה ח</span><span class="slide-title">התא: מבנה, תפקוד וחלוקה</span>
        <span class="slide-list"><i>גרעין: מרכז הבקרה של התא</i><i>מיטוכונדריה: הפקת אנרגיה</i><i>קרום התא: שולט במה שנכנס ויוצא</i></span><span class="slide-page">1 / 24</span></div>
      <div class="deck-body"><h3>התא - מבנה, תפקוד וחלוקת התא - מדריך חזרה</h3><p class="meta">24 שקפים · Google Slides</p><a class="btn ghost" href="#">{icon('expand')} פתיחה במסך מלא</a></div></article>
  </section>
  <div class="two">
    <section class="block" aria-labelledby="h-sum">
      <div class="block-head"><h2 id="h-sum"><span class="tab">{icon('summary')} סיכומים</span></h2></div>
      <a class="summary-card" href="#"><strong>מבנה התא ואברוניו</strong><span>הגרעין, הקרום, הציטופלזמה והמיטוכונדריה: מה כל אחד עושה, ואיך הם עובדים יחד.</span>
        <span class="term"><b>מושג:</b> ממברנה - הקרום שעוטף את התא ושולט במה שנכנס ויוצא ממנו</span><em>קריאה של 4 דקות</em></a>
    </section>
    <section class="block" aria-labelledby="h-res">
      <div class="block-head"><h2 id="h-res"><span class="tab">{icon('link')} קישורים וקבצים</span></h2></div>
      <ul class="resources"><li><a href="#"><span class="res-ic">{icon('file')}</span><span><strong>דף עבודה: אברוני התא</strong><small>PDF · 240KB</small></span></a></li>
        <li><a href="#"><span class="res-ic">{icon('link')}</span><span><strong>סימולציה: חלוקת תא</strong><small>אתר חיצוני · נפתח בחלון חדש</small></span></a></li></ul>
    </section>
  </div>
  </div>
</main>'''


BASE = '''
* { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; }
body { margin: 0; font-size: 1.0625rem; line-height: 1.65; }
a { color: inherit; }
img { max-width: 100%; }
h1, h2, h3, p { margin: 0; } h1, h2, h3 { line-height: 1.15; text-wrap: balance; }
ul { list-style: none; margin: 0; padding: 0; }
input, button { font: inherit; color: inherit; }
.binding, .ruler, .tape, .stamp, .entry, .hole, .margin-note, .scribble { display: none; }
.sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
.ic { width: 1.25em; height: 1.25em; flex: none; vertical-align: -.25em; }
:focus-visible { outline: 3px solid var(--focus); outline-offset: 2px; }
.screen { overflow: hidden; }
.screen + .screen { border-top: 8px solid #999; }

.site-in, .hero-in, .recent-in, .topic-hero-in, .topic-body-in, .grade { max-width: 74rem; margin-inline: auto; padding-inline: max(1rem, 2vw); }
.site-in { display: flex; align-items: center; gap: .75rem 1.25rem; flex-wrap: wrap; padding-block: .7rem; }
.brand { display: flex; align-items: center; gap: .7rem; text-decoration: none; }
.badge { display: grid; place-items: center; width: 3.4rem; height: 3.4rem; border-radius: 1rem; background: #fff; overflow: hidden; flex: none; }
.badge img { width: 92%; height: auto; }
.brand-text { display: grid; line-height: 1.15; } .brand-text strong { font-size: 1.2rem; } .brand-text small { font-size: .82rem; }
.main-nav { display: flex; gap: .25rem; }
.main-nav a { padding: .55rem .95rem; border-radius: 999px; text-decoration: none; font-weight: 600; min-height: 2.75rem; display: inline-flex; align-items: center; }
.search { display: flex; align-items: center; gap: .55rem; }
.search input { border: 0; background: transparent; outline: 0; min-width: 0; width: 100%; flex: 1; }
.search.mini { margin-inline-start: auto; padding: .5rem 1rem; border-radius: 999px; width: 16rem; }
.teacher { display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; font-size: .92rem; font-weight: 600; padding: .5rem .9rem; border-radius: 999px; min-height: 2.75rem; }

.hero-in { display: grid; grid-template-columns: 1.25fr 1fr; gap: 2.5rem; align-items: center; padding-block: 2.5rem; }
.hero-in > *, .two > *, .deck > *, .grades > * { min-width: 0; }
.eyebrow { font-weight: 700; font-size: .92rem; margin-bottom: .6rem; }
.hero h1 { font-size: clamp(2.3rem, 5.6vw, 4rem); letter-spacing: -.01em; }
.lead { font-size: 1.2rem; max-width: 32rem; margin-top: .9rem; }
.search.big { margin-top: 1.5rem; padding: .35rem; padding-inline-start: 1.1rem; border-radius: 999px; max-width: 32rem; }
.search.big button { border: 0; border-radius: 999px; padding: .75rem 1.5rem; font-weight: 700; cursor: pointer; }
.note-hand { margin-top: .6rem; font-size: 1.05rem; }
.featured { display: grid; gap: .75rem; padding: 1rem; text-decoration: none; position: relative; }
.featured-label { display: inline-flex; align-items: center; gap: .35rem; font-weight: 700; font-size: .85rem; justify-self: start; padding: .2rem .7rem; border-radius: 999px; }
.featured-art { display: block; border-radius: 1rem; overflow: hidden; }
.featured-body { display: grid; } .featured-body strong { font-size: 1.2rem; } .featured-body small { font-size: .9rem; }
.featured-play { position: absolute; inset-inline-end: 1.5rem; bottom: 1.4rem; display: inline-flex; align-items: center; gap: .35rem; padding: .55rem 1.1rem; border-radius: 999px; font-weight: 700; }
.cell-art { display: block; width: 100%; height: auto; }
.cell-art .membrane { fill: var(--cell-bg); stroke: var(--cell-line); stroke-width: 4; }
.cell-art .cyto { fill: var(--cell-cyto); }
.cell-art .nucleus { fill: var(--cell-nuc); stroke: var(--cell-line); stroke-width: 3; } .cell-art .nucleolus { fill: var(--cell-line); }
.cell-art .mito ellipse { fill: var(--cell-mito); stroke: var(--cell-line); stroke-width: 3; } .cell-art .mito path { fill: none; stroke: var(--cell-line); stroke-width: 2.5; }
.cell-art .leader { stroke: var(--cell-text); stroke-width: 2; }
.cell-art .er { fill: none; stroke: var(--cell-line); stroke-width: 3; stroke-linecap: round; opacity: .6; } .cell-art .ribo { fill: var(--cell-line); }
.cell-art .tags text { font-size: 15px; font-weight: 700; fill: var(--cell-text); paint-order: stroke; stroke: var(--cell-cyto); stroke-width: 5px; }

.grades { display: grid; gap: 2rem; padding-block: 2rem; max-width: 74rem; margin-inline: auto; padding-inline: max(1rem, 2vw); }
@media (min-width: 54.01rem) { .grades { grid-template-columns: 1fr 2fr; align-items: start; } .g7 .topics { grid-template-columns: 1fr; } .g8 .topics { grid-template-columns: 1fr 1fr; } }
.grades .grade { padding-inline: 0; }
.grade { position: relative; width: 100%; }
.grade-letter { display: none; }
.grade-head { display: flex; align-items: baseline; gap: 1rem; margin-bottom: 1rem; }
.grade-head h2 { font-size: clamp(1.6rem, 3.5vw, 2.1rem); } .count { font-size: .95rem; }
.topics { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 21rem), 1fr)); gap: 1rem; }
.topic { display: flex; align-items: center; gap: 1rem; padding: 1rem; text-decoration: none; height: 100%; }
.topic-body { display: grid; gap: .3rem; flex: 1; min-width: 0; }
.topic-body strong { font-size: 1.15rem; line-height: 1.3; } .desc { font-size: .92rem; line-height: 1.45; }
.chips { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .15rem; }
.chip { font-size: .78rem; font-weight: 700; padding: .05rem .6rem; border-radius: 999px; }
.go { margin-inline-start: auto; }
.el { position: relative; display: grid; place-items: center; width: 4.2rem; height: 4.6rem; flex: none; border-radius: .8rem; }
.el-num { position: absolute; top: .3rem; inset-inline-start: .45rem; font-size: .72rem; font-weight: 800; font-variant-numeric: tabular-nums; }
.el-sym { font-size: 1.6rem; font-weight: 800; line-height: 1; margin-top: .55rem; }
.el-ic { position: absolute; bottom: .3rem; inset-inline-end: .35rem; width: .95rem; height: .95rem; }
.el.big { width: 6rem; height: 6.6rem; border-radius: 1.1rem; } .el.big .el-sym { font-size: 2.4rem; } .el.big .el-num { font-size: .9rem; } .el.big .el-ic { width: 1.3rem; height: 1.3rem; }

.recent-in { padding-block: 1rem 3.5rem; }
.recent h2 { font-size: 1.6rem; margin-bottom: 1rem; }
.recent-list { display: grid; grid-template-columns: repeat(2, 1fr); gap: .7rem; }
.recent-item { display: flex; align-items: center; gap: .9rem; padding: .85rem 1rem; text-decoration: none; }
.type { display: inline-flex; align-items: center; gap: .35rem; font-size: .82rem; font-weight: 700; padding: .3rem .6rem; border-radius: .6rem; flex: none; min-width: 5.8rem; }
.recent-body { display: grid; min-width: 0; flex: 1; }
.recent-body strong { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; } .recent-body small { font-size: .86rem; }
.when { font-size: .8rem; flex: none; }

.topic-hero-in { padding-block: 1.75rem; }
.crumbs { display: flex; gap: .5rem; font-size: .92rem; }
.topic-title { display: flex; align-items: center; gap: 1.25rem; margin-top: 1rem; }
.topic-title h1 { font-size: clamp(2.4rem, 6vw, 3.6rem); } .topic-title p { margin-top: .35rem; font-size: 1.1rem; }
.jump { display: flex; flex-wrap: wrap; gap: .45rem; margin-top: 1.4rem; }
.jump a { display: inline-flex; align-items: center; gap: .45rem; padding: .55rem 1rem; border-radius: 999px; text-decoration: none; font-weight: 600; min-height: 2.75rem; }
.jump b { font-size: .78rem; padding: 0 .45rem; border-radius: 999px; }
.topic-body-in { padding-block: .5rem 4rem; }
.block { margin-top: 2rem; }
.block-head { display: flex; align-items: center; justify-content: space-between; gap: .75rem 1rem; margin-bottom: .9rem; flex-wrap: wrap; }
.block-head h2 { font-size: 1.4rem; display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }
.tab { display: inline-flex; align-items: center; gap: .4rem; }
.btn { display: inline-flex; align-items: center; gap: .45rem; padding: .65rem 1.2rem; border-radius: 999px; font-weight: 700; text-decoration: none; border: 2px solid transparent; cursor: pointer; min-height: 2.75rem; }
.modules { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; margin-bottom: .9rem; }
.modules-label { font-size: .9rem; font-weight: 600; margin-inline-end: .25rem; }
.modules a { display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .9rem .35rem .5rem; border-radius: 999px; text-decoration: none; font-weight: 600; font-size: .92rem; }
.modules a b { display: grid; place-items: center; width: 1.5rem; height: 1.5rem; border-radius: 50%; font-size: .8rem; }
.game-frame { display: grid; grid-template-columns: 1.2fr 1fr; align-items: center; gap: 1.5rem; padding: 1.5rem; overflow: hidden; }
.game-cta { display: grid; gap: 1rem; justify-items: start; } .game-cta p { font-size: 1.08rem; max-width: 26rem; }
.deck { display: grid; grid-template-columns: 1.35fr 1fr; gap: 1.5rem; align-items: center; padding: 1.1rem; }
.slide { position: relative; aspect-ratio: 16 / 9; display: grid; align-content: center; gap: .5rem; padding: 1.5rem 2rem; overflow: hidden; }
.slide-kicker { font-size: .8rem; font-weight: 700; } .slide-title { font-size: clamp(1.2rem, 2.4vw, 1.8rem); font-weight: 800; line-height: 1.15; }
.slide-list { display: grid; gap: .25rem; font-size: .9rem; } .slide-list i { font-style: normal; } .slide-list i::before { content: "•"; margin-inline-end: .4rem; }
.slide-page { position: absolute; bottom: .6rem; inset-inline-start: 1rem; font-size: .75rem; font-weight: 700; }
.deck-body { display: grid; gap: .5rem; justify-items: start; } .deck-body h3 { font-size: 1.25rem; } .meta { font-size: .92rem; }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
.summary-card { display: grid; gap: .55rem; padding: 1.2rem; text-decoration: none; }
.summary-card strong { font-size: 1.2rem; } .summary-card em { font-style: normal; font-size: .88rem; font-weight: 700; }
.term { padding: .6rem .8rem; border-radius: .7rem; font-size: .95rem; }
.resources { display: grid; gap: .7rem; }
.resources a { display: flex; align-items: center; gap: .9rem; padding: .9rem 1rem; text-decoration: none; }
.resources a > span:last-child { display: grid; } .resources small { font-size: .86rem; }
.res-ic { display: grid; place-items: center; width: 2.6rem; height: 2.6rem; border-radius: .7rem; flex: none; }

@media (max-width: 54rem) {
  .hero-in, .game-frame, .deck, .two, .recent-list { grid-template-columns: 1fr; }
  .hero-in { padding-block: 1.5rem; gap: 1.5rem; }
  .main-nav { order: 3; width: 100%; } .main-nav a { flex: 1; justify-content: center; }
  .search.mini { display: none; } .teacher span { display: none; } .teacher { margin-inline-start: auto; }
  .badge { width: 3rem; height: 3rem; }
  .when { display: none; }
  .featured-play { bottom: 1.1rem; inset-inline-end: 1.1rem; }
  .el.big { width: 4.8rem; height: 5.2rem; } .el.big .el-sym { font-size: 1.9rem; }
  .slide { padding: 1rem 1.25rem 1.6rem; gap: .3rem; } .slide-list { font-size: .82rem; gap: .1rem; } .slide-list i:nth-child(3) { display: none; }
}
@media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
'''

# A: clean lab. Heebo. White surfaces, element-tile topics, yellow only as a marker.
CSS_A = '''
:root { --ink: #16181D; --muted: #565D6B; --bg: #F4F6F8; --surface: #FFFFFF; --line: #E2E6EC; --field: #8A92A0; --yellow: #FFD21F; --yellow-soft: #FFF4C2; --link: #1F4FD1; --focus: #1F4FD1;
  --cell-bg: #CFEBC2; --cell-cyto: #E7F6DF; --cell-nuc: #B7DDA4; --cell-mito: #FFE2D6; --cell-line: #2F6B1F; --cell-text: #1F4A14; }
body { font-family: Heebo, system-ui, sans-serif; background: var(--bg); color: var(--ink); }
h1, h2, h3, .brand-text strong, .el-sym, .slide-title { font-weight: 800; }
.site { background: var(--surface); border-bottom: 1px solid var(--line); }
.badge { border: 1px solid var(--line); }
.brand-text small, .count, .desc, .recent-body small, .when, .meta, .lead, .crumbs, .resources small, .topic-title p, .featured-body small, .modules-label { color: var(--muted); }
.main-nav a[aria-current] { background: var(--yellow-soft); box-shadow: inset 0 -3px 0 var(--yellow); }
.search.mini { background: var(--bg); border: 1px solid var(--field); } .teacher { color: var(--muted); }
.eyebrow { color: var(--muted); }
.mark { background: linear-gradient(transparent 60%, var(--yellow) 60%, var(--yellow) 90%, transparent 90%); }
.search.big { background: var(--surface); border: 2px solid var(--field); box-shadow: 0 6px 20px rgb(16 24 40 / .06); }
.search.big button { background: var(--ink); color: #fff; }
.note-hand { color: var(--muted); font-size: .95rem; }
.featured { background: var(--surface); border: 1px solid var(--line); border-radius: 1.5rem; box-shadow: 0 10px 30px rgb(16 24 40 / .08); }
.featured-label { background: var(--yellow); }
.featured-art { background: var(--cell-cyto); }
.featured-play { background: var(--link); color: #fff; }
.topic { background: var(--surface); border: 1px solid var(--line); border-radius: 1.1rem; transition: border-color .15s, box-shadow .15s, transform .15s; }
.topic:hover { border-color: var(--ink); box-shadow: 0 8px 22px rgb(16 24 40 / .08); transform: translateY(-2px); }
.go { color: var(--muted); }
.chip { background: var(--bg); color: #3E4450; }
.el { border: 1.5px solid currentColor; }
.el.c-teal { background: #D9F2EF; color: #0B6B62; } .el.c-green { background: #E4F4D9; color: #2F6B1F; } .el.c-violet { background: #ECE6FF; color: #5B3CC4; } .el.c-coral { background: #FFE6DE; color: #B23A1E; } .el.c-blue { background: #E3ECFF; color: #1F4FD1; }
.recent { background: var(--surface); border-top: 1px solid var(--line); }
.recent-item { border: 1px solid var(--line); border-radius: 1rem; background: var(--surface); }
.recent-item:hover { border-color: var(--ink); }
.type { background: var(--bg); }
.t-summary { background: #ECE6FF; color: #3F2A8A; } .t-game { background: #E4F4D9; color: #23511A; } .t-slides { background: var(--yellow-soft); } .t-file { background: #E3ECFF; color: #173B9E; }
.topic-hero { background: var(--surface); border-bottom: 1px solid var(--line); background-image: linear-gradient(270deg, #E4F4D9, transparent 65%); }
.crumbs a { color: var(--link); }
.jump a { background: var(--bg); border: 1px solid var(--line); } .jump a[aria-current] { background: var(--ink); color: #fff; border-color: var(--ink); }
.jump b { background: var(--surface); color: var(--ink); }
.block-head h2 .tab { color: var(--muted); font-size: .95rem; font-weight: 700; background: var(--surface); border: 1px solid var(--line); padding: .2rem .7rem; border-radius: 999px; }
.game-block { background: var(--surface); border: 1px solid var(--line); border-radius: 1.5rem; padding: 1.25rem; }
.modules a { background: var(--bg); } .modules a b { background: var(--surface); border: 1px solid var(--line); }
.modules a[aria-current] { background: var(--yellow); } .modules a[aria-current] b { background: var(--ink); color: #fff; border-color: var(--ink); }
.game-frame { background: var(--cell-cyto); border-radius: 1.1rem; }
.btn.primary { background: var(--link); color: #fff; } .btn.ghost { border-color: var(--ink); background: var(--surface); }
.deck, .summary-card, .resources a { background: var(--surface); border: 1px solid var(--line); border-radius: 1.1rem; }
.slide { background: #fff; border: 1px solid var(--line); border-radius: .8rem; border-inline-start: 10px solid #6DBA4F; box-shadow: 0 6px 18px rgb(16 24 40 / .07); }
.slide-kicker { color: #2F6B1F; } .slide-page { color: var(--muted); }
.term { background: var(--yellow-soft); } .summary-card em { color: #3F2A8A; }
.res-ic { background: #E3ECFF; color: var(--link); }
'''

# B: lab notebook. Secular One + Assistant, handwritten notes in Gveret Levin. Graph paper, margin line, index tabs.
CSS_B = '''
:root { --ink: #1A1A1A; --muted: #4F4B42; --paper: #FFFDF6; --grid: #E9E3CC; --margin: #C8372D; --yellow: #FFD60A; --sky: #CFE8FF; --mint: #D4F3CF; --pink: #FFD7E6; --lilac: #E6DCFF; --pen: #1C46C4; --focus: #1C46C4;
  --cell-bg: #D4F3CF; --cell-cyto: #F0FBEC; --cell-nuc: #BFE6B5; --cell-mito: #FFD7E6; --cell-line: #1A1A1A; --cell-text: #1A1A1A; }
body { font-family: Assistant, system-ui, sans-serif; font-size: 1.125rem; color: var(--ink); background-color: var(--paper);
  background-image: linear-gradient(var(--grid) 1px, transparent 1px), linear-gradient(90deg, var(--grid) 1px, transparent 1px); background-size: 26px 26px; }
h1, h2, h3, .brand-text strong, .el-sym, .slide-title, .featured-body strong, .topic-body strong { font-family: "Secular One", Assistant, sans-serif; font-weight: 400; }
.note-hand, .featured-label, .modules-label { font-family: "Gveret Levin", Assistant, cursive; }
.site { background: var(--yellow); border-bottom: 3px solid var(--ink); }
.badge { border: 2.5px solid var(--ink); border-radius: 50%; }
.main-nav a[aria-current] { background: var(--ink); color: var(--yellow); }
.search.mini, .teacher { background: #fff; border: 2px solid var(--ink); }
.eyebrow { display: inline-block; background: var(--ink); color: var(--yellow); padding: .1rem .7rem; border-radius: .35rem; }
.hero h1 { font-size: clamp(2.4rem, 6vw, 4.2rem); }
.mark { background: var(--yellow); padding: 0 .35rem; border: 2.5px solid var(--ink); box-shadow: 4px 4px 0 var(--ink); border-radius: .3rem; display: inline-block; margin-top: .35rem; }
.lead, .count, .desc, .recent-body small, .when, .meta, .crumbs, .resources small, .topic-title p, .featured-body small { color: var(--muted); }
.search.big { background: #fff; border: 2.5px solid var(--ink); box-shadow: 5px 5px 0 var(--ink); }
.search.big button { background: var(--ink); color: var(--yellow); }
.note-hand { font-size: 1.5rem; color: var(--pen); transform: rotate(-2deg); transform-origin: right; }
.featured { background: #fff; border: 2.5px solid var(--ink); border-radius: 1.1rem; box-shadow: 7px 7px 0 var(--ink); }
.featured::before { content: ""; position: absolute; top: -14px; inset-inline-end: 38%; width: 92px; height: 26px; background: rgb(255 214 10 / .75); border: 1px solid rgb(0 0 0 / .1); transform: rotate(-4deg); }
.featured-label { font-size: 1.4rem; color: var(--margin); padding: 0; }
.featured-art { border: 2px solid var(--ink); background: var(--cell-cyto); }
.featured-play { background: var(--yellow); border: 2.5px solid var(--ink); box-shadow: 3px 3px 0 var(--ink); }
.grade-head h2 { background: #fff; border: 2.5px solid var(--ink); padding: .05rem .9rem; border-radius: .5rem; box-shadow: 3px 3px 0 var(--ink); }
.topic { border: 2.5px solid var(--ink); border-radius: 1rem; box-shadow: 5px 5px 0 var(--ink); transition: transform .12s, box-shadow .12s; }
.topic:hover { transform: translate(-2px, -2px); box-shadow: 7px 7px 0 var(--ink); }
.c-teal.topic { background: var(--sky); } .c-green.topic { background: var(--mint); } .c-violet.topic { background: var(--lilac); } .c-coral.topic { background: var(--pink); } .c-blue.topic { background: #FFF1A8; }
.el { background: #fff; border: 2.5px solid var(--ink); border-radius: .6rem; }
.chip { background: #fff; border: 1.5px solid var(--ink); }
.recent-item, .deck, .summary-card, .resources a { background: #fff; border: 2.5px solid var(--ink); border-radius: .9rem; box-shadow: 4px 4px 0 var(--ink); }
.type { background: var(--yellow); border: 1.5px solid var(--ink); } .t-summary { background: var(--lilac); } .t-game { background: var(--mint); } .t-file { background: var(--sky); }
.topic-hero-in { background: var(--mint); border: 2.5px solid var(--ink); border-radius: 1.2rem; box-shadow: 6px 6px 0 var(--ink); margin-top: 1.5rem; padding-inline: 1.75rem; }
.crumbs a { color: var(--ink); font-weight: 700; }
.jump a { background: #fff; border: 2px solid var(--ink); } .jump a[aria-current] { background: var(--ink); color: var(--yellow); }
.jump b { background: var(--yellow); color: var(--ink); border: 1.5px solid var(--ink); }
.block-head h2 .tab { background: var(--yellow); border: 2.5px solid var(--ink); padding: .2rem .9rem; border-radius: .5rem; font-size: 1rem; box-shadow: 3px 3px 0 var(--ink); }
.modules-label { font-size: 1.4rem; color: var(--margin); }
.modules a { background: #fff; border: 2px solid var(--ink); } .modules a b { background: var(--ink); color: var(--yellow); } .modules a[aria-current] { background: var(--yellow); }
.game-frame { background: #fff; border: 2.5px solid var(--ink); border-radius: 1rem; box-shadow: 6px 6px 0 var(--ink); }
.btn.primary { background: var(--yellow); border-color: var(--ink); box-shadow: 3px 3px 0 var(--ink); } .btn.ghost { background: #fff; border-color: var(--ink); }
.slide { background: #FFF6BF; border: 2px solid var(--ink); border-radius: .6rem; }
.term { background: var(--mint); border: 1.5px dashed var(--ink); }
.res-ic { background: var(--sky); border: 2px solid var(--ink); }
@media (max-width: 54rem) { .topic-hero-in { margin-inline: 1rem; padding-inline: 1.1rem; } .note-hand { font-size: 1.3rem; } }
'''

# C: bold colour. Fredoka headings + Rubik text. Poster blocks per grade with giant outlined grade letters.
CSS_C = '''
:root { --ink: #121212; --muted: #57575F; --yellow: #FFD21F; --teal: #0C5A5F; --indigo: #2E2A78; --soft: #F4F4F5; --focus: #1F4FD1;
  --cell-bg: #127A80; --cell-cyto: #0E6A70; --cell-nuc: #FFD21F; --cell-mito: #F28B6B; --cell-line: #08393C; --cell-text: #FFFFFF; }
body { font-family: Rubik, system-ui, sans-serif; background: #fff; color: var(--ink); }
h1, h2, h3, .brand-text strong, .el-sym, .slide-title, .featured-body strong, .topic-body strong { font-family: Fredoka, Rubik, sans-serif; font-weight: 700; }
.cell-art .tags text { stroke: var(--cell-line); }
.site { background: var(--ink); color: #fff; }
.brand-text small { color: var(--yellow); }
.main-nav a[aria-current] { background: var(--yellow); color: var(--ink); }
.search.mini { background: #2A2A2A; border: 1px solid #8C8C8C; } .search.mini input::placeholder { color: #C8C8C8; }
.teacher { border: 1px solid #8C8C8C; }
.hero { background: var(--yellow); }
.hero h1 { font-size: clamp(2.6rem, 7vw, 5rem); line-height: 1.02; }
.mark { color: var(--indigo); }
.search.big { background: #fff; border: 3px solid var(--ink); } .search.big button { background: var(--ink); color: var(--yellow); }
.note-hand { font-weight: 600; }
.featured { background: var(--teal); color: #fff; border-radius: 1.5rem; }
.featured-label { background: var(--yellow); color: var(--ink); }
.featured-play { background: var(--yellow); color: var(--ink); }
.featured-body small { color: #D7ECED; }
.grades { gap: 0; padding: 0; max-width: none; display: block; }
.d-c .grades .grade { padding-inline: max(1rem, calc((100% - 72rem) / 2)); }
.d-c .g8 .topics { grid-template-columns: repeat(auto-fill, minmax(min(100%, 15rem), 1fr)); }
.grade { max-width: none; padding-block: 2.5rem 3rem; padding-inline: max(1rem, calc((100% - 72rem) / 2)); color: #fff; overflow: hidden; }
.g7 { background: var(--teal); } .g8 { background: var(--indigo); }
.grade-letter { display: block; position: absolute; inset-inline-end: max(1rem, calc((100% - 72rem) / 2)); top: -2.5rem; font-family: Fredoka, Rubik, sans-serif; font-weight: 700; font-size: 16rem; line-height: 1; color: transparent; -webkit-text-stroke: 3px rgb(255 255 255 / .22); pointer-events: none; }
.grade-head, .topics { position: relative; z-index: 1; }
.grade-head h2 { color: var(--yellow); font-size: clamp(2rem, 5vw, 3rem); } .count, .desc { color: #E6E6F0; }
.topic { flex-direction: column; align-items: flex-start; gap: 1rem; padding: 1.25rem; border-radius: 1.25rem; background: rgb(255 255 255 / .1); border: 1.5px solid rgb(255 255 255 / .55); color: #fff; transition: background .15s; }
.topic:hover { background: rgb(255 255 255 / .18); }
.g7 .topic { background: #246A6F; } .g7 .topic:hover { background: #0A4A4E; border-color: #fff; } .g8 .topic { background: #433F86; } .g8 .topic:hover { background: #24206A; border-color: #fff; }
.d-c .g7 .topics { grid-template-columns: repeat(auto-fill, minmax(min(100%, 15rem), 1fr)); }
.el { background: var(--yellow); color: var(--ink); border-radius: .9rem; }
.chip { border: 1px solid #fff; }
.go { display: none; }
.recent-in { padding-block: 2.5rem 3.5rem; } .recent h2 { font-size: 2.2rem; }
.recent-item, .deck, .summary-card, .resources a { background: var(--soft); border-radius: 1.1rem; }
.recent-body small, .when, .meta, .resources small { color: var(--muted); }
.type { background: var(--ink); color: var(--yellow); }
.topic-hero { background: var(--indigo); color: #fff; }
.topic-title h1 { color: var(--yellow); font-size: clamp(2.8rem, 8vw, 4.8rem); }
.crumbs a { color: #fff; }
.jump a { border: 1.5px solid rgb(255 255 255 / .7); } .jump a[aria-current] { background: var(--yellow); color: var(--ink); border-color: var(--yellow); }
.jump b { background: rgb(255 255 255 / .2); } .jump a[aria-current] b { background: var(--ink); color: var(--yellow); }
.block-head h2 { font-size: 1.8rem; } .block-head h2 .tab { color: var(--indigo); }
.modules a { background: var(--soft); } .modules a b { background: var(--ink); color: #fff; } .modules a[aria-current] { background: var(--yellow); }
.game-frame { background: var(--teal); color: #fff; border-radius: 1.5rem; }
.btn.primary { background: var(--yellow); color: var(--ink); } .btn.ghost { border-color: var(--ink); }
.slide { background: var(--indigo); color: #fff; border-radius: .9rem; } .slide-kicker { color: var(--yellow); } .slide-page { color: #D9D8F0; }
.term { background: #fff; border-inline-start: 5px solid var(--yellow); }
.res-ic { background: var(--ink); color: var(--yellow); }
@media (max-width: 54rem) { .grade-letter { font-size: 10rem; top: -1.25rem; } }
'''


# Shared by the notebook variants: B's fonts and the cell colours.
NOTE_BASE = '''
body { font-family: Assistant, system-ui, sans-serif; font-size: 1.125rem; color: var(--ink); }
h1, h2, h3, .brand-text strong, .el-sym, .slide-title, .featured-body strong, .topic-body strong { font-family: "Secular One", Assistant, sans-serif; font-weight: 400; }
.note-hand, .margin-note { font-family: "Gveret Levin", Assistant, cursive; color: var(--pen); }
.lead, .count, .desc, .recent-body small, .when, .meta, .crumbs, .resources small, .topic-title p, .featured-body small, .entry { color: var(--muted); }
.topic, .topic-hero-in, .game-frame, .featured { position: relative; }
.tape { position: absolute; z-index: 2; height: 1.6rem; width: 6.5rem; pointer-events: none; }
.cell-art .tags text { stroke: var(--cell-cyto); }
'''

# B1: lab journal. Ruled paper, red margin, spiral binding, highlighter, a pen for notes. Borders thin; shadows only on things you press.
CSS_B1 = NOTE_BASE + '''
:root { --ink: #1B1B1F; --muted: #4F4B42; --paper: #FFFEF7; --rule: #D9E4F1; --margin: #C8372D; --pen: #1C46C4; --hl: #FFE45C; --focus: #1C46C4;
  --t-teal: #A9E8DF; --t-green: #C7F0B0; --t-violet: #DCD0FF; --t-coral: #FFC9B8; --t-blue: #C4DBFF;
  --cell-bg: #D4F3CF; --cell-cyto: #F2FBEF; --cell-nuc: #BFE6B5; --cell-mito: #FFD7E6; --cell-line: #1B1B1F; --cell-text: #1B1B1F; }
body { background-color: var(--paper); background-image: repeating-linear-gradient(to bottom, transparent 0 33px, var(--rule) 33px 34px); }
.site { background: var(--paper); }
.binding { display: block; height: 22px; border-bottom: 2px solid var(--ink); background: radial-gradient(circle at 50% 58%, var(--paper) 0 4.5px, #6B7280 5px 7px, transparent 7.5px) 0 0 / 30px 22px repeat-x, var(--paper); }
.page { position: relative; }
.page::before { content: ""; position: absolute; inset-block: 0; inset-inline-start: max(.35rem, calc(50% - 38.6rem)); width: 2px; background: var(--margin); box-shadow: -5px 0 0 var(--margin); opacity: .75; }
.badge { border: 2px solid var(--ink); border-radius: .5rem; }
.main-nav a[aria-current] { background: linear-gradient(transparent 50%, var(--hl) 50% 90%, transparent 90%); border-radius: 0; }
.search.mini { background: #fff; border: 1.5px solid var(--ink); } .teacher { border: 1.5px solid var(--ink); background: #fff; }
.eyebrow { font-family: "Gveret Levin", Assistant, cursive; font-weight: 400; color: var(--margin); font-size: 1.6rem; transform: rotate(-1.5deg); transform-origin: right; }
.hero h1 { font-size: clamp(2.5rem, 6.2vw, 4.4rem); }
.mark { position: relative; display: inline-block; background: linear-gradient(transparent 52%, var(--hl) 52% 90%, transparent 90%); padding: 0 .15em; }
.search.big { background: #fff; border: 2px solid var(--ink); box-shadow: 3px 3px 0 var(--ink); }
.search.big button { background: var(--ink); color: var(--hl); }
.note-hand { font-size: 1.55rem; transform: rotate(-2deg); transform-origin: right; }
.featured { background: #fff; border: 1.5px solid var(--ink); border-radius: .25rem; padding: .9rem .9rem 1.2rem; box-shadow: 4px 4px 0 var(--ink); transform: rotate(1.2deg); }
.featured .tape-1 { display: block; top: -.8rem; inset-inline-end: 40%; background: rgb(255 228 92 / .78); transform: rotate(-4deg); }
.featured-label { font-family: "Gveret Levin", Assistant, cursive; font-weight: 400; font-size: 1.6rem; color: var(--margin); padding: 0; }
.featured-label .ic { display: none; }
.featured-art { border: 1.5px solid var(--ink); border-radius: .2rem; }
.featured-play { background: var(--hl); border: 2px solid var(--ink); box-shadow: 2px 2px 0 var(--ink); }
.grade-head { flex-wrap: wrap; }
.grade-head h2 { text-decoration: underline wavy var(--margin) 2px; text-underline-offset: 10px; }
.margin-note { display: inline-block; font-size: 1.45rem; transform: rotate(-3deg); margin-inline-start: auto; }
.topic { background: #fff; border: 1.5px solid var(--ink); border-radius: .3rem; padding: 1rem 1.1rem; padding-inline-start: 1.35rem; transition: transform .12s, box-shadow .12s; }
.topic::after { content: ""; position: absolute; inset-block: 0; inset-inline-start: 0; width: 8px; background: var(--strip); border-inline-end: 1.5px solid var(--ink); }
.topic:hover { transform: translate(-2px, -2px); box-shadow: 4px 4px 0 var(--ink); }
.c-teal { --strip: var(--t-teal); } .c-green { --strip: var(--t-green); } .c-violet { --strip: var(--t-violet); } .c-coral { --strip: var(--t-coral); } .c-blue { --strip: var(--t-blue); }
.entry { display: block; font-size: .8rem; font-weight: 700; letter-spacing: .03em; }
.el { background: var(--strip); border: 1.5px solid var(--ink); border-radius: .3rem; color: var(--ink); }
.chip { background: linear-gradient(transparent 40%, var(--hl) 40% 92%, transparent 92%); border-radius: 0; padding-inline: .2rem; }
.go { color: var(--ink); }
.recent { border-top: 2px solid var(--ink); }
.recent h2 { text-decoration: underline wavy var(--margin) 2px; text-underline-offset: 10px; }
.recent-item, .deck, .summary-card, .resources a { background: #fff; border: 1.5px solid var(--ink); border-radius: .3rem; }
.recent-item:hover, .resources a:hover, .summary-card:hover { box-shadow: 3px 3px 0 var(--ink); }
.type { background: #fff; border: 1.5px solid var(--ink); border-radius: .25rem; }
.t-summary { background: var(--t-violet); } .t-game { background: var(--t-green); } .t-slides { background: var(--hl); } .t-file { background: var(--t-blue); }
.topic-hero-in { background: #fff; border: 1.5px solid var(--ink); border-radius: .3rem; box-shadow: 4px 4px 0 var(--ink); margin-top: 1.5rem; padding-inline: 1.75rem; }
.topic-hero .tape-1 { display: block; top: -.8rem; inset-inline-end: 2rem; background: rgb(255 228 92 / .78); transform: rotate(3deg); }
.topic-hero .margin-note { position: absolute; top: 1.2rem; inset-inline-end: 1.75rem; }
.topic-hero .el { --strip: var(--t-green); }
.crumbs a { color: var(--pen); }
.jump a { background: #fff; border: 1.5px solid var(--ink); } .jump a[aria-current] { background: var(--ink); color: var(--hl); }
.jump b { background: var(--hl); color: var(--ink); }
.block-head h2 .tab { font-family: "Gveret Levin", Assistant, cursive; font-weight: 400; color: var(--margin); font-size: 1.7rem; }
.block-head h2 .tab .ic { display: none; }
.modules-label { font-family: "Gveret Levin", Assistant, cursive; font-size: 1.45rem; font-weight: 400; color: var(--margin); }
.modules a { background: #fff; border: 1.5px solid var(--ink); } .modules a b { background: var(--ink); color: #fff; } .modules a[aria-current] { background: var(--hl); }
.game-frame { background: #fff; border: 1.5px solid var(--ink); border-radius: .3rem; box-shadow: 4px 4px 0 var(--ink); }
.game-frame .tape-1 { display: block; top: -.8rem; inset-inline-start: 2.5rem; background: rgb(255 228 92 / .78); transform: rotate(-3deg); }
.btn.primary { background: var(--hl); border-color: var(--ink); box-shadow: 3px 3px 0 var(--ink); } .btn.ghost { background: #fff; border-color: var(--ink); border-width: 1.5px; }
.slide { background: #FFFDF0; border: 1.5px solid var(--ink); border-radius: .2rem; background-image: repeating-linear-gradient(to bottom, transparent 0 23px, var(--rule) 23px 24px); }
.term { background: linear-gradient(transparent 0, var(--hl) 0); border-inline-start: 3px solid var(--ink); border-radius: 0; }
.summary-card em { color: var(--pen); }
.res-ic { background: var(--t-blue); border: 1.5px solid var(--ink); border-radius: .25rem; }
@media (max-width: 54rem) { .page::before { display: none; } .featured { transform: none; } .topic-hero .margin-note { position: static; display: block; margin: .9rem 0 .2rem; } .eyebrow { font-size: 1.4rem; } }
'''

# B2: sticker album. Dot-grid paper, die-cut sticker topics, polaroid with tape and a rubber stamp, label-maker titles.
CSS_B2 = NOTE_BASE + '''
:root { --ink: #161616; --muted: #4A463C; --paper: #FFF8E3; --dot: #E6D7A6; --yellow: #FFD60A; --stamp: #C0281D; --pen: #1C46C4; --focus: #1C46C4;
  --sky: #BFE3FF; --mint: #C8F2C2; --lilac: #DCCFFF; --pink: #FFC9DD; --lemon: #FFF09A;
  --cell-bg: #C8F2C2; --cell-cyto: #EEFBEA; --cell-nuc: #A9E39D; --cell-mito: #FFC9DD; --cell-line: #161616; --cell-text: #161616; }
body { background: var(--paper) radial-gradient(var(--dot) 1.3px, transparent 1.6px) 0 0 / 22px 22px; }
.site { background: var(--ink); color: #fff; }
.brand-text small { color: var(--yellow); }
.badge { border: 4px solid #fff; border-radius: 50%; box-shadow: 0 0 0 2px var(--yellow); transform: rotate(-6deg); }
.main-nav a[aria-current] { background: var(--yellow); color: var(--ink); }
.search.mini { background: #2B2B2B; border: 1px solid #8C8C8C; } .search.mini input::placeholder { color: #C8C8C8; } .teacher { border: 1px solid #8C8C8C; }
.eyebrow, .grade-head h2, .recent h2, .block-head h2 .tab { display: inline-block; background: var(--ink); color: #fff; font-family: "Secular One", Assistant, sans-serif; font-weight: 400; letter-spacing: .05em; padding: .15rem .85rem; border-radius: .2rem; box-shadow: 0 2px 0 rgb(0 0 0 / .25); transform: rotate(-1.5deg); }
.eyebrow { font-size: .95rem; }
.grade-head h2, .recent h2 { font-size: clamp(1.4rem, 3vw, 1.8rem); }
.block-head h2 { font-size: 1.35rem; } .block-head h2 .tab { font-size: 1.05rem; transform: rotate(1.5deg); }
.hero h1 { font-size: clamp(2.5rem, 6.2vw, 4.4rem); }
.mark { display: inline-block; background: var(--yellow); padding: .05em .35em; border: 5px solid #fff; outline: 2px solid var(--ink); border-radius: .9rem; transform: rotate(-2.5deg); margin-top: .4rem; box-shadow: 0 6px 12px rgb(0 0 0 / .15); }
.search.big { background: #fff; border: 2px solid var(--ink); box-shadow: 0 4px 0 var(--ink); }
.search.big button { background: var(--ink); color: var(--yellow); }
.note-hand { font-size: 1.5rem; transform: rotate(-2deg); transform-origin: right; }
.featured { background: #fff; padding: .85rem .85rem 1.3rem; border-radius: .25rem; box-shadow: 0 14px 28px rgb(0 0 0 / .16), 0 2px 4px rgb(0 0 0 / .1); transform: rotate(-2deg); }
.featured .tape { display: block; top: -.75rem; background: repeating-linear-gradient(45deg, rgb(255 201 221 / .85) 0 8px, rgb(255 255 255 / .7) 8px 16px); }
.featured .tape-1 { inset-inline-end: -1.5rem; transform: rotate(35deg); } .featured .tape-2 { inset-inline-start: -1.5rem; transform: rotate(-35deg); background: rgb(255 214 10 / .7); }
.stamp { display: grid; place-items: center; position: absolute; z-index: 3; top: 2.2rem; inset-inline-start: -1.6rem; width: 5.6rem; height: 5.6rem; border-radius: 50%; border: 3px solid var(--stamp); outline: 1.5px solid var(--stamp); outline-offset: -9px; color: var(--stamp); background: rgb(255 255 255 / .88); font-family: "Secular One", Assistant, sans-serif; font-size: 1.35rem; transform: rotate(-16deg); }
.featured-label { display: none; }
.featured-art { border-radius: .15rem; }
.featured-play { background: var(--yellow); border: 2px solid var(--ink); box-shadow: 0 3px 0 var(--ink); }
.topics { gap: 1.25rem; }
.topic { border: 5px solid #fff; outline: 2px solid var(--ink); border-radius: 1.4rem; box-shadow: 0 6px 14px rgb(0 0 0 / .14); transition: transform .15s; }
.topics li:nth-child(odd) .topic { transform: rotate(-1.2deg); } .topics li:nth-child(even) .topic { transform: rotate(1deg); }
.topics li .topic:hover { transform: rotate(0) scale(1.02); }
.c-teal.topic { background: var(--sky); } .c-green.topic { background: var(--mint); } .c-violet.topic { background: var(--lilac); } .c-coral.topic { background: var(--pink); } .c-blue.topic { background: var(--lemon); }
.el { background: #fff; border: 2px solid var(--ink); border-radius: 50%; width: 4.4rem; height: 4.4rem; }
.el .el-num { top: .55rem; inset-inline-start: 50%; transform: translateX(50%); }
.el .el-ic { display: none; }
.chip { background: #fff; border: 1.5px solid var(--ink); }
.recent-item, .deck, .summary-card, .resources a { background: #fff; border: 2px solid var(--ink); border-radius: 1rem; }
.recent-item:hover, .resources a:hover, .summary-card:hover { box-shadow: 0 4px 0 var(--ink); }
.type { border: 1.5px solid var(--ink); border-radius: 999px; background: var(--yellow); }
.t-summary { background: var(--lilac); } .t-game { background: var(--mint); } .t-file { background: var(--sky); }
.topic-hero-in { background: var(--mint); border: 6px solid #fff; outline: 2px solid var(--ink); border-radius: 1.6rem; box-shadow: 0 10px 22px rgb(0 0 0 / .12); margin-top: 1.75rem; padding-inline: 1.75rem; }
.topic-hero .el { width: 5.6rem; height: 5.6rem; }
.crumbs a { color: var(--ink); font-weight: 700; }
.jump a { background: #fff; border: 2px solid var(--ink); } .jump a[aria-current] { background: var(--yellow); }
.jump b { background: var(--ink); color: #fff; }
.modules-label { font-family: "Gveret Levin", Assistant, cursive; font-size: 1.45rem; font-weight: 400; color: var(--pen); }
.modules a { background: #fff; border: 2px solid var(--ink); } .modules a b { background: var(--ink); color: #fff; } .modules a[aria-current] { background: var(--yellow); }
.game-frame { background: #fff; padding: 1.25rem; border-radius: .3rem; box-shadow: 0 14px 28px rgb(0 0 0 / .14); }
.game-frame .tape { display: block; top: -.8rem; background: rgb(255 214 10 / .7); }
.game-frame .tape-1 { inset-inline-end: 12%; transform: rotate(-5deg); } .game-frame .tape-2 { inset-inline-start: 12%; transform: rotate(4deg); background: repeating-linear-gradient(45deg, rgb(191 227 255 / .9) 0 8px, rgb(255 255 255 / .7) 8px 16px); }
.btn.primary { background: var(--yellow); border-color: var(--ink); box-shadow: 0 3px 0 var(--ink); } .btn.ghost { background: #fff; border-color: var(--ink); }
.slide { background: var(--lemon); border: 4px solid #fff; outline: 2px solid var(--ink); border-radius: .8rem; }
.term { background: var(--mint); border-radius: .8rem; }
.summary-card em { color: var(--pen); }
.res-ic { background: var(--sky); border: 2px solid var(--ink); border-radius: 50%; }
@media (max-width: 54rem) { .stamp { width: 4.6rem; height: 4.6rem; font-size: 1.1rem; inset-inline-start: -.4rem; top: 1.4rem; } .featured { transform: rotate(-1deg); } .featured .tape-1 { inset-inline-end: -.6rem; } .featured .tape-2 { inset-inline-start: -.6rem; } }
'''

# B3: index cards and marker. Calm desk, a ruler under the header, ruled index cards with a punched hole, highlighter on key words.
CSS_B3 = NOTE_BASE + '''
:root { --ink: #18191B; --muted: #52555C; --desk: #F2F0E8; --card: #FFFFFF; --edge: #CDC8B6; --rule: #D3E2F5; --red: #E05547; --hl: #FFE45C; --pen: #1C46C4; --focus: #1C46C4;
  --t-teal: #BDEDE6; --t-green: #CFF2BE; --t-violet: #E1D7FF; --t-coral: #FFD3C6; --t-blue: #CFE1FF;
  --cell-bg: #CFF2BE; --cell-cyto: #F3FCEF; --cell-nuc: #B6E3A4; --cell-mito: #FFD3C6; --cell-line: #18191B; --cell-text: #18191B; }
body { background: var(--desk); }
.site { background: var(--card); }
.ruler { display: block; height: 16px; background-color: var(--hl); border-block: 1.5px solid var(--ink);
  background-image: repeating-linear-gradient(90deg, var(--ink) 0 1.5px, transparent 1.5px 60px), repeating-linear-gradient(90deg, var(--ink) 0 1px, transparent 1px 30px), repeating-linear-gradient(90deg, var(--ink) 0 1px, transparent 1px 6px);
  background-size: 100% 11px, 100% 8px, 100% 5px; background-repeat: no-repeat; background-position: top; }
.badge { border: 1.5px solid var(--edge); border-radius: .4rem; }
.main-nav a[aria-current] { background: linear-gradient(100deg, transparent 3%, var(--hl) 4% 96%, transparent 97%); border-radius: .3rem; }
.search.mini { background: var(--desk); border: 1.5px solid #8A8D93; } .teacher { color: var(--muted); }
.hero { border-bottom: 1.5px solid var(--edge); }
.hero { background-color: var(--card); background-image: linear-gradient(var(--rule) 1px, transparent 1px), linear-gradient(90deg, var(--rule) 1px, transparent 1px); background-size: 24px 24px; }
.eyebrow { color: var(--muted); letter-spacing: .03em; }
.hero h1 { font-size: clamp(2.5rem, 6.2vw, 4.4rem); }
.mark { display: inline; background: linear-gradient(100deg, transparent .2em, var(--hl) .25em calc(100% - .25em), transparent calc(100% - .2em)); padding: 0 .3em; -webkit-box-decoration-break: clone; box-decoration-break: clone; }
.search.big { background: #fff; border: 2px solid var(--ink); box-shadow: 2px 2px 0 var(--ink); }
.search.big button { background: var(--ink); color: #fff; }
.note-hand { font-size: 1.5rem; transform: rotate(-1.5deg); transform-origin: right; }
.scribble { display: none; }
.featured { background: var(--card); border: 1px solid var(--edge); border-radius: .3rem; box-shadow: 0 1px 0 var(--edge), 0 12px 24px rgb(40 30 0 / .08); padding-top: 2.6rem; background-image: linear-gradient(var(--red), var(--red)); background-size: 100% 2px; background-position: 0 2.1rem; background-repeat: no-repeat; }
.featured-label { position: absolute; top: .45rem; inset-inline-start: .9rem; background: linear-gradient(100deg, transparent 3%, var(--hl) 4% 96%, transparent 97%); padding: 0 .5rem; }
.featured-art { border: 1px solid var(--edge); border-radius: .2rem; }
.featured-play { background: var(--ink); color: #fff; }
.topic { background-color: var(--card); background-image: linear-gradient(var(--red), var(--red)), repeating-linear-gradient(to bottom, transparent 0 27px, var(--rule) 27px 28px); background-size: 100% 2px, 100% 100%; background-position: 0 2.35rem, 0 2.4rem; background-repeat: no-repeat; border: 1px solid var(--edge); border-radius: .3rem; box-shadow: 0 1px 0 var(--edge), 0 8px 18px rgb(40 30 0 / .07); padding: .6rem 1rem 1rem; align-items: flex-start; transition: transform .12s, box-shadow .12s; }
.topic:hover { transform: translateY(-3px); box-shadow: 0 1px 0 var(--edge), 0 14px 26px rgb(40 30 0 / .12); }
.hole { display: block; position: absolute; top: .75rem; inset-inline-end: .9rem; width: .85rem; height: .85rem; border-radius: 50%; background: var(--desk); box-shadow: inset 0 1px 2px rgb(0 0 0 / .35); }
.entry { display: block; font-size: .78rem; font-weight: 700; letter-spacing: .04em; height: 1.55rem; margin-bottom: .35rem; }
.topic .el { margin-top: 2rem; }
.c-teal { --t: var(--t-teal); } .c-green { --t: var(--t-green); } .c-violet { --t: var(--t-violet); } .c-coral { --t: var(--t-coral); } .c-blue { --t: var(--t-blue); }
.el { background: var(--t); color: var(--ink); border: 1.5px solid var(--ink); border-radius: .3rem; }
.chip { background: linear-gradient(100deg, transparent 4%, var(--hl) 5% 95%, transparent 96%); border-radius: 0; }
.go { color: var(--muted); align-self: center; }
.recent { background: var(--card); border-top: 1.5px solid var(--edge); }
.recent-item, .deck, .summary-card, .resources a { background: var(--card); border: 1px solid var(--edge); border-radius: .3rem; box-shadow: 0 1px 0 var(--edge); }
.recent-item:hover, .resources a:hover, .summary-card:hover { border-color: var(--ink); }
.type { background: var(--desk); border-radius: .25rem; }
.t-summary { background: var(--t-violet); } .t-game { background: var(--t-green); } .t-slides { background: var(--hl); } .t-file { background: var(--t-blue); }
.topic-hero { background: var(--card); border-bottom: 1.5px solid var(--edge); }
.topic-hero-in { background-image: linear-gradient(var(--red), var(--red)); background-size: 100% 2px; background-repeat: no-repeat; background-position: 0 3.55rem; }
.crumbs a { color: var(--pen); }
.topic-hero .margin-note { display: block; position: absolute; top: 1.4rem; inset-inline-end: max(1rem, 2vw); font-size: 1.4rem; }
.jump a { background: var(--card); border: 1.5px solid var(--edge); } .jump a[aria-current] { background: var(--ink); color: #fff; border-color: var(--ink); }
.jump b { background: var(--hl); color: var(--ink); }
.block-head h2 .tab { background: linear-gradient(100deg, transparent 3%, var(--hl) 4% 96%, transparent 97%); padding: 0 .55rem; font-size: 1.05rem; }
.modules-label { font-family: "Gveret Levin", Assistant, cursive; font-size: 1.4rem; font-weight: 400; color: var(--pen); }
.modules a { background: var(--card); border: 1.5px solid var(--edge); } .modules a b { background: var(--ink); color: #fff; } .modules a[aria-current] { background: var(--hl); border-color: var(--ink); }
.game-frame { background-color: var(--card); background-image: linear-gradient(var(--rule) 1px, transparent 1px), linear-gradient(90deg, var(--rule) 1px, transparent 1px); background-size: 24px 24px; border: 1px solid var(--edge); border-radius: .3rem; box-shadow: 0 1px 0 var(--edge), 0 10px 22px rgb(40 30 0 / .07); }
.btn.primary { background: var(--ink); color: #fff; } .btn.ghost { background: var(--card); border: 1.5px solid var(--ink); }
.slide { background: var(--card); border: 1px solid var(--edge); border-radius: .2rem; box-shadow: 0 6px 14px rgb(40 30 0 / .08); border-top: 6px solid var(--hl); }
.term { background: linear-gradient(100deg, transparent 1%, var(--hl) 1.5% 98.5%, transparent 99%); border-radius: 0; }
.summary-card em { color: var(--pen); }
.res-ic { background: var(--t-blue); border: 1.5px solid var(--ink); border-radius: .25rem; }
@media (max-width: 54rem) { .topic-hero .margin-note { position: static; margin-bottom: .4rem; } .topic-hero-in { background-position: 0 6.1rem; } }
'''

FONTS = {
    'a': 'family=Heebo:wght@400;500;600;700;800',
    'b': 'family=Assistant:wght@400;600;700&family=Secular+One&family=Gveret+Levin',
    'c': 'family=Fredoka:wght@600;700&family=Rubik:wght@400;500;600;700',
}
FONTS['b1'] = FONTS['b2'] = FONTS['b3'] = FONTS['b']
TITLES = {'a': 'כיוון א: מעבדה בהירה', 'b': 'כיוון ב: מחברת מעבדה', 'c': 'כיוון ג: צבע נועז',
          'b1': 'ב1: יומן מעבדה', 'b2': 'ב2: אלבום מדבקות', 'b3': 'ב3: כרטיסיות ומרקר'}
CSS = {'a': CSS_A, 'b': CSS_B, 'c': CSS_C, 'b1': CSS_B1, 'b2': CSS_B2, 'b3': CSS_B3}


def page(key):
    return f'''<!doctype html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{TITLES[key]} | הדמיית עיצוב</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?{FONTS[key]}&display=swap">
<style>{BASE}{CSS[key]}</style>
</head>
<body class="d-{key}">
<div class="screen" id="home">{header('h')}{home()}</div>
<div class="screen" id="topic">{header('t')}{topic()}</div>
</body>
</html>
'''


if __name__ == '__main__':
    for key in CSS:
        (HERE / f'{key}.html').write_text(page(key), encoding='utf-8')
    print('written:', ', '.join(f'{k}.html' for k in CSS))
