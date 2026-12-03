<?php $active = 'start'; require __DIR__ . '/_nav.php' ?>
<h1>מה תרצו להוסיף?</h1>
<ul class="tiles">
  <li><a class="tile" href="/admin/deck"><span class="icon"><?= icon('slides') ?></span>מצגת</a></li>
  <li><a class="tile" href="/admin/summary"><span class="icon"><?= icon('summary') ?></span>סיכום</a></li>
  <li><a class="tile" href="/admin/game"><span class="icon"><?= icon('game') ?></span>משחק</a></li>
  <li><a class="tile" href="/admin/link"><span class="icon"><?= icon('link') ?></span>קישור או קובץ</a></li>
  <li><a class="tile" href="/admin/topic"><span class="icon"><?= icon('folder') ?></span>נושא חדש</a></li>
</ul>

<h2>התוכן באתר</h2>
<p class="hint">החצים משנים את הסדר שבו התלמידים רואים את החומרים בנושא. "הסתרה" מעלימה מהתלמידים בלי למחוק.</p>
<?php foreach ($tree as $grade): ?>
  <section class="admin-grade">
    <h3><?= e($grade['name']) ?><?= $grade['hidden'] ? ' <span class="tag">מוסתרת</span>' : '' ?></h3>
    <?php foreach ($grade['topics'] as $topic): ?>
      <div class="admin-topic c-<?= e(\App\Content\TopicStyle::color((string) $topic['color'])) ?>">
        <h4><?= icon(\App\Content\TopicStyle::icon((string) $topic['icon'])) ?><?= e($topic['name']) ?><?= $topic['hidden'] ? ' <span class="tag">מוסתר</span>' : '' ?></h4>
        <?php if ($topic['items'] === []): ?><p class="hint">אין עדיין חומרים בנושא הזה.</p><?php endif ?>
        <?php $count = count($topic['items']) ?>
        <?php foreach ($topic['items'] as $index => $item): ?>
          <?php $kind = 'item'; $id = (int) $item['id'] ?>
          <article class="card item-row" id="item-<?= $id ?>">
            <div class="item-info">
              <strong><?= e($item['title']) ?></strong>
              <small><?= icon(item_icon($item['type'])) ?><?= e(item_type($item['type'])) ?>
                <?php if ($item['status'] === 'draft'): ?><span class="tag">טיוטה</span><?php endif ?>
                <?php if ($item['hidden']): ?><span class="tag">מוסתר</span><?php endif ?>
              </small>
            </div>
            <div class="item-actions">
              <?php if ($index > 0): ?><?php $action = 'up'; $label = '▲'; $aria = 'הזזה למעלה: ' . $item['title']; $class = 'secondary'; require __DIR__ . '/_action.php' ?><?php endif ?>
              <?php if ($index < $count - 1): ?><?php $action = 'down'; $label = '▼'; $aria = 'הזזה למטה: ' . $item['title']; $class = 'secondary'; require __DIR__ . '/_action.php' ?><?php endif ?>
              <?php unset($aria) ?>
              <a class="btn ghost small" href="/admin/item?id=<?= $id ?>">עריכה</a>
              <?php if ($item['type'] === 'game'): ?><a class="btn ghost small" href="/game/<?= $id ?>" target="_blank" rel="noopener">תצוגה מקדימה</a><?php endif ?>
              <?php if ($item['type'] === 'file'): ?><a class="btn ghost small" href="/file/<?= $id ?>" target="_blank" rel="noopener">פתיחה</a><?php endif ?>
              <?php if ($item['status'] === 'draft'): ?><?php $action = 'publish'; $label = 'פרסום'; unset($class); require __DIR__ . '/_action.php' ?><?php endif ?>
              <?php $action = $item['hidden'] ? 'show' : 'hide'; $label = $item['hidden'] ? 'הצגה' : 'הסתרה'; $class = 'secondary'; require __DIR__ . '/_action.php' ?>
              <?php $action = 'duplicate'; $label = 'שכפול'; require __DIR__ . '/_action.php' ?>
              <details class="confirm">
                <summary>הסרה</summary>
                <?php $action = 'delete'; $label = 'כן, להעביר לסל המחזור'; $class = 'danger'; require __DIR__ . '/_action.php' ?>
              </details>
            </div>
          </article>
        <?php endforeach ?>
      </div>
    <?php endforeach ?>
  </section>
<?php endforeach ?>

<section class="card" id="samples" aria-labelledby="samples-title">
  <h2 id="samples-title">דוגמאות לניסיון</h2>
  <?php if (($samples ?? []) === []): ?>
    <p class="hint">משחק קטן וסיכום קצר, מסומנים "דוגמה", כדי לראות איך הם נראים לתלמידים. הם נוספים כטיוטות לנושא האחרון שעבדתם עליו, ונמחקים יחד בלחיצה אחת.</p>
    <form method="post" action="/admin/samples/add" class="inline"><?= $csrf ?><button type="submit" class="secondary">הוספת דוגמאות</button></form>
  <?php else: ?>
    <p class="hint">יש באתר <?= count($samples) ?> פריטים לדוגמה (המסומנים "דוגמה:" ברשימה למעלה).</p>
    <form method="post" action="/admin/samples/remove" class="inline"><?= $csrf ?><button type="submit" class="danger">מחיקת כל הדוגמאות</button></form>
  <?php endif ?>
</section>

<div class="save-row">
  <a class="btn ghost" href="/admin/password">החלפת סיסמה</a>
  <a class="btn ghost" href="/admin/check">בדיקת השרת</a>
  <form method="post" action="/admin/logout" class="inline">
    <?= $csrf ?>
    <button type="submit" class="secondary">יציאה</button>
  </form>
</div>
