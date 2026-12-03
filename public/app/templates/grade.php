<nav class="crumbs" aria-label="מיקום באתר"><a href="/">דף הבית</a></nav>
<h1 class="tape-label"><?= e($grade['name']) ?></h1>
<?php if ($grade['topics'] === []): ?>
  <p class="empty">עדיין אין כאן נושאים. כדאי לחזור בקרוב.</p>
<?php else: ?>
  <ul class="topics">
    <?php foreach ($grade['topics'] as $topic): ?><?php require __DIR__ . '/_topic_sticker.php' ?><?php endforeach ?>
  </ul>
<?php endif ?>
