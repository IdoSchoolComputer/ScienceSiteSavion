<?php require __DIR__ . '/_nav.php' ?>
<h1>קישור או קובץ</h1>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endforeach ?>
<form method="post" action="/admin/link" enctype="multipart/form-data" class="card" novalidate>
  <?= $csrf ?>
  <label for="title">כותרת</label>
  <input id="title" name="title" type="text" maxlength="200" value="<?= e($linkTitle) ?>">
  <?php require __DIR__ . '/_topic_select.php' ?>
  <label for="url">קישור לאתר (מתחיל ב-https://)</label>
  <input id="url" name="url" type="url" dir="ltr" value="<?= e($url) ?>">
  <p class="or">או</p>
  <?php $fileLabel = 'קובץ: תמונה (JPG, PNG, WEBP, GIF) או PDF, עד ' . $maxText; $accept = '.jpg,.jpeg,.png,.webp,.gif,.pdf,image/jpeg,image/png,image/webp,image/gif,application/pdf'; require __DIR__ . '/_file_input.php' ?>
  <p class="hint">אם הייתה שגיאה, צריך לבחור את הקובץ שוב.</p>
  <button type="submit" name="action" value="publish">הוספה לאתר</button>
  <button type="submit" name="action" value="draft" class="secondary">שמירה כטיוטה</button>
</form>
