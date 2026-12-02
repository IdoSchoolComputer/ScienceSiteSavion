<p><a href="/admin">חזרה לניהול</a></p>
<h1>הוספת משחק</h1>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endforeach ?>

<details class="card"<?= $errors === [] ? ' open' : '' ?>>
  <summary>אין לכם עדיין משחק? יוצרים אותו עם Gemini</summary>
  <form method="get" action="/admin/game" data-autosubmit>
    <?php $topicSelect = $topicId; $topicId = $promptTopicId ?>
    <label for="prompt_topic">נושא המשחק</label>
    <select id="prompt_topic" name="prompt_topic">
      <?php foreach ($grades as $grade): ?>
        <optgroup label="<?= e($grade['name']) ?>">
          <?php foreach ($grade['topics'] as $topic): ?>
            <option value="<?= (int) $topic['id'] ?>"<?= (int) $topic['id'] === $topicId ? ' selected' : '' ?>><?= e($topic['name']) ?></option>
          <?php endforeach ?>
        </optgroup>
      <?php endforeach ?>
    </select>
    <?php $topicId = $topicSelect ?>
    <button type="submit" class="secondary small js-hide">עדכון ההנחיה</button>
  </form>
  <?php $promptId = 'game-prompt'; require __DIR__ . '/_prompt.php' ?>
  <ol class="hint">
    <li>מדביקים את ההנחיה ב-Gemini, מוסיפים את חומר השיעור ושולחים.</li>
    <li>שומרים את הקובץ ש-Gemini מחזיר (game.html). אם קיבלתם קוד ולא קובץ: ב-Gemini בוחרים "ייצוא" או מבקשים "תן לי את זה כקובץ להורדה".</li>
    <li>מעלים את הקובץ כאן למטה, פותחים "תצוגה מקדימה", משחקים קצת ובודקים שהעובדות נכונות.</li>
  </ol>
</details>
<form method="post" action="/admin/game" enctype="multipart/form-data" class="card" novalidate>
  <?= $csrf ?>
  <label for="file">קובץ המשחק (HTML, עד 1MB)</label>
  <input id="file" name="file" type="file" accept=".html,.htm,text/html">
  <label for="title">כותרת</label>
  <input id="title" name="title" type="text" maxlength="200" value="<?= e($gameTitle) ?>">
  <?php require __DIR__ . '/_topic_select.php' ?>
  <details>
    <summary>מתקדם: שיתוף התקדמות בין משחקים</summary>
    <p class="note">משחקים עם אותו שם קבוצה חולקים נקודות ודמות, ומוצגים עם כפתורי מעבר ביניהם. לארבעת משחקי המודולים כתבו <bdi dir="ltr">scouts</bdi>.</p>
    <label for="group">שם הקבוצה (אנגלית, לא חובה)</label>
    <input id="group" name="group" type="text" dir="ltr" maxlength="40" value="<?= e($group) ?>">
  </details>
  <p class="note">המשחק נשמר כטיוטה. אחרי ההעלאה פותחים "תצוגה מקדימה" ורק אז מפרסמים. המשחק רץ במסגרת סגורה: הוא לא יכול לטעון דבר מהאינטרנט או לגשת לאתר.</p>
  <button type="submit">העלאה</button>
</form>
