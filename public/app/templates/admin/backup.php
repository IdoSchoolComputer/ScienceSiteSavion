<?php $active = 'backup'; require __DIR__ . '/_nav.php' ?>
<h1>גיבוי ושחזור</h1>
<noscript><p class="error">הגיבוי והשחזור צריכים JavaScript. הפעילו אותו בדפדפן ונסו שוב.</p></noscript>
<?php $labels = ['grades' => 'כיתות', 'topics' => 'נושאים', 'items' => 'חומרים', 'bin' => 'בסל המחזור', 'files' => 'תמונות וקבצים'] ?>

<section class="card" id="backup" data-labels="<?= e(json_encode($labels, JSON_UNESCAPED_UNICODE)) ?>">
  <?= $csrf ?>
  <h2>הורדת גיבוי</h2>
  <p>הגיבוי הוא קובץ אחד עם כל התוכן: כיתות, נושאים, מצגות, סיכומים, משחקים, קישורים, תמונות וקבצים, כולל טיוטות וסל המחזור. הסיסמה לא נכללת בו. שמרו אותו במקום פרטי (למשל ב-Drive שלכם), לא במקום שתלמידים רואים.</p>
  <p class="hint">באתר עכשיו: <?php foreach ($counts as $key => $value): ?><span class="tag"><?= e($labels[$key]) ?>: <?= (int) $value ?></span> <?php endforeach ?></p>
  <p class="hint"><?= $lastBackup ? 'הגיבוי האחרון הורד ב-' . e(hebrew_date(date('Y-m-d H:i:s', (int) $lastBackup))) . '.' : 'עוד לא הורד גיבוי.' ?> כדאי להוריד גיבוי פעם בחודש, ולפני שינויים גדולים.</p>
  <button type="button" id="backup-start">הורדת גיבוי</button>
  <p class="progress" id="backup-status" role="status" aria-live="polite"></p>
</section>

<section class="card" id="restore">
  <h2>שחזור מגיבוי</h2>
  <p class="note">שחזור מחליף את <strong>כל</strong> התוכן באתר בתוכן של הגיבוי. לפני שמשחזרים חייבים להוריד גיבוי של מה שיש עכשיו (בכפתור שלמעלה), כדי שאפשר יהיה לחזור אחורה.</p>
  <ol class="hint">
    <li>בוחרים קובץ גיבוי (קובץ ZIP שהורד מכאן).</li>
    <li>לוחצים "בדיקת הגיבוי". שום דבר עוד לא משתנה: רואים מה יש בגיבוי לעומת מה שיש באתר.</li>
    <li>כותבים את המילה <strong>שחזור</strong> ולוחצים "שחזור".</li>
  </ol>
  <?php $fileLabel = 'קובץ הגיבוי'; $accept = '.zip,application/zip'; require __DIR__ . '/_file_input.php' ?>
  <button type="button" id="restore-check">בדיקת הגיבוי</button>
  <p class="progress" id="restore-status" role="status" aria-live="polite"></p>
  <div id="restore-preview" hidden>
    <h3>מה יקרה</h3>
    <table class="compare">
      <thead><tr><th scope="col"></th><th scope="col">באתר עכשיו</th><th scope="col">בגיבוי (אחרי השחזור)</th></tr></thead>
      <tbody></tbody>
    </table>
    <label for="restore-confirm">כדי לשחזר, כתבו כאן: שחזור</label>
    <input id="restore-confirm" type="text" autocomplete="off">
    <span class="save-row">
      <button type="button" id="restore-apply" class="danger">שחזור</button>
      <button type="button" id="restore-cancel" class="secondary">ביטול</button>
    </span>
  </div>
</section>
<script src="<?= e(asset('js/zip.js')) ?>" defer></script>
<script src="<?= e(asset('js/backup.js')) ?>" defer></script>
