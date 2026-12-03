<?php require __DIR__ . '/_nav.php' ?>
<h1><?= e($title) ?></h1>
<?php $types = ['heading' => 'חלק (כותרת)', 'paragraph' => 'פסקה', 'bullet' => 'נקודה', 'term' => 'מושג', 'image' => 'תמונה'] ?>
<?php $imageUrl = static fn (int $file): string => '/admin/summary/image?file=' . $file ?>
<?php $byBlock = [] ?>
<?php foreach ($problems as $problem): ?><?php if (is_int($problem['block']) && $problem['block'] >= 0) { $byBlock[$problem['block']][] = $problem['text']; } ?><?php endforeach ?>

<?php if ($conflict): ?>
  <div class="error" role="alert">
    <p>מישהו אחר שמר שינויים בסיכום הזה בזמן שעבדתם עליו. השינויים שלכם עוד לא נשמרו.</p>
    <p><a href="/admin/summary?id=<?= (int) $state['id'] ?>" target="_blank" rel="noopener">פתיחת הגרסה השמורה בחלון חדש</a>, ואז בוחרים: לשמור את הגרסה שלכם במקומה (הכפתורים בתחתית), או לסגור את הדף הזה בלי לשמור.</p>
  </div>
<?php endif ?>

<?php if ($errors !== [] || $problems !== []): ?>
  <div class="error" role="alert">
    <p><?= $errors !== [] ? 'אי אפשר לשמור עדיין:' : 'כדאי לתקן לפני השמירה:' ?></p>
    <ul><?php foreach ($errors !== [] ? $errors : array_column($problems, 'text') as $text): ?><li><?= e($text) ?></li><?php endforeach ?></ul>
  </div>
  <?php if ($correction !== ''): ?>
    <details class="card">
      <summary>לבקש מ-Gemini לתקן</summary>
      <?php $prompt = $correction; $promptId = 'correction'; require __DIR__ . '/_prompt.php' ?>
      <p class="hint">מדביקים את הבקשה באותה שיחה ב-Gemini, ואת התשובה החדשה מייבאים שוב מ"ייבוא חכם".</p>
    </details>
  <?php endif ?>
<?php elseif ($notice !== ''): ?>
  <p class="note" role="status"><?= e($notice) ?></p>
<?php elseif ($state['blocks'] !== []): ?>
  <p class="note" role="status">הסיכום נקרא בלי בעיות. עברו עליו ובדקו שהכול נכון.</p>
<?php endif ?>

<?php if ($outside !== []): ?>
  <details class="card">
    <summary>טקסט ש-Gemini כתב מחוץ לסיכום (<?= count($outside) ?> שורות, לא ייכנס לאתר)</summary>
    <ul><?php foreach ($outside as $line): ?><li><?= e($line) ?></li><?php endforeach ?></ul>
  </details>
<?php endif ?>

<p class="note"><?= icon('warning') ?> Gemini עלול לטעות. קראו את הסיכום ובדקו שהעובדות נכונות לפני שמפרסמים.</p>

<form method="post" action="/admin/summary" class="card summary-editor" enctype="multipart/form-data" novalidate>
  <?= $csrf ?>
  <button type="submit" name="op" value="check" class="default-submit" tabindex="-1" aria-hidden="true">בדיקה</button>
  <input type="hidden" name="id" value="<?= (int) $state['id'] ?>">
  <input type="hidden" name="version" value="<?= (int) $state['version'] ?>">
  <label for="title">כותרת</label>
  <input id="title" name="title" type="text" maxlength="200" value="<?= e($state['title']) ?>">
  <label for="abstract">תקציר (לא חובה)</label>
  <textarea id="abstract" name="abstract" rows="2"><?= e($state['abstract']) ?></textarea>
  <?php $topicId = (int) $state['topic']; require __DIR__ . '/_topic_select.php' ?>

  <h2>חלקי הסיכום</h2>
  <?php if ($state['blocks'] === []): ?><p class="hint">עוד אין כאן תוכן. הוסיפו חלק, פסקה, נקודה, מושג או תמונה בכפתורים שלמטה.</p><?php endif ?>
  <?php $count = count($state['blocks']) ?>
  <?php foreach ($state['blocks'] as $index => $block): ?>
    <fieldset class="block-card block-<?= e($block['type']) ?><?= isset($byBlock[$index]) ? ' has-problem' : '' ?>" id="block-<?= $index ?>">
      <legend><?= $index + 1 ?>. <?= e($types[$block['type']]) ?></legend>
      <input type="hidden" name="blocks[<?= $index ?>][type]" value="<?= e($block['type']) ?>">
      <?php foreach ($byBlock[$index] ?? [] as $text): ?><p class="problem"><?= e($text) ?></p><?php endforeach ?>
      <?php if ($block['type'] === 'term'): ?>
        <label for="b<?= $index ?>">המושג</label>
        <input id="b<?= $index ?>" name="blocks[<?= $index ?>][text]" type="text" value="<?= e($block['text']) ?>">
        <label for="d<?= $index ?>">ההסבר</label>
        <textarea id="d<?= $index ?>" name="blocks[<?= $index ?>][definition]" rows="2"><?= e($block['definition']) ?></textarea>
      <?php elseif ($block['type'] === 'image'): ?>
        <input type="hidden" name="blocks[<?= $index ?>][file_id]" value="<?= (int) $block['file_id'] ?>">
        <?php if ($block['file_id'] > 0): ?><img class="block-thumb" src="<?= e($imageUrl((int) $block['file_id'])) ?>" alt=""><?php endif ?>
        <label for="b<?= $index ?>">תיאור התמונה (מופיע מתחתיה, ונקרא לתלמידים שלא רואים אותה)</label>
        <input id="b<?= $index ?>" name="blocks[<?= $index ?>][text]" type="text" maxlength="300" value="<?= e($block['text']) ?>">
      <?php elseif ($block['type'] === 'heading'): ?>
        <label for="b<?= $index ?>">כותרת החלק</label>
        <input id="b<?= $index ?>" name="blocks[<?= $index ?>][text]" type="text" value="<?= e($block['text']) ?>">
      <?php else: ?>
        <label for="b<?= $index ?>">טקסט</label>
        <textarea id="b<?= $index ?>" name="blocks[<?= $index ?>][text]" rows="<?= $block['type'] === 'paragraph' ? 4 : 2 ?>"><?= e($block['text']) ?></textarea>
      <?php endif ?>
      <span class="item-actions">
        <?php if ($index > 0): ?><button type="submit" name="op" value="up:<?= $index ?>" class="small secondary" aria-label="הזזה למעלה: פריט <?= $index + 1 ?>">▲</button><?php endif ?>
        <?php if ($index < $count - 1): ?><button type="submit" name="op" value="down:<?= $index ?>" class="small secondary" aria-label="הזזה למטה: פריט <?= $index + 1 ?>">▼</button><?php endif ?>
        <button type="submit" name="op" value="remove:<?= $index ?>" class="small secondary">מחיקת הפריט</button>
      </span>
    </fieldset>
  <?php endforeach ?>

  <p class="add-row">הוספה:
    <button type="submit" name="op" value="add:heading" class="small secondary">+ חלק</button>
    <button type="submit" name="op" value="add:paragraph" class="small secondary">+ פסקה</button>
    <button type="submit" name="op" value="add:bullet" class="small secondary">+ נקודה</button>
    <button type="submit" name="op" value="add:term" class="small secondary">+ מושג</button>
  </p>
  <div class="add-image">
    <?php $fileLabel = 'הוספת תמונה (JPG, PNG, WEBP, GIF)'; $accept = '.jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif'; require __DIR__ . '/_file_input.php' ?>
    <button type="submit" name="op" value="add:image" class="small secondary">+ תמונה</button>
    <p class="hint">תמונה מהשיעור, איור או תרשים. היא נוספת בסוף הסיכום, ואפשר להזיז אותה עם החצים.</p>
  </div>

  <?php if ($state['unrecognized'] !== ''): ?>
    <label for="unrecognized">טקסט שלא זוהה</label>
    <p class="hint">השורות האלה לא התאימו לאף תווית. העתיקו מה שצריך לחלק המתאים, ומחקו את התיבה לפני השמירה.</p>
    <textarea id="unrecognized" name="unrecognized" rows="4" class="has-problem"><?= e($state['unrecognized']) ?></textarea>
  <?php endif ?>

  <h2>כך התלמידים יראו את הסיכום</h2>
  <div class="summary preview">
    <h1 class="page-title"><?= text_with_ltr($state['title'] !== '' ? $state['title'] : 'בלי כותרת') ?></h1>
    <?php $summary = $state; require dirname(__DIR__) . '/_summary_body.php' ?>
  </div>

  <div class="save-row">
    <button type="submit" name="op" value="check" class="secondary">בדיקה ועדכון התצוגה</button>
    <?php if ($conflict): ?>
      <button type="submit" name="op" value="force-draft" class="secondary">לשמור את הגרסה שלי כטיוטה בכל זאת</button>
      <button type="submit" name="op" value="force-publish">לפרסם את הגרסה שלי בכל זאת</button>
    <?php elseif ($state['id'] && $state['status'] === 'published'): ?>
      <button type="submit" name="op" value="publish">שמירה ופרסום השינויים</button>
    <?php else: ?>
      <button type="submit" name="op" value="draft" class="secondary">שמירה כטיוטה</button>
      <button type="submit" name="op" value="publish">פרסום</button>
    <?php endif ?>
  </div>
</form>
