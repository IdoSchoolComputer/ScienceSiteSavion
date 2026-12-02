<nav class="crumbs" aria-label="מיקום באתר"><a href="/">דף הבית</a> <span aria-hidden="true">›</span> <a href="/grade/<?= (int) $topic['grade_id'] ?>"><?= e($topic['grade_name']) ?></a></nav>
<h1 class="page-title"><?= e($topic['name']) ?></h1>
<?php if ($games === [] && $decks === [] && $summaries === [] && $resources === []): ?>
  <p class="empty">עוד לא הוספו חומרים לנושא הזה. כדאי לחזור בקרוב.</p>
<?php endif ?>

<?php foreach ($games as $game): ?>
  <section class="game-section" aria-labelledby="game-<?= (int) $game['id'] ?>">
    <div class="game-head">
      <h2 id="game-<?= (int) $game['id'] ?>">🎮 <?= e($game['title']) ?></h2>
      <span class="game-actions">
        <?php if ($decks !== []): ?><a class="btn" href="#decks">📑 המצגות של הנושא</a><?php endif ?>
        <button type="button" class="btn" data-fullscreen="frame-<?= (int) $game['id'] ?>" hidden>⛶ מסך מלא</button>
        <a class="btn ghost" href="/game/<?= (int) $game['id'] ?>" target="_blank" rel="noopener">פתיחה בחלון נפרד</a>
      </span>
    </div>
    <?php if (count($game['modules']) > 1): ?>
      <nav class="modules" aria-label="מעבר בין המודולים">
        <?php foreach ($game['modules'] as $index => $module): ?>
          <a href="/topic/<?= (int) $module['id'] ?>"<?= (int) $module['id'] === (int) $topic['id'] ? ' aria-current="page"' : '' ?>><span class="num"><?= $index + 1 ?></span> <?= e($module['name']) ?></a>
        <?php endforeach ?>
      </nav>
    <?php endif ?>
    <iframe class="game" id="frame-<?= (int) $game['id'] ?>" src="/game/<?= (int) $game['id'] ?>" title="<?= e($game['title']) ?>" loading="lazy" allow="fullscreen" allowfullscreen></iframe>
  </section>
<?php endforeach ?>

<?php if ($summaries !== []): ?>
  <section id="summaries" aria-labelledby="summaries-title">
    <h2 id="summaries-title">📝 סיכומים</h2>
    <ul class="tiles">
      <?php foreach ($summaries as $item): ?>
        <li><a class="tile summary-tile" href="/summary/<?= (int) $item['id'] ?>"><span><strong><?= text_with_ltr($item['title']) ?></strong><?php if ($item['abstract'] !== ''): ?><small><?= text_with_ltr($item['abstract']) ?></small><?php endif ?></span></a></li>
      <?php endforeach ?>
    </ul>
  </section>
<?php endif ?>

<?php if ($decks !== []): ?>
  <section id="decks" aria-labelledby="decks-title">
    <h2 id="decks-title">📑 מצגות</h2>
    <?php foreach ($decks as $item): ?>
      <article class="card">
        <h3><?= e($item['title']) ?></h3>
        <iframe class="deck" src="<?= e($item['deck']->embedUrl()) ?>" title="<?= e($item['title']) ?>" loading="lazy" allowfullscreen></iframe>
        <p><a href="<?= e($item['deck']->openUrl()) ?>" target="_blank" rel="noopener">פתיחה במסך מלא</a></p>
      </article>
    <?php endforeach ?>
  </section>
<?php endif ?>
<?php if ($resources !== []): ?>
  <section id="resources" aria-labelledby="resources-title">
    <h2 id="resources-title">🔗 קישורים וקבצים</h2>
    <ul class="resources">
      <?php foreach ($resources as $item): ?>
        <?php if ($item['type'] === 'link'): ?>
          <li><a href="<?= e($item['data']['url'] ?? '') ?>" target="_blank" rel="noopener noreferrer"><span aria-hidden="true">🔗</span> <?= text_with_ltr($item['title']) ?><span class="sr-only"> (נפתח בחלון חדש)</span></a></li>
        <?php elseif (($item['mime'] ?? '') === 'application/pdf'): ?>
          <li><a href="/file/<?= (int) $item['id'] ?>" target="_blank" rel="noopener"><span aria-hidden="true">📄</span> <?= text_with_ltr($item['title']) ?> <small>(PDF, <?= e(file_size_text((int) $item['size'])) ?>)</small></a></li>
        <?php elseif (($item['mime'] ?? '') !== ''): ?>
          <li class="resource-image"><figure><a href="/file/<?= (int) $item['id'] ?>" target="_blank" rel="noopener"><img src="/file/<?= (int) $item['id'] ?>" alt="<?= e($item['title']) ?>" loading="lazy"></a><figcaption><?= text_with_ltr($item['title']) ?></figcaption></figure></li>
        <?php endif ?>
      <?php endforeach ?>
    </ul>
  </section>
<?php endif ?>
<?php if ($games !== []): ?><script src="<?= e(asset('js/topic.js')) ?>" defer></script><?php endif ?>
