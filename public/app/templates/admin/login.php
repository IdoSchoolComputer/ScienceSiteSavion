<h1>כניסת מורים</h1>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="/admin/login" class="card" novalidate>
  <?= $csrf ?>
  <label for="password">סיסמה</label>
  <input id="password" name="password" type="password" dir="ltr" autocomplete="current-password">
  <button type="submit">כניסה</button>
</form>
