<?php if ($logo = logo_asset()): ?><img class="form-logo" src="<?= e(asset($logo)) ?>" alt="סמל חט״ב סביון" width="170" height="150"><?php endif ?>
<h1>כניסת מורים</h1>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="/admin/login" class="card" novalidate>
  <?= $csrf ?>
  <label for="password">סיסמה</label>
  <input id="password" name="password" type="password" dir="ltr" autocomplete="current-password">
  <button type="submit">כניסה</button>
</form>
