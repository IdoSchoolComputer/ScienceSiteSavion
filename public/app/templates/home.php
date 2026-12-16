<section class="hero" aria-labelledby="home-title">
  <div>
    <p class="tape-label">אתר המדעים של חט״ב סביון</p>
    <h1 id="home-title">לומדים מדעים, <span class="mark">בקצב שלכם</span></h1>
    <p class="lead">מצגות, משחקים וסיכומים לחזרה ולמידה. בוחרים כיתה ונושא, ומתחילים.</p>
    <?php require __DIR__ . '/_search_form.php' ?>
    <p class="hand" aria-hidden="true">אפשר לחפש גם "תא" או "חשמל"</p>
  </div>
  <?php if (!empty($featured)): ?>
    <a class="photo c-<?= e(\App\Content\TopicStyle::color((string) $featured['color'])) ?>" href="/topic/<?= (int) $featured['topic_id'] ?>#game-<?= (int) $featured['id'] ?>">
      <span class="tape one" aria-hidden="true"></span><span class="tape two" aria-hidden="true"></span>
      <span class="stamp" aria-hidden="true">חדש!</span>
      <span class="photo-art" aria-hidden="true"><?= icon(\App\Content\TopicStyle::icon((string) $featured['icon'])) ?></span>
      <strong><span class="sr-only">חדש באתר: </span><?= text_with_ltr($featured['title']) ?></strong>
      <small>משחק · <?= e($featured['grade_name']) ?> · <?= e($featured['topic_name']) ?></small>
      <span class="btn play" aria-hidden="true"><?= icon('play') ?> לשחק</span>
    </a>
  <?php elseif ($logo = logo_asset()): ?>
    <img class="hero-logo" src="<?= e(asset($logo)) ?>" alt="סמל חט״ב סביון" width="170" height="150">
  <?php endif ?>
</section>

<?php if (!empty($weekly)): ?>
<section class="weekly" aria-labelledby="weekly-title">
  <h2 class="tape-label" id="weekly-title">נושא השבוע</h2>
  <ul class="topics weekly-topic"><?php $topic = $weekly; require __DIR__ . '/_topic_sticker.php' ?></ul>
</section>
<?php endif ?>

<div class="grades">
<?php foreach ($grades as $grade): ?>
  <section class="grade" aria-labelledby="grade-<?= (int) $grade['id'] ?>">
    <div class="grade-head">
      <h2 class="tape-label" id="grade-<?= (int) $grade['id'] ?>"><a href="/grade/<?= (int) $grade['id'] ?>"><?= e($grade['name']) ?></a></h2>
      <span class="count"><?= count($grade['topics']) === 1 ? 'נושא אחד' : count($grade['topics']) . ' נושאים' ?></span>
    </div>
    <?php if ($grade['topics'] === []): ?>
      <p class="hint">עדיין אין כאן נושאים.</p>
    <?php else: ?>
      <ul class="topics">
        <?php foreach ($grade['topics'] as $topic): ?><?php require __DIR__ . '/_topic_sticker.php' ?><?php endforeach ?>
      </ul>
    <?php endif ?>
  </section>
<?php endforeach ?>
</div>
<?php unset($topic) ?>

<?php if ($recent !== []): ?>
<section class="recent" aria-labelledby="recent-title">
  <h2 class="tape-label" id="recent-title">נוספו לאחרונה</h2>
  <?php $listItems = $recent; require __DIR__ . '/_item_list.php' ?>
</section>
<?php endif ?>
