<?php if ($logo = logo_asset()): ?><img class="form-logo" src="<?= e(asset($logo)) ?>" alt="סמל חט״ב סביון" width="170" height="150"><?php endif ?>
<h1>הגדרה ראשונה</h1>
<p>בחרו את הסיסמה המשותפת למורים. נדרש מפתח ההתקנה מקובץ ההגדרות.</p>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="/admin/setup" class="card" novalidate>
  <?= $csrf ?>
  <label for="setup_key">מפתח התקנה</label>
  <input id="setup_key" name="setup_key" type="password" dir="ltr" autocomplete="off">
  <label for="password">סיסמה חדשה (לפחות 8 תווים)</label>
  <input id="password" name="password" type="password" dir="ltr" autocomplete="new-password">
  <label for="confirm">הקלידו שוב את הסיסמה</label>
  <input id="confirm" name="confirm" type="password" dir="ltr" autocomplete="new-password">
  <button type="submit">שמירת הסיסמה</button>
</form>
