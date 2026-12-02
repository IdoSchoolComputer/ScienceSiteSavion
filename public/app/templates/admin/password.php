<?php require __DIR__ . '/_nav.php' ?>
<h1>החלפת סיסמה</h1>
<p class="hint">כל המורים משתמשים באותה סיסמה. אחרי ההחלפה, מי שמחובר במכשיר אחר יצטרך להיכנס מחדש. ספרו למורים האחרים את הסיסמה החדשה בעל פה או בהודעה פרטית, לא בקבוצה עם תלמידים.</p>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="/admin/password" class="card" novalidate>
  <?= $csrf ?>
  <label for="current">הסיסמה הנוכחית</label>
  <input id="current" name="current" type="password" dir="ltr" autocomplete="current-password">
  <label for="password">סיסמה חדשה (לפחות 8 תווים)</label>
  <input id="password" name="password" type="password" dir="ltr" autocomplete="new-password">
  <label for="confirm">הסיסמה החדשה שוב</label>
  <input id="confirm" name="confirm" type="password" dir="ltr" autocomplete="new-password">
  <button type="submit">החלפת הסיסמה</button>
</form>
