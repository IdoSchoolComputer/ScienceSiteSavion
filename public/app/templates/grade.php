<nav class="crumbs" aria-label="מיקום באתר"><a href="/">דף הבית</a></nav>
<h1 class="page-title"><?= e($grade['name']) ?></h1>
<?php if ($grade['topics'] === []): ?>
  <p class="empty">עדיין אין כאן נושאים. כדאי לחזור בקרוב.</p>
<?php else: ?>
  <ul class="tiles">
    <?php foreach ($grade['topics'] as $topic): ?>
      <li><a class="tile" href="/topic/<?= (int) $topic['id'] ?>"><span class="icon" aria-hidden="true">🔬</span><?= e($topic['name']) ?></a></li>
    <?php endforeach ?>
  </ul>
<?php endif ?>
