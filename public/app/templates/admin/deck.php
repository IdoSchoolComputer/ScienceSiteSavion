<p><a href="/admin">חזרה לניהול</a></p>
<h1>הוספת מצגת</h1>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endforeach ?>
<form method="post" action="/admin/deck" class="card" novalidate>
  <?= $csrf ?>
  <label for="link">קישור למצגת ב-Google</label>
  <input id="link" name="link" type="url" dir="ltr" value="<?= e($link) ?>">
  <label for="title">כותרת</label>
  <input id="title" name="title" type="text" maxlength="200" value="<?= e($deckTitle) ?>">
  <?php require __DIR__ . '/_topic_select.php' ?>

  <?php if ($preview): ?>
    <h2>כך התלמידים יראו את המצגת</h2>
    <h3><?= e($deckTitle) ?></h3>
    <iframe class="deck" src="<?= e($preview->embedUrl()) ?>" title="<?= e($deckTitle) ?>" allowfullscreen></iframe>
    <p class="note">בדקו את הקישור בחלון פרטי. אם התלמידים לא רואים את המצגת: ב-Google לוחצים על "שיתוף", בוחרים "כל מי שקיבל את הקישור" והרשאת "צופה".</p>
    <button type="submit" name="action" value="publish">פרסום</button>
    <button type="submit" name="action" value="draft" class="secondary">שמירה כטיוטה</button>
    <button type="submit" name="action" value="preview" class="secondary">עדכון התצוגה</button>
  <?php else: ?>
    <button type="submit" name="action" value="preview">תצוגה מקדימה</button>
  <?php endif ?>
</form>
