<?php foreach ($flash as $message): ?><p class="note" role="status"><?= e($message) ?></p><?php endforeach ?>
<h1>מה תרצו להוסיף?</h1>
<ul class="tiles">
  <li><a class="tile" href="/admin/deck">מצגת</a></li>
  <li><a class="tile" href="/admin/game">משחק</a></li>
  <li><a class="tile" href="/admin/topic">נושא חדש</a></li>
</ul>

<h2>התוכן באתר</h2>
<?php foreach ($items as $item): ?>
  <article class="card row">
    <div>
      <strong><?= $item['type'] === 'game' ? '🎮 ' : '📑 ' ?><?= e($item['title']) ?></strong><br>
      <small><?= e($item['grade_name']) ?> · <?= e($item['topic_name']) ?><?= $item['status'] === 'draft' ? ' · טיוטה' : '' ?></small>
    </div>
    <?php if ($item['type'] === 'game'): ?>
      <a class="btn ghost" href="/game/<?= (int) $item['id'] ?>" target="_blank" rel="noopener">תצוגה מקדימה</a>
    <?php endif ?>
    <?php if ($item['status'] === 'draft'): ?>
      <form method="post" action="/admin/item/publish">
        <?= $csrf ?><input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
        <button type="submit">פרסום</button>
      </form>
    <?php endif ?>
    <details>
      <summary>הסרה</summary>
      <form method="post" action="/admin/item/delete">
        <?= $csrf ?><input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
        <button type="submit" class="danger">כן, להסיר מהאתר</button>
      </form>
    </details>
  </article>
<?php endforeach ?>

<form method="post" action="/admin/logout">
  <?= $csrf ?>
  <button type="submit" class="secondary">יציאה</button>
</form>
