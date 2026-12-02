#!/usr/bin/env python3
"""Builds the three design-direction mockups (static HTML) from one shared content model.

Run from anywhere:  python3 docs/design/mockups/build.py
Open docs/design/mockups/<direction>.html in a browser. Paths to the official logo and the Rubik font
point into the repository, so the files work from a checkout. These are mockups, not site code.
"""
from pathlib import Path
from html import escape

HERE = Path(__file__).resolve().parent
LOGO = '../../../assets/logo.webp'
FONT_HE = '../../../public/assets/fonts/rubik-hebrew-wght-normal.woff2'
FONT_LA = '../../../public/assets/fonts/rubik-latin-wght-normal.woff2'

# Simple inline icons drawn for the mockups (24x24, stroke = currentColor). Not the logo.
ICONS = {
    'atom': '<circle cx="12" cy="12" r="1.6"/><ellipse cx="12" cy="12" rx="10" ry="4"/><ellipse cx="12" cy="12" rx="10" ry="4" transform="rotate(60 12 12)"/><ellipse cx="12" cy="12" rx="10" ry="4" transform="rotate(120 12 12)"/>',
    'cell': '<circle cx="12" cy="12" r="9"/><circle cx="13" cy="10" r="3"/><circle cx="8" cy="15.5" r="1"/><circle cx="16" cy="16" r="1"/>',
    'heart': '<path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z"/><path d="M7 12h3l1-2 2 4 1-2h3"/>',
    'bolt': '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
    'book': '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M19 19v2H6"/>',
    'slides': '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M12 16v4M8 20h8"/>',
    'game': '<rect x="2" y="7" width="20" height="11" rx="5.5"/><path d="M7 12.5h4M9 10.5v4"/><circle cx="16" cy="11.5" r=".9"/><circle cx="18" cy="13.5" r=".9"/>',
    'summary': '<path d="M6 3h9l4 4v14H6z"/><path d="M9 11h7M9 15h7M9 7h3"/>',
    'link': '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
    'file': '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/>',
    'search': '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'arrow': '<path d="M19 12H5M11 6l-6 6 6 6"/>',
    'play': '<path d="M8 5v14l11-7z" fill="currentColor"/>',
    'lock': '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    'expand': '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
}


def icon(name: str, cls: str = 'ic') -> str:
    return (f'<svg class="{cls}" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" '
            f'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{ICONS[name]}</svg>')


GRADES = [
    ('כיתה ז', 'g7', [
        ('המודל החלקיקי ותכונות החומר', 'atom', 'teal', ['מצגת', 'משחק']),
    ]),
    ('כיתה ח', 'g8', [
        ('התא', 'cell', 'green', ['מצגת', 'משחק', 'סיכום']),
        ('אנרגיה וחשמל', 'bolt', 'violet', ['מצגת', 'משחק', 'סיכום']),
        ('מערכות בגוף ומאזן מים', 'heart', 'coral', ['משחק']),
        ('חזרה וסיכום', 'book', 'blue', ['מצגת']),
    ]),
]

RECENT = [
    ('summary', 'סיכום', 'חשמל בבית: מתח, זרם והספק', 'כיתה ח · אנרגיה וחשמל'),
    ('game', 'משחק', 'הרפתקת המדע: מודול התא', 'כיתה ח · התא'),
    ('slides', 'מצגת', 'המודל החלקיקי ותכונות החומר - מדריך לחזרה', 'כיתה ז · המודל החלקיקי'),
    ('file', 'קובץ', 'דף עבודה: אברוני התא', 'כיתה ח · התא'),
]


def header() -> str:
    nav = ''.join(f'<a href="#">{g[0]}</a>' for g in GRADES)
    return f'''
<header class="site">
  <a class="brand" href="#"><span class="badge"><img src="{LOGO}" alt="סמל חט״ב סביון" width="170" height="150"></span>
    <span class="brand-text"><strong>מדעים סביון</strong><small>חט״ב סביון גני יהודה</small></span></a>
  <nav class="main-nav" aria-label="ניווט ראשי"><a href="#" aria-current="page">בית</a>{nav}</nav>
  <form class="search mini" role="search"><label class="sr" for="q-{{id}}">חיפוש</label>{icon('search')}<input id="q-{{id}}" type="search" placeholder="חיפוש באתר"></form>
  <a class="teacher" href="#">{icon('lock')}<span>כניסת מורים</span></a>
</header>'''


def home() -> str:
    grades = ''
    for name, gid, topics in GRADES:
        cards = ''
        for title, ic, color, kinds in topics:
            chips = ''.join(f'<span class="chip">{k}</span>' for k in kinds)
            cards += f'''
      <li><a class="topic c-{color}" href="#"><span class="topic-icon">{icon(ic)}</span>
        <span class="topic-body"><strong>{escape(title)}</strong><span class="chips">{chips}</span></span>{icon('arrow', 'ic go')}</a></li>'''
        grades += f'''
  <section class="grade {gid}" aria-labelledby="h-{gid}">
    <div class="grade-head"><h2 id="h-{gid}">{name}</h2><span class="count">{'נושא אחד' if len(topics) == 1 else f'{len(topics)} נושאים'}</span></div>
    <ul class="topics">{cards}
    </ul>
  </section>'''
    recent = ''.join(f'''
      <li><a href="#" class="recent-item"><span class="type t-{k}">{icon(k)}<span>{label}</span></span>
        <span class="recent-body"><strong>{escape(t)}</strong><small>{escape(where)}</small></span></a></li>''' for k, label, t, where in RECENT)
    return f'''
<main class="page home">
  <section class="hero">
    <div class="hero-text">
      <p class="eyebrow">אתר המדעים של חט״ב סביון</p>
      <h1>לומדים מדעים, <span class="mark">בקצב שלכם</span></h1>
      <p class="lead">מצגות, משחקים וסיכומים לחזרה ולמידה. בוחרים כיתה ונושא, ומתחילים.</p>
      <form class="search big" role="search"><label class="sr" for="hq">חיפוש באתר</label>{icon('search')}<input id="hq" type="search" placeholder="מה תרצו ללמוד?"><button type="button">חיפוש</button></form>
    </div>
    <div class="hero-art" aria-hidden="true"><span class="orb o1">{icon('atom')}</span><span class="orb o2">{icon('cell')}</span><span class="orb o3">{icon('bolt')}</span><span class="orb o4">{icon('heart')}</span></div>
  </section>
  <div class="grades">{grades}
  </div>
  <section class="recent" aria-labelledby="h-recent">
    <h2 id="h-recent">נוספו לאחרונה</h2>
    <ul class="recent-list">{recent}
    </ul>
  </section>
</main>'''


def topic() -> str:
    return f'''
<main class="page topic-page">
  <section class="topic-hero c-green">
    <nav class="crumbs" aria-label="מיקום באתר"><a href="#">בית</a><span aria-hidden="true">‹</span><a href="#">כיתה ח</a></nav>
    <div class="topic-title"><span class="topic-icon big">{icon('cell')}</span><div><h1>התא</h1>
      <p>מבנה התא, האברונים ותפקידיהם, וחלוקת התא.</p></div></div>
    <nav class="jump" aria-label="בדף הזה"><a href="#" aria-current="true">{icon('game')}משחק</a><a href="#">{icon('slides')}מצגות</a><a href="#">{icon('summary')}סיכומים</a><a href="#">{icon('link')}קישורים וקבצים</a></nav>
  </section>
  <section class="block game-block" aria-labelledby="h-game">
    <div class="block-head"><h2 id="h-game">{icon('game')} הרפתקת המדע: מודול התא</h2>
      <span class="actions"><a class="btn ghost" href="#">{icon('expand')} מסך מלא</a></span></div>
    <nav class="modules" aria-label="מודולים"><a href="#">1 · החומר</a><a href="#" aria-current="page">2 · התא</a><a href="#">3 · הגוף</a><a href="#">4 · חשמל</a></nav>
    <div class="game-frame"><div class="game-art" aria-hidden="true">{icon('cell')}</div><button type="button" class="btn primary">{icon('play')} התחלת המשחק</button></div>
  </section>
  <section class="block" aria-labelledby="h-decks">
    <div class="block-head"><h2 id="h-decks">{icon('slides')} מצגות</h2></div>
    <article class="deck"><div class="slide" aria-hidden="true"><span>התא</span><small>מבנה, תפקוד וחלוקת התא</small></div>
      <div class="deck-body"><h3>התא - מבנה, תפקוד וחלוקת התא - מדריך חזרה</h3><p class="meta">24 שקפים · Google Slides</p><a class="btn ghost" href="#">פתיחה במסך מלא</a></div></article>
  </section>
  <div class="two">
  <section class="block" aria-labelledby="h-sum">
    <div class="block-head"><h2 id="h-sum">{icon('summary')} סיכומים</h2></div>
    <a class="summary-card" href="#"><strong>מבנה התא ואברוניו</strong><span>הגרעין, הממברנה, הציטופלזמה והמיטוכונדריה: מה כל אחד עושה, ואיך הם עובדים יחד.</span><em>קריאה של 4 דקות</em></a>
  </section>
  <section class="block" aria-labelledby="h-res">
    <div class="block-head"><h2 id="h-res">{icon('link')} קישורים וקבצים</h2></div>
    <ul class="resources"><li><a href="#">{icon('file')}<span><strong>דף עבודה: אברוני התא</strong><small>PDF · 240KB</small></span></a></li>
      <li><a href="#">{icon('link')}<span><strong>סימולציה: חלוקת תא</strong><small>אתר חיצוני · נפתח בחלון חדש</small></span></a></li></ul>
  </section>
  </div>
</main>'''


def page(direction: str, title: str, css: str) -> str:
    base = BASE_CSS.replace('{FONT_HE}', FONT_HE).replace('{FONT_LA}', FONT_LA)
    return f'''<!doctype html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{title} | הדמיית עיצוב</title>
<style>{base}
{css}</style>
</head>
<body class="d-{direction}">
<div class="screen" id="home">{header().replace('{id}', 'h')}{home()}</div>
<div class="screen" id="topic">{header().replace('{id}', 't')}{topic()}</div>
</body>
</html>
'''


BASE_CSS = '''
@font-face { font-family: Rubik; src: url("{FONT_HE}") format("woff2"); font-weight: 300 900; unicode-range: U+0590-05FF, U+200C-2010, U+20AA, U+25CC, U+FB1D-FB4F; }
@font-face { font-family: Rubik; src: url("{FONT_LA}") format("woff2"); font-weight: 300 900; unicode-range: U+0000-00FF, U+2013-2014, U+2018-201E, U+2022, U+2026; }
* { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; }
body { margin: 0; font-family: Rubik, system-ui, sans-serif; font-size: 1.0625rem; line-height: 1.65; }
a { color: inherit; }
img { max-width: 100%; }
.sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
.ic { width: 1.25em; height: 1.25em; flex: none; vertical-align: -.25em; }
.screen + .screen { margin-top: 0; }
h1, h2, h3 { line-height: 1.2; margin: 0; }
ul { list-style: none; margin: 0; padding: 0; }
input, button { font: inherit; }
:focus-visible { outline: 3px solid #1F4FD1; outline-offset: 2px; }
.site { display: flex; align-items: center; gap: .75rem 1.25rem; flex-wrap: wrap; }
.brand { display: flex; align-items: center; gap: .65rem; text-decoration: none; }
.badge { display: grid; place-items: center; width: 3.5rem; height: 3.5rem; border-radius: .9rem; background: #fff; overflow: hidden; flex: none; }
.badge img { width: 92%; height: auto; }
.brand-text { display: grid; line-height: 1.15; }
.brand-text strong { font-size: 1.15rem; font-weight: 800; }
.brand-text small { font-size: .8rem; }
.main-nav { display: flex; gap: .25rem; }
.main-nav a { padding: .5rem .85rem; border-radius: 999px; text-decoration: none; font-weight: 600; }
.search { display: flex; align-items: center; gap: .5rem; }
.search input { border: 0; background: transparent; outline: 0; min-width: 0; width: 100%; flex: 1; color: inherit; }
.hero > *, .grades > *, .two > *, .deck > * { min-width: 0; }
.search.mini { margin-inline-start: auto; padding: .45rem .9rem; border-radius: 999px; min-width: 14rem; }
.teacher { display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; font-size: .9rem; font-weight: 600; padding: .45rem .8rem; border-radius: 999px; }
.page { max-width: 72rem; margin: 0 auto; padding: 1.5rem 1.25rem 4rem; }
.hero { display: grid; grid-template-columns: 1.4fr 1fr; gap: 2rem; align-items: center; }
.hero h1 { font-size: clamp(2.1rem, 5.5vw, 3.6rem); font-weight: 800; letter-spacing: -.01em; }
.lead { font-size: 1.15rem; max-width: 34rem; }
.eyebrow { font-weight: 700; font-size: .9rem; margin: 0 0 .5rem; }
.search.big { margin-top: 1.25rem; padding: .35rem .35rem .35rem .35rem; padding-inline-start: 1rem; border-radius: 999px; max-width: 34rem; }
.search.big button { border: 0; border-radius: 999px; padding: .7rem 1.4rem; font-weight: 700; cursor: pointer; }
.hero-art { position: relative; height: 15rem; }
.orb { position: absolute; display: grid; place-items: center; border-radius: 50%; }
.orb .ic { width: 45%; height: 45%; }
.o1 { width: 9rem; height: 9rem; inset-inline-start: 18%; top: 8%; } .o2 { width: 6.5rem; height: 6.5rem; inset-inline-start: 62%; top: 0; }
.o3 { width: 5.5rem; height: 5.5rem; inset-inline-start: 4%; top: 62%; } .o4 { width: 7rem; height: 7rem; inset-inline-start: 52%; top: 52%; }
.grades { display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem; margin-top: 2.5rem; align-items: start; }
.grade-head { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; margin-bottom: .75rem; }
.grade-head h2 { font-size: 1.6rem; font-weight: 800; }
.count { font-size: .9rem; }
.topics { display: grid; gap: .75rem; }
.g8 .topics { grid-template-columns: 1fr 1fr; }
.topic { display: flex; align-items: center; gap: .9rem; padding: 1rem; text-decoration: none; height: 100%; }
.topic-icon { display: grid; place-items: center; width: 3.25rem; height: 3.25rem; flex: none; }
.topic-icon .ic { width: 1.7rem; height: 1.7rem; }
.topic-icon.big { width: 4.5rem; height: 4.5rem; } .topic-icon.big .ic { width: 2.4rem; height: 2.4rem; }
.topic-body { display: grid; gap: .35rem; flex: 1; }
.topic-body strong { font-size: 1.12rem; font-weight: 700; line-height: 1.3; }
.chips { display: flex; flex-wrap: wrap; gap: .3rem; }
.chip { font-size: .78rem; font-weight: 600; padding: .05rem .55rem; border-radius: 999px; }
.go { margin-inline-start: auto; opacity: .7; }
.recent { margin-top: 2.75rem; }
.recent h2 { font-size: 1.4rem; font-weight: 800; margin-bottom: .75rem; }
.recent-list { display: grid; grid-template-columns: repeat(2, 1fr); gap: .6rem; }
.recent-item { display: flex; align-items: center; gap: .9rem; padding: .8rem 1rem; text-decoration: none; }
.type { display: inline-flex; align-items: center; gap: .35rem; font-size: .8rem; font-weight: 700; padding: .3rem .6rem; border-radius: .6rem; flex: none; min-width: 5.6rem; }
.recent-body { display: grid; min-width: 0; }
.recent-body strong { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.recent-body small { font-size: .85rem; }
.crumbs { display: flex; gap: .5rem; font-size: .9rem; }
.topic-title { display: flex; align-items: center; gap: 1rem; margin-top: .75rem; }
.topic-title h1 { font-size: clamp(2rem, 5vw, 3rem); font-weight: 800; }
.topic-title p { margin: .25rem 0 0; }
.jump { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: 1.25rem; }
.jump a { display: inline-flex; align-items: center; gap: .4rem; padding: .5rem .95rem; border-radius: 999px; text-decoration: none; font-weight: 600; font-size: .95rem; }
.block { margin-top: 1.75rem; }
.block-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: .75rem; flex-wrap: wrap; }
.block-head h2 { font-size: 1.35rem; font-weight: 800; display: flex; align-items: center; gap: .5rem; }
.btn { display: inline-flex; align-items: center; gap: .45rem; padding: .6rem 1.15rem; border-radius: 999px; font-weight: 700; text-decoration: none; border: 2px solid transparent; cursor: pointer; }
.modules { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: .75rem; }
.modules a { padding: .35rem .85rem; border-radius: 999px; text-decoration: none; font-weight: 600; font-size: .9rem; }
.game-frame { position: relative; display: grid; place-items: center; gap: 1rem; aspect-ratio: 16 / 8; min-height: 16rem; overflow: hidden; }
.game-art .ic { width: 7rem; height: 7rem; opacity: .9; }
.deck { display: grid; grid-template-columns: 1.3fr 1fr; gap: 1.25rem; align-items: center; padding: 1rem; }
.slide { aspect-ratio: 16 / 9; display: grid; place-content: center; text-align: center; gap: .25rem; }
.slide span { font-size: 2.2rem; font-weight: 800; } .slide small { font-size: 1rem; }
.deck-body h3 { font-size: 1.2rem; font-weight: 700; } .meta { font-size: .9rem; margin: .35rem 0 1rem; }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
.summary-card { display: grid; gap: .4rem; padding: 1.1rem; text-decoration: none; }
.summary-card strong { font-size: 1.15rem; } .summary-card em { font-style: normal; font-size: .85rem; font-weight: 600; }
.resources { display: grid; gap: .6rem; }
.resources a { display: flex; align-items: center; gap: .8rem; padding: .85rem 1rem; text-decoration: none; }
.resources span { display: grid; } .resources small { font-size: .85rem; }
@media (max-width: 52rem) {
  .hero { grid-template-columns: 1fr; } .hero-art { display: none; }
  .grades, .g8 .topics, .recent-list, .two, .deck { grid-template-columns: 1fr; }
  .main-nav { order: 3; width: 100%; overflow-x: auto; } .search.mini { display: none; }
  .badge { width: 3.25rem; height: 3.25rem; }
  .page { padding: 1rem 1rem 3rem; }
  .d-a .hero, .d-a .topic-hero { padding: 1.35rem; border-radius: 1.25rem; }
  .search.big button { padding: .65rem 1rem; }
  .game-frame { aspect-ratio: 4 / 5; }
}
@media (prefers-reduced-motion: reduce) { * { transition: none !important; animation: none !important; } }
'''

# --- Direction A: "Clear lab" - calm, white surfaces, yellow as a highlight, one colour per topic.
CSS_A = '''
body.d-a { background: #F6F7F9; color: #16181D; }
.d-a .site { background: #fff; padding: .7rem 1.5rem; border-bottom: 1px solid #E3E6EB; }
.d-a .badge { border: 1px solid #E3E6EB; }
.d-a .brand-text small, .d-a .count, .d-a .recent-body small, .d-a .meta, .d-a .lead, .d-a .crumbs, .d-a .resources small, .d-a .topic-title p { color: #565D6B; }
.d-a .main-nav a { color: #16181D; } .d-a .main-nav a[aria-current] { background: #FFF3BF; box-shadow: inset 0 -3px 0 #FFD21F; border-radius: .6rem .6rem 0 0; }
.d-a .search.mini { background: #F1F3F6; border: 1px solid #8A92A0; } .d-a .teacher { color: #565D6B; }
.d-a .hero { background: #fff; border: 1px solid #E3E6EB; border-radius: 1.75rem; padding: 2.25rem; box-shadow: 0 1px 2px rgb(16 24 40 / .05); }
.d-a .eyebrow { color: #565D6B; }
.d-a .mark { background: linear-gradient(transparent 62%, #FFD21F 62%, #FFD21F 92%, transparent 92%); }
.d-a .search.big { background: #fff; border: 2px solid #8A92A0; } .d-a .search.big:focus-within { border-color: #1F4FD1; }
.d-a .search.big button { background: #16181D; color: #fff; }
.d-a .orb { background: #F6F7F9; border: 1px solid #E3E6EB; }
.d-a .o1 { color: #0B6B62; background: #D9F2EF; } .d-a .o2 { color: #2F6B1F; background: #E4F4D9; } .d-a .o3 { color: #5B3CC4; background: #ECE6FF; } .d-a .o4 { color: #B23A1E; background: #FFE6DE; }
.d-a .topic { background: #fff; border: 1px solid #E3E6EB; border-radius: 1.1rem; box-shadow: 0 1px 2px rgb(16 24 40 / .05); transition: border-color .15s, box-shadow .15s, transform .15s; }
.d-a .topic:hover { border-color: #16181D; box-shadow: 0 6px 18px rgb(16 24 40 / .08); transform: translateY(-2px); }
.d-a .topic-icon { border-radius: .9rem; }
.d-a .chip { background: #F1F3F6; color: #3E4450; }
.d-a .c-teal .topic-icon { background: #D9F2EF; color: #0B6B62; } .d-a .c-green .topic-icon { background: #E4F4D9; color: #2F6B1F; }
.d-a .c-violet .topic-icon { background: #ECE6FF; color: #5B3CC4; } .d-a .c-coral .topic-icon { background: #FFE6DE; color: #B23A1E; } .d-a .c-blue .topic-icon { background: #E3ECFF; color: #1F4FD1; }
.d-a .recent-item, .d-a .resources a, .d-a .summary-card, .d-a .deck { background: #fff; border: 1px solid #E3E6EB; border-radius: 1rem; }
.d-a .type { background: #F1F3F6; color: #16181D; }
.d-a .t-summary { background: #ECE6FF; color: #3F2A8A; } .d-a .t-game { background: #E4F4D9; color: #23511A; } .d-a .t-slides { background: #FFF3BF; color: #16181D; } .d-a .t-file { background: #E3ECFF; color: #173B9E; }
.d-a .topic-hero { background: #fff; border: 1px solid #E3E6EB; border-radius: 1.75rem; padding: 1.5rem 1.75rem; border-top: 6px solid #6DBA4F; }
.d-a .topic-hero.c-green .topic-icon { background: #E4F4D9; color: #2F6B1F; border-radius: 1.1rem; }
.d-a .jump a { background: #F1F3F6; color: #16181D; } .d-a .jump a[aria-current] { background: #16181D; color: #fff; }
.d-a .crumbs a { color: #1F4FD1; }
.d-a .game-block { background: #fff; border: 1px solid #E3E6EB; border-radius: 1.5rem; padding: 1.25rem; }
.d-a .modules a { background: #F1F3F6; color: #16181D; } .d-a .modules a[aria-current] { background: #FFD21F; }
.d-a .game-frame { background: radial-gradient(circle at 30% 30%, #E4F4D9, #CFEBC2); border-radius: 1rem; color: #2F6B1F; }
.d-a .btn.primary { background: #1F4FD1; color: #fff; } .d-a .btn.ghost { border-color: #16181D; color: #16181D; background: #fff; }
.d-a .slide { background: linear-gradient(135deg, #E4F4D9, #fff); border-radius: .8rem; border: 1px solid #E3E6EB; color: #23511A; }
.d-a .summary-card em { color: #3F2A8A; }
.d-a .resources .ic { color: #1F4FD1; }
'''

# --- Direction B: "Lab notebook" - graph-paper ground, ink outlines, sticker cards, bold yellow.
CSS_B = '''
body.d-b { background-color: #FFFCF2; background-image: linear-gradient(#EEE7CC 1px, transparent 1px), linear-gradient(90deg, #EEE7CC 1px, transparent 1px); background-size: 28px 28px; color: #141414; }
.d-b .site { background: #FFD60A; padding: .7rem 1.5rem; border-bottom: 3px solid #141414; }
.d-b .badge { border: 2px solid #141414; border-radius: 50%; }
.d-b .main-nav a[aria-current] { background: #141414; color: #FFD60A; }
.d-b .search.mini { background: #fff; border: 2px solid #141414; } .d-b .teacher { border: 2px solid #141414; background: #fff; }
.d-b .hero { padding: 1.5rem 0 .5rem; }
.d-b .eyebrow { display: inline-block; background: #141414; color: #FFD60A; padding: .15rem .7rem; border-radius: .4rem; transform: rotate(-1.5deg); }
.d-b .hero h1 { font-weight: 900; }
.d-b .mark { background: #FFD60A; padding: 0 .3rem; box-shadow: 4px 4px 0 #141414; border: 2px solid #141414; display: inline-block; transform: rotate(-1deg); margin-top: .3rem; }
.d-b .lead, .d-b .count, .d-b .recent-body small, .d-b .meta, .d-b .crumbs, .d-b .resources small, .d-b .topic-title p, .d-b .brand-text small { color: #55524A; }
.d-b .brand-text small { color: #141414; }
.d-b .search.big { background: #fff; border: 3px solid #141414; box-shadow: 5px 5px 0 #141414; }
.d-b .search.big button { background: #141414; color: #FFD60A; }
.d-b .orb { border: 3px solid #141414; box-shadow: 5px 5px 0 #141414; }
.d-b .o1 { background: #CFE8FF; transform: rotate(-6deg); } .d-b .o2 { background: #D4F3CF; } .d-b .o3 { background: #FFD60A; } .d-b .o4 { background: #FFD7E6; transform: rotate(5deg); }
.d-b .grade-head h2 { background: #fff; border: 2px solid #141414; padding: .1rem .8rem; border-radius: .5rem; box-shadow: 3px 3px 0 #141414; }
.d-b .topic { border: 3px solid #141414; border-radius: 1rem; box-shadow: 5px 5px 0 #141414; transition: transform .12s, box-shadow .12s; }
.d-b .topic:hover { transform: translate(-2px, -2px); box-shadow: 7px 7px 0 #141414; }
.d-b .c-teal { background: #CFE8FF; } .d-b .c-green { background: #D4F3CF; } .d-b .c-violet { background: #E6DCFF; } .d-b .c-coral { background: #FFD7E6; } .d-b .c-blue { background: #FFF1A8; }
.d-b .topics li:nth-child(odd) .topic { transform: rotate(-.6deg); } .d-b .topics li:nth-child(even) .topic { transform: rotate(.5deg); }
.d-b .topic-icon { background: #fff; border: 2px solid #141414; border-radius: 50%; }
.d-b .chip { background: #fff; border: 1.5px solid #141414; }
.d-b .recent-item, .d-b .resources a, .d-b .summary-card, .d-b .deck { background: #fff; border: 2px solid #141414; border-radius: .9rem; box-shadow: 4px 4px 0 #141414; }
.d-b .type { background: #FFD60A; border: 1.5px solid #141414; }
.d-b .t-summary { background: #E6DCFF; } .d-b .t-game { background: #D4F3CF; } .d-b .t-file { background: #CFE8FF; }
.d-b .topic-hero { background: #D4F3CF; border: 3px solid #141414; border-radius: 1.25rem; box-shadow: 6px 6px 0 #141414; padding: 1.5rem 1.75rem; }
.d-b .topic-hero .topic-icon { background: #fff; }
.d-b .crumbs a { color: #141414; font-weight: 700; }
.d-b .jump a { background: #fff; border: 2px solid #141414; } .d-b .jump a[aria-current] { background: #141414; color: #FFD60A; }
.d-b .block-head h2 { background: #FFD60A; border: 2px solid #141414; padding: .15rem .8rem; border-radius: .5rem; }
.d-b .modules a { background: #fff; border: 2px solid #141414; } .d-b .modules a[aria-current] { background: #FFD60A; }
.d-b .game-frame { background: #CFE8FF; border: 3px solid #141414; border-radius: 1rem; box-shadow: 6px 6px 0 #141414; }
.d-b .btn.primary { background: #FFD60A; color: #141414; border-color: #141414; box-shadow: 3px 3px 0 #141414; } .d-b .btn.ghost { background: #fff; border-color: #141414; color: #141414; }
.d-b .slide { background: #FFF1A8; border: 2px solid #141414; border-radius: .6rem; }
'''

# --- Direction C: "Bold colour" - poster-like blocks, a colour per grade, big type, yellow on dark.
CSS_C = '''
body.d-c { background: #fff; color: #121212; }
.d-c .site { background: #121212; color: #fff; padding: .7rem 1.5rem; }
.d-c .brand-text small { color: #FFD21F; }
.d-c .main-nav a { color: #fff; } .d-c .main-nav a[aria-current] { background: #FFD21F; color: #121212; }
.d-c .search.mini { background: #2A2A2A; color: #fff; border: 1px solid #8C8C8C; } .d-c .search.mini input::placeholder { color: #C8C8C8; }
.d-c .teacher { color: #fff; border: 1px solid #8C8C8C; }
.d-c .home { max-width: none; padding: 0; }
.d-c .hero { background: #FFD21F; padding: 3rem max(1.25rem, calc((100% - 69.5rem) / 2)); grid-template-columns: 1.5fr 1fr; }
.d-c .hero h1 { font-weight: 900; font-size: clamp(2.4rem, 7vw, 4.6rem); line-height: 1.05; }
.d-c .mark { color: #2E2A78; }
.d-c .eyebrow { text-transform: none; }
.d-c .search.big { background: #fff; border: 3px solid #121212; }
.d-c .search.big button { background: #121212; color: #FFD21F; }
.d-c .orb { background: #121212; color: #FFD21F; }
.d-c .o2 { background: #2E2A78; } .d-c .o4 { background: #0C5A5F; }
.d-c .grades { grid-template-columns: 1fr; gap: 0; margin: 0; }
.d-c .grade { padding: 2.25rem max(1.25rem, calc((100% - 69.5rem) / 2)); color: #fff; }
.d-c .g7 { background: #0C5A5F; } .d-c .g8 { background: #2E2A78; }
.d-c .grade-head h2 { font-size: clamp(2rem, 5vw, 3rem); font-weight: 900; color: #FFD21F; }
.d-c .count { color: #fff; }
.d-c .topics, .d-c .g8 .topics { grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); }
.d-c .topic { flex-direction: column; align-items: flex-start; gap: 1.25rem; min-height: 11rem; padding: 1.25rem; border-radius: 1.25rem; background: rgb(255 255 255 / .1); border: 1px solid rgb(255 255 255 / .35); color: #fff; transition: background .15s; }
.d-c .topic:hover { background: rgb(255 255 255 / .18); }
.d-c .topic-icon { background: #FFD21F; color: #121212; border-radius: 1rem; }
.d-c .topic-body strong { font-size: 1.3rem; font-weight: 800; }
.d-c .chip { background: transparent; border: 1px solid #fff; color: #fff; }
.d-c .go { position: absolute; display: none; }
.d-c .recent { padding: 2.25rem max(1.25rem, calc((100% - 69.5rem) / 2)) 3.5rem; margin: 0; }
.d-c .recent h2 { font-size: 2rem; font-weight: 900; }
.d-c .recent-item, .d-c .resources a, .d-c .summary-card, .d-c .deck { background: #F4F4F5; border-radius: 1rem; }
.d-c .recent-body small, .d-c .meta, .d-c .resources small { color: #57575F; }
.d-c .type { background: #121212; color: #FFD21F; }
.d-c .topic-page { max-width: none; padding: 0 0 4rem; }
.d-c .topic-page > .block, .d-c .topic-page > .two { max-width: 72rem; margin-inline: auto; padding-inline: 1.25rem; }
.d-c .topic-hero { background: #2E2A78; color: #fff; padding: 2rem max(1.25rem, calc((100% - 69.5rem) / 2)) 1.5rem; }
.d-c .topic-hero .topic-icon { background: #FFD21F; color: #121212; border-radius: 1.25rem; }
.d-c .topic-title h1 { font-size: clamp(2.6rem, 7vw, 4.2rem); font-weight: 900; color: #FFD21F; }
.d-c .crumbs a { color: #fff; }
.d-c .jump a { color: #fff; border: 1px solid rgb(255 255 255 / .6); } .d-c .jump a[aria-current] { background: #FFD21F; color: #121212; border-color: #FFD21F; }
.d-c .block-head h2 { font-size: 1.7rem; font-weight: 900; }
.d-c .modules a { background: #F4F4F5; } .d-c .modules a[aria-current] { background: #121212; color: #FFD21F; }
.d-c .game-frame { background: #0C5A5F; color: #FFD21F; border-radius: 1.25rem; }
.d-c .btn.primary { background: #FFD21F; color: #121212; } .d-c .btn.ghost { border-color: #121212; color: #121212; }
.d-c .slide { background: #2E2A78; color: #fff; border-radius: .8rem; } .d-c .slide span { color: #FFD21F; }
@media (max-width: 52rem) { .d-c .hero { grid-template-columns: 1fr; padding: 2rem 1rem; } .d-c .grade { padding: 1.75rem 1rem; } .d-c .recent { padding: 1.75rem 1rem 3rem; } .d-c .topic-hero { padding: 1.5rem 1rem; } }
'''

if __name__ == '__main__':
    for key, title, css in [('a', 'כיוון א: מעבדה בהירה', CSS_A), ('b', 'כיוון ב: מחברת מעבדה', CSS_B), ('c', 'כיוון ג: צבע נועז', CSS_C)]:
        (HERE / f'{key}.html').write_text(page(key, title, css), encoding='utf-8')
    print('written:', ', '.join(f'{k}.html' for k in 'abc'))
