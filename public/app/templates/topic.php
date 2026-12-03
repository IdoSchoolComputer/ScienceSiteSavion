<?php $style = \App\Content\TopicStyle::class ?>
<section class="topic-hero c-<?= e($style::color((string) ($topic['color'] ?? ''))) ?>" aria-labelledby="topic-title">
  <nav class="crumbs" aria-label="מיקום באתר"><a href="/">דף הבית</a> <span aria-hidden="true">‹</span> <a href="/grade/<?= (int) $topic['grade_id'] ?>"><?= e($topic['grade_name']) ?></a></nav>
  <div class="topic-title">
    <span class="badge" aria-hidden="true"><?= icon($style::icon((string) ($topic['icon'] ?? ''))) ?></span>
    <h1 id="topic-title"><?= e($topic['name']) ?></h1>
  </div>
  <?php $sections = array_filter([
      'games' => [$games, 'game', 'משחקים'],
      'decks' => [$decks, 'slides', 'מצגות'],
      'summaries' => [$summaries, 'summary', 'סיכומים'],
      'resources' => [$resources, 'link', 'קישורים וקבצים'],
  ], static fn (array $s): bool => $s[0] !== []) ?>
  <?php if (count($sections) > 1): ?>
    <nav class="jump" aria-label="בדף הזה">
      <?php foreach ($sections as $anchor => [$list, $ic, $label]): ?>
        <a href="#<?= $anchor ?>"><?= icon($ic) ?><?= e($label) ?> <b><?= count($list) ?></b></a>
      <?php endforeach ?>
    </nav>
  <?php endif ?>
</section>

<?php if ($sections === []): ?>
  <p class="empty">עוד לא הוספו חומרים לנושא הזה. כדאי לחזור בקרוב.</p>
<?php endif ?>

<?php if ($games !== []): ?>
<div id="games" class="topic-section">
<?php foreach ($games as $game): ?>
  <section class="game-section" aria-labelledby="game-<?= (int) $game['id'] ?>">
    <div class="game-head">
      <h2 id="game-<?= (int) $game['id'] ?>"><span class="tape-label"><?= icon('game') ?> משחק</span><?= e($game['title']) ?></h2>
      <span class="game-actions">
        <?php if ($decks !== []): ?><a class="btn ghost" href="#decks"><?= icon('slides') ?> המצגות של הנושא</a><?php endif ?>
        <button type="button" data-fullscreen="frame-<?= (int) $game['id'] ?>" hidden><?= icon('expand') ?> מסך מלא</button>
        <a class="btn ghost" href="/game/<?= (int) $game['id'] ?>" target="_blank" rel="noopener">פתיחה בחלון נפרד</a>
      </span>
    </div>
    <?php if (count($game['modules']) > 1): ?>
      <nav class="modules" aria-label="מעבר בין המודולים">
        <span class="hand" aria-hidden="true">בסדרה:</span>
        <?php foreach ($game['modules'] as $index => $module): ?>
          <a href="/topic/<?= (int) $module['id'] ?>"<?= (int) $module['id'] === (int) $topic['id'] ? ' aria-current="page"' : '' ?>><span class="num"><?= $index + 1 ?></span> <?= e($module['name']) ?></a>
        <?php endforeach ?>
      </nav>
    <?php endif ?>
    <div class="game-frame">
      <?php /* The game loads only when a student asks for it: saves phone data and the host's daily hits. Without
               script the button opens the game in its own window. */ ?>
      <div class="game-start c-<?= e($style::color((string) ($topic['color'] ?? ''))) ?>">
        <span class="start-art" aria-hidden="true"><?= icon('game') ?></span>
        <a class="btn play" href="/game/<?= (int) $game['id'] ?>" target="_blank" rel="noopener" data-start="<?= (int) $game['id'] ?>" data-title="<?= e($game['title']) ?>"><?= icon('play') ?> התחלת המשחק</a>
      </div>
    </div>
  </section>
<?php endforeach ?>
</div>
<?php endif ?>

<?php if ($decks !== []): ?>
  <section id="decks" class="topic-section" aria-labelledby="decks-title">
    <h2 class="tape-label" id="decks-title"><?= icon('slides') ?> מצגות</h2>
    <?php foreach ($decks as $item): ?>
      <article class="deck-card">
        <h3><?= e($item['title']) ?></h3>
        <iframe class="deck" src="<?= e($item['deck']->embedUrl()) ?>" title="<?= e($item['title']) ?>" loading="lazy" allowfullscreen></iframe>
        <p><a class="btn ghost" href="<?= e($item['deck']->openUrl()) ?>" target="_blank" rel="noopener"><?= icon('expand') ?> פתיחה במסך מלא</a></p>
      </article>
    <?php endforeach ?>
  </section>
<?php endif ?>

<?php if ($summaries !== []): ?>
  <section id="summaries" class="topic-section" aria-labelledby="summaries-title">
    <h2 class="tape-label" id="summaries-title"><?= icon('summary') ?> סיכומים</h2>
    <ul class="topics">
      <?php foreach ($summaries as $item): ?>
        <li><a class="summary-tile" href="/summary/<?= (int) $item['id'] ?>"><strong><?= text_with_ltr($item['title']) ?></strong><?php if ($item['abstract'] !== ''): ?><small><?= text_with_ltr($item['abstract']) ?></small><?php endif ?></a></li>
      <?php endforeach ?>
    </ul>
  </section>
<?php endif ?>

<?php if ($resources !== []): ?>
  <section id="resources" class="topic-section" aria-labelledby="resources-title">
    <h2 class="tape-label" id="resources-title"><?= icon('link') ?> קישורים וקבצים</h2>
    <ul class="resources">
      <?php foreach ($resources as $item): ?>
        <?php if ($item['type'] === 'link'): ?>
          <li><a href="<?= e($item['data']['url'] ?? '') ?>" target="_blank" rel="noopener noreferrer"><span class="res-ic"><?= icon('link') ?></span><span><?= text_with_ltr($item['title']) ?><span class="sr-only"> (נפתח בחלון חדש)</span><br><small>אתר חיצוני · נפתח בחלון חדש</small></span></a></li>
        <?php elseif (($item['mime'] ?? '') === 'application/pdf'): ?>
          <li><a href="/file/<?= (int) $item['id'] ?>" target="_blank" rel="noopener"><span class="res-ic"><?= icon('file') ?></span><span><?= text_with_ltr($item['title']) ?><br><small>PDF · <?= e(file_size_text((int) $item['size'])) ?></small></span></a></li>
        <?php elseif (($item['mime'] ?? '') !== ''): ?>
          <li class="resource-image"><figure><a href="/file/<?= (int) $item['id'] ?>" target="_blank" rel="noopener"><img src="/file/<?= (int) $item['id'] ?>" alt="<?= e($item['title']) ?>" loading="lazy"></a><figcaption><?= text_with_ltr($item['title']) ?></figcaption></figure></li>
        <?php endif ?>
      <?php endforeach ?>
    </ul>
  </section>
<?php endif ?>
<?php if ($games !== [] || $decks !== []): ?><script src="<?= e(asset('js/topic.js')) ?>" defer></script><?php endif ?>
