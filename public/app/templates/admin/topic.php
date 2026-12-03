<p><a href="/admin">חזרה לניהול</a></p>
<h1>נושא חדש</h1>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endforeach ?>
<form method="post" action="/admin/topic" class="card" novalidate>
  <?= $csrf ?>
  <label for="grade">כיתה</label>
  <select id="grade" name="grade">
    <?php foreach ($grades as $grade): ?>
      <option value="<?= (int) $grade['id'] ?>"<?= (int) $grade['id'] === $gradeId ? ' selected' : '' ?>><?= e($grade['name']) ?></option>
    <?php endforeach ?>
  </select>
  <label for="name">שם הנושא</label>
  <input id="name" name="name" type="text" maxlength="150" value="<?= e($name) ?>">
  <?php $styleIcon = $icon; $styleColor = $color; $styleAuto = true; require __DIR__ . '/_topic_style.php' ?>
  <p class="hint">אפשר לשנות את הצבע והסמל בכל רגע ב"כיתות ונושאים".</p>
  <button type="submit">הוספת הנושא</button>
</form>
