<?php require __DIR__ . '/_nav.php' ?>
<h1>בדיקת השרת</h1>
<p class="hint">הדף הזה מיועד לבעלי האתר. הוא מראה מה שרת האחסון מאפשר בפועל. אין בו סיסמאות או פרטי חיבור.</p>
<?php $problems = array_filter($checks, static fn (array $c): bool => $c['ok'] === false) ?>
<p class="<?= $problems === [] ? 'note' : 'error' ?>" role="status"><?= $problems === [] ? 'כל הבדיקות תקינות.' : 'יש ' . count($problems) . ' בעיות. הן מסומנות למטה.' ?></p>
<div class="card table-wrap">
  <table class="checks">
    <thead><tr><th scope="col">בדיקה</th><th scope="col">ערך</th><th scope="col">מצב</th></tr></thead>
    <tbody>
      <?php foreach ($checks as $c): ?>
        <tr>
          <th scope="row"><?= e($c['label']) ?><?php if ($c['note'] !== ''): ?><br><small><?= e($c['note']) ?></small><?php endif ?></th>
          <td><bdi dir="auto"><?= e($c['value']) ?></bdi></td>
          <td><?= $c['ok'] === null ? 'לידיעה' : ($c['ok'] ? '✓ תקין' : '✗ בעיה') ?></td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
