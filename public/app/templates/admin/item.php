<?php require __DIR__ . '/_nav.php' ?>
<h1>עריכה: <?= e($item['title']) ?></h1>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endforeach ?>

<?php if ($conflict): ?>
  <div class="error" role="alert">
    <p>מישהו אחר שמר שינויים בפריט הזה בזמן שעבדתם עליו. השינויים שלכם עוד לא נשמרו.</p>
    <?php if ($saved === null): ?>
      <p>בינתיים הפריט הועבר לסל המחזור. אפשר לשחזר אותו מ"סל המחזור".</p>
    <?php else: ?>
      <p>הגרסה השמורה עכשיו: <strong><?= e($saved['title']) ?></strong></p>
      <p>בדקו את הגרסה השמורה לפני שאתם מחליטים. "שמירה בכל זאת" תחליף אותה בשינויים שלכם.</p>
    <?php endif ?>
    <?php if ($fileLost): ?><p>את קובץ המשחק החדש צריך לבחור שוב.</p><?php endif ?>
    <p><a href="/admin/item?id=<?= (int) $item['id'] ?>">ביטול השינויים שלי ופתיחת הגרסה השמורה</a></p>
  </div>
<?php endif ?>

<form method="post" action="/admin/item" class="card"<?= $item['type'] === 'game' ? ' enctype="multipart/form-data"' : '' ?> novalidate>
  <?= $csrf ?>
  <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
  <input type="hidden" name="version" value="<?= (int) ($conflict && $saved !== null ? $saved['version'] : $form['version']) ?>">
  <label for="title">כותרת</label>
  <input id="title" name="title" type="text" maxlength="200" value="<?= e($form['title']) ?>">
  <?php $topicId = $form['topic']; require __DIR__ . '/_topic_select.php' ?>
  <?php if ($item['type'] === 'deck'): ?>
    <label for="link">קישור למצגת ב-Google</label>
    <input id="link" name="link" type="url" dir="ltr" value="<?= e($form['link']) ?>">
    <h2>המצגת השמורה</h2>
    <iframe class="deck" src="<?= e($item['deck']->embedUrl()) ?>" title="<?= e($item['title']) ?>" loading="lazy" allowfullscreen></iframe>
  <?php elseif ($item['type'] === 'link'): ?>
    <label for="link">קישור (מתחיל ב-https://)</label>
    <input id="link" name="link" type="url" dir="ltr" value="<?= e($form['link']) ?>">
  <?php elseif ($item['type'] === 'file'): ?>
    <p><a href="/file/<?= (int) $item['id'] ?>" target="_blank" rel="noopener">פתיחת הקובץ</a></p>
    <p class="hint">כדי להחליף את הקובץ, הוסיפו אותו מחדש מ"קישור או קובץ" והעבירו את הישן לסל המחזור.</p>
  <?php elseif ($item['type'] === 'game'): ?>
    <label for="group">קבוצת התקדמות (אנגלית, לא חובה)</label>
    <input id="group" name="group" type="text" dir="ltr" maxlength="40" value="<?= e($form['group']) ?>">
    <p><a href="/game/<?= (int) $item['id'] ?>" target="_blank" rel="noopener">תצוגה מקדימה של המשחק</a></p>
    <?php $fileLabel = 'החלפת קובץ המשחק (HTML, עד 1MB, לא חובה)'; $accept = '.html,.htm,text/html'; require __DIR__ . '/_file_input.php' ?>
    <p class="hint">קובץ חדש מחליף את המשחק באותו מקום, עם אותה כותרת וקבוצת התקדמות<?= $item['status'] === 'published' && !$item['hidden'] ? '. המשחק מפורסם, כך שהתלמידים יראו את הגרסה החדשה מיד אחרי השמירה' : '' ?>. ההתקדמות שתלמידים שמרו נשארת.</p>
  <?php endif ?>
  <button type="submit"><?= $conflict ? 'שמירה בכל זאת' : 'שמירה' ?></button>
  <a class="btn ghost" href="/admin#item-<?= (int) $item['id'] ?>">ביטול</a>
</form>
