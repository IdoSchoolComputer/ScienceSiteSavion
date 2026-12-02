<?php $active = 'bin'; require __DIR__ . '/_nav.php' ?>
<h1>סל המחזור</h1>
<p class="hint">מה שהוסר מהאתר נשמר כאן ואפשר להחזיר אותו בלחיצה. תלמידים לא רואים את מה שבסל.</p>
<?php $types = ['deck' => '📑 מצגת', 'game' => '🎮 משחק', 'summary' => '📝 סיכום', 'link' => '🔗 קישור', 'file' => '📎 קובץ'] ?>
<?php if ($bin['grades'] === [] && $bin['topics'] === [] && $bin['items'] === []): ?>
  <p class="empty">סל המחזור ריק.</p>
<?php endif ?>
<?php $action = 'restore'; $label = 'שחזור'; unset($class, $aria) ?>

<?php if ($bin['grades'] !== []): ?>
  <h2>כיתות</h2>
  <?php foreach ($bin['grades'] as $row): ?>
    <article class="card item-row">
      <div class="item-info"><strong><?= e($row['name']) ?></strong><small>הוסרה ב-<?= e(hebrew_date((string) $row['deleted_at'])) ?></small></div>
      <?php $kind = 'grade'; $id = (int) $row['id']; require __DIR__ . '/_action.php' ?>
    </article>
  <?php endforeach ?>
<?php endif ?>

<?php if ($bin['topics'] !== []): ?>
  <h2>נושאים</h2>
  <?php foreach ($bin['topics'] as $row): ?>
    <article class="card item-row">
      <div class="item-info">
        <strong><?= e($row['name']) ?></strong>
        <small><?= e($row['grade_name']) ?> · הוסר ב-<?= e(hebrew_date((string) $row['deleted_at'])) ?></small>
        <?php if ($row['parent_deleted']): ?><small class="warn">הכיתה שלו נמצאת גם היא בסל. שחזרו גם אותה כדי שהנושא יופיע.</small><?php endif ?>
      </div>
      <?php $kind = 'topic'; $id = (int) $row['id']; require __DIR__ . '/_action.php' ?>
    </article>
  <?php endforeach ?>
<?php endif ?>

<?php if ($bin['items'] !== []): ?>
  <h2>חומרים</h2>
  <?php foreach ($bin['items'] as $row): ?>
    <article class="card item-row">
      <div class="item-info">
        <strong><?= e($row['title']) ?></strong>
        <small><?= e($types[$row['type']] ?? '') ?> · <?= e($row['grade_name']) ?> · <?= e($row['topic_name']) ?> · הוסר ב-<?= e(hebrew_date((string) $row['deleted_at'])) ?></small>
        <?php if ($row['parent_deleted']): ?><small class="warn">הנושא או הכיתה שלו נמצאים גם הם בסל. שחזרו גם אותם כדי שהפריט יופיע.</small><?php endif ?>
      </div>
      <?php $kind = 'item'; $id = (int) $row['id']; require __DIR__ . '/_action.php' ?>
    </article>
  <?php endforeach ?>
<?php endif ?>
