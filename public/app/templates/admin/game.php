<p><a href="/admin">חזרה לניהול</a></p>
<h1>הוספת משחק</h1>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endforeach ?>
<form method="post" action="/admin/game" enctype="multipart/form-data" class="card" novalidate>
  <?= $csrf ?>
  <label for="file">קובץ המשחק (HTML, עד 1MB)</label>
  <input id="file" name="file" type="file" accept=".html,.htm,text/html">
  <label for="title">כותרת</label>
  <input id="title" name="title" type="text" maxlength="200" value="<?= e($gameTitle) ?>">
  <label for="topic">נושא</label>
  <select id="topic" name="topic">
    <option value="">בחרו נושא</option>
    <?php foreach ($grades as $grade): ?>
      <optgroup label="<?= e($grade['name']) ?>">
        <?php foreach ($grade['topics'] as $topic): ?>
          <option value="<?= (int) $topic['id'] ?>"<?= (int) $topic['id'] === $topicId ? ' selected' : '' ?>><?= e($topic['name']) ?></option>
        <?php endforeach ?>
      </optgroup>
    <?php endforeach ?>
  </select>
  <details>
    <summary>מתקדם: שיתוף התקדמות בין משחקים</summary>
    <p class="note">משחקים עם אותו שם קבוצה חולקים נקודות ודמות, ומוצגים עם כפתורי מעבר ביניהם. לארבעת משחקי המודולים כתבו <bdi dir="ltr">scouts</bdi>.</p>
    <label for="group">שם הקבוצה (אנגלית, לא חובה)</label>
    <input id="group" name="group" type="text" dir="ltr" maxlength="40" value="<?= e($group) ?>">
  </details>
  <p class="note">המשחק נשמר כטיוטה. אחרי ההעלאה פותחים "תצוגה מקדימה" ורק אז מפרסמים. המשחק רץ במסגרת סגורה: הוא לא יכול לטעון דבר מהאינטרנט או לגשת לאתר.</p>
  <button type="submit">העלאה</button>
</form>
