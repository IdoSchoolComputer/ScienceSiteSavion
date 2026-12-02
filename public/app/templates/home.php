<div class="hero">
  <?php if ($logo = logo_asset()): ?><img src="<?= e(asset($logo)) ?>" alt="סמל חט״ב סביון" width="170" height="150"><?php endif ?>
  <h1>מדעים סביון</h1>
  <p>משחקים, מצגות וסיכומים ללמידה ולחזרה. בוחרים כיתה ונושא ומתחילים.</p>
  <?php require __DIR__ . '/_search_form.php' ?>
</div>
<?php foreach ($grades as $grade): ?>
<section class="grade">
  <h2><a href="/grade/<?= (int) $grade['id'] ?>"><?= e($grade['name']) ?></a></h2>
  <?php if ($grade['topics'] === []): ?>
    <p>עדיין אין כאן נושאים.</p>
  <?php else: ?>
    <ul class="tiles">
      <?php foreach ($grade['topics'] as $topic): ?>
        <li><a class="tile" href="/topic/<?= (int) $topic['id'] ?>"><span class="icon" aria-hidden="true">🔬</span><?= e($topic['name']) ?></a></li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
</section>
<?php endforeach ?>

<?php if ($recent !== []): ?>
<section class="recent" aria-labelledby="recent-title">
  <h2 id="recent-title">נוספו לאחרונה</h2>
  <?php $listItems = $recent; require __DIR__ . '/_item_list.php' ?>
</section>
<?php endif ?>
