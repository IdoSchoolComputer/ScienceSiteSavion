<?php require __DIR__ . '/_nav.php' ?>
<h1>הוספת סיכום</h1>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endforeach ?>

<section class="card">
  <h2><span class="step">1</span> מעתיקים הנחיה ל-Gemini</h2>
  <form method="get" action="/admin/summary" class="prompt-options" data-autosubmit>
    <?php require __DIR__ . '/_topic_select.php' ?>
    <span class="two">
      <span><label for="length">אורך</label>
        <select id="length" name="length"><?php foreach (\App\Summaries\GeminiPrompts::LENGTHS as $value => $name): ?><option value="<?= e($value) ?>"<?= $value === $length ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?></select></span>
      <span><label for="level">רמה</label>
        <select id="level" name="level"><?php foreach (\App\Summaries\GeminiPrompts::LEVELS as $value => $name): ?><option value="<?= e($value) ?>"<?= $value === $level ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?></select></span>
    </span>
    <button type="submit" class="secondary small js-hide">עדכון ההנחיה</button>
  </form>
  <?php if ($prompt !== ''): ?>
    <?php $promptId = 'summary-prompt'; require __DIR__ . '/_prompt.php' ?>
    <p class="hint">ב-Gemini: מדביקים את ההנחיה, מוסיפים בסופה את חומר השיעור (או מצרפים קובץ) ושולחים.</p>
  <?php endif ?>
</section>

<section class="card">
  <h2><span class="step">2</span> ייבוא חכם</h2>
  <form method="post" action="/admin/summary" novalidate>
    <?= $csrf ?>
    <input type="hidden" name="op" value="import">
    <input type="hidden" name="topic" value="<?= (int) $topicId ?>">
    <label for="text">מדביקים כאן את כל התשובה של Gemini</label>
    <textarea id="text" name="text" rows="10"></textarea>
    <p class="hint">אפשר להדביק את התשובה כמו שהיא. בשלב הבא תראו כל חלק בנפרד, תוכלו לתקן, ורק אז לפרסם.</p>
    <button type="submit">ייבוא</button>
  </form>
</section>

<p>או: <a href="/admin/summary?new=1">כתיבת סיכום בלי Gemini</a></p>
