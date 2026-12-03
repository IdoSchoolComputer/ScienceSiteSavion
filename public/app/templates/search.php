<h1 class="tape-label">חיפוש</h1>
<?php require __DIR__ . '/_search_form.php' ?>
<?php if ($query === ''): ?>
  <p class="hint">כתבו מילה אחת או יותר, למשל "תא" או "מעגל חשמלי".</p>
<?php elseif ($results['topics'] === [] && $results['items'] === []): ?>
  <p class="empty">לא נמצא דבר עבור "<?= e($query) ?>". נסו מילה אחרת או קצרה יותר.</p>
<?php else: ?>
  <?php if ($results['topics'] !== []): ?>
    <h2 class="tape-label">נושאים</h2>
    <ul class="topics">
      <?php foreach ($results['topics'] as $topic): ?><?php require __DIR__ . '/_topic_sticker.php' ?><?php endforeach ?>
    </ul>
  <?php endif ?>
  <?php if ($results['items'] !== []): ?>
    <h2 class="tape-label">חומרים</h2>
    <?php $listItems = $results['items']; require __DIR__ . '/_item_list.php' ?>
  <?php endif ?>
<?php endif ?>
