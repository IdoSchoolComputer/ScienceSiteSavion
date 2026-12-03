<nav class="crumbs" aria-label="מיקום באתר"><a href="/">דף הבית</a> <span aria-hidden="true">‹</span> <?= e($summary['grade_name']) ?> <span aria-hidden="true">‹</span> <a href="/topic/<?= (int) $summary['topic_id'] ?>"><?= e($summary['topic_name']) ?></a></nav>
<p class="tape-label"><?= icon('summary') ?> סיכום</p>
<article class="summary">
  <h1 class="page-title"><?= text_with_ltr($summary['title']) ?></h1>
  <?php require __DIR__ . '/_summary_body.php' ?>
</article>
<p><a class="btn ghost" href="/topic/<?= (int) $summary['topic_id'] ?>">חזרה לנושא</a></p>
