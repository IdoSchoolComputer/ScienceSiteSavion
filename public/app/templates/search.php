<h1 class="page-title">חיפוש</h1>
<?php require __DIR__ . '/_search_form.php' ?>
<?php if ($query === ''): ?>
  <p class="hint">כתבו מילה אחת או יותר, למשל "תא" או "מעגל חשמלי".</p>
<?php elseif ($results['topics'] === [] && $results['items'] === []): ?>
  <p class="empty">לא נמצא דבר עבור "<?= e($query) ?>". נסו מילה אחרת או קצרה יותר.</p>
<?php else: ?>
  <?php if ($results['topics'] !== []): ?>
    <h2>נושאים</h2>
    <ul class="tiles">
      <?php foreach ($results['topics'] as $topic): ?>
        <li><a class="tile" href="/topic/<?= (int) $topic['id'] ?>"><span class="icon" aria-hidden="true">🔬</span><span><?= e($topic['name']) ?><br><small><?= e($topic['grade_name']) ?></small></span></a></li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
  <?php if ($results['items'] !== []): ?>
    <h2>חומרים</h2>
    <?php $listItems = $results['items']; require __DIR__ . '/_item_list.php' ?>
  <?php endif ?>
<?php endif ?>
