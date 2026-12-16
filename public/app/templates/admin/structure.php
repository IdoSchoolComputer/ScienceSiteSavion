<?php $active = 'structure'; require __DIR__ . '/_nav.php' ?>
<h1>כיתות ונושאים</h1>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endforeach ?>
<p class="hint">כל שינוי כאן מופיע מיד בתפריטים של האתר. הסתרה מעלימה מהתלמידים בלי למחוק; הסרה מעבירה לסל המחזור יחד עם כל מה שבפנים.</p>

<?php $gradeCount = count($tree) ?>
<?php foreach ($tree as $gIndex => $grade): ?>
  <section class="card admin-grade">
    <?php $kind = 'grade'; $id = (int) $grade['id'] ?>
    <form method="post" action="/admin/grade" class="rename">
      <?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= (int) $grade['version'] ?>">
      <label for="grade-<?= $id ?>">שם הכיתה<?= $grade['hidden'] ? ' <span class="tag">מוסתרת</span>' : '' ?></label>
      <span class="rename-row"><input id="grade-<?= $id ?>" name="name" type="text" maxlength="100" value="<?= e($grade['name']) ?>"><button type="submit" class="small">שמירת השם</button></span>
    </form>
    <div class="item-actions">
      <?php if ($gIndex > 0): ?><?php $action = 'up'; $label = '▲'; $aria = 'הזזה למעלה: ' . $grade['name']; $class = 'secondary'; require __DIR__ . '/_action.php' ?><?php endif ?>
      <?php if ($gIndex < $gradeCount - 1): ?><?php $action = 'down'; $label = '▼'; $aria = 'הזזה למטה: ' . $grade['name']; $class = 'secondary'; require __DIR__ . '/_action.php' ?><?php endif ?>
      <?php unset($aria) ?>
      <?php $action = $grade['hidden'] ? 'show' : 'hide'; $label = $grade['hidden'] ? 'הצגה' : 'הסתרה'; $class = 'secondary'; require __DIR__ . '/_action.php' ?>
      <details class="confirm">
        <summary>הסרה</summary>
        <p>הכיתה וכל הנושאים שלה יעברו לסל המחזור.</p>
        <?php $action = 'delete'; $label = 'כן, להעביר לסל המחזור'; $class = 'danger'; require __DIR__ . '/_action.php' ?>
      </details>
    </div>

    <h2 class="admin-sub">נושאים ב<?= e($grade['name']) ?></h2>
    <?php if ($grade['topics'] === []): ?><p class="hint">אין עדיין נושאים בכיתה הזו.</p><?php endif ?>
    <?php $topicCount = count($grade['topics']) ?>
    <?php foreach ($grade['topics'] as $tIndex => $topic): ?>
      <?php $kind = 'topic'; $id = (int) $topic['id'] ?>
      <div class="admin-topic c-<?= e(\App\Content\TopicStyle::color((string) $topic['color'])) ?>">
        <form method="post" action="/admin/topic/edit" class="rename">
          <?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="version" value="<?= (int) $topic['version'] ?>">
          <label for="topic-<?= $id ?>">שם הנושא<?= $topic['hidden'] ? ' <span class="tag">מוסתר</span>' : '' ?></label>
          <input id="topic-<?= $id ?>" name="name" type="text" maxlength="150" value="<?= e($topic['name']) ?>">
          <details class="style-details">
            <summary><?= icon(\App\Content\TopicStyle::icon((string) $topic['icon'])) ?> צבע וסמל</summary>
            <?php $styleIcon = (string) $topic['icon']; $styleColor = (string) $topic['color']; $styleAuto = false; require __DIR__ . '/_topic_style.php' ?>
          </details>
          <label for="topic-grade-<?= $id ?>">כיתה</label>
          <span class="rename-row">
            <select id="topic-grade-<?= $id ?>" name="grade">
              <?php foreach ($tree as $option): ?>
                <option value="<?= (int) $option['id'] ?>"<?= $option['id'] === $grade['id'] ? ' selected' : '' ?>><?= e($option['name']) ?></option>
              <?php endforeach ?>
            </select>
            <button type="submit" class="small">שמירה</button>
          </span>
        </form>
        <div class="item-actions">
          <?php if ($tIndex > 0): ?><?php $action = 'up'; $label = '▲'; $aria = 'הזזה למעלה: ' . $topic['name']; $class = 'secondary'; require __DIR__ . '/_action.php' ?><?php endif ?>
          <?php if ($tIndex < $topicCount - 1): ?><?php $action = 'down'; $label = '▼'; $aria = 'הזזה למטה: ' . $topic['name']; $class = 'secondary'; require __DIR__ . '/_action.php' ?><?php endif ?>
          <?php unset($aria) ?>
          <?php $action = 'weekly'; $label = (int) $weeklyId === $id ? 'ביטול נושא השבוע' : 'נושא השבוע'; $class = 'secondary'; require __DIR__ . '/_action.php' ?>
          <?php $action = $topic['hidden'] ? 'show' : 'hide'; $label = $topic['hidden'] ? 'הצגה' : 'הסתרה'; $class = 'secondary'; require __DIR__ . '/_action.php' ?>
          <details class="confirm">
            <summary>הסרה</summary>
            <p>הנושא וכל החומרים שבו (<?= count($topic['items']) ?>) יעברו לסל המחזור.</p>
            <?php $action = 'delete'; $label = 'כן, להעביר לסל המחזור'; $class = 'danger'; require __DIR__ . '/_action.php' ?>
          </details>
        </div>
      </div>
    <?php endforeach ?>
    <p><a href="/admin/topic">+ נושא חדש</a></p>
  </section>
<?php endforeach ?>

<form method="post" action="/admin/grade" class="card">
  <?= $csrf ?>
  <label for="new-grade">כיתה חדשה</label>
  <input id="new-grade" name="name" type="text" maxlength="100" placeholder="למשל: כיתה ט">
  <button type="submit">הוספת כיתה</button>
</form>
