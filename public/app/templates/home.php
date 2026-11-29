<h1>מדעים סביון</h1>
<?php foreach ($grades as $grade): ?>
<section>
  <h2><?= e($grade['name']) ?></h2>
  <?php if ($grade['topics'] === []): ?>
    <p>עדיין אין כאן נושאים.</p>
  <?php else: ?>
    <ul class="tiles">
      <?php foreach ($grade['topics'] as $topic): ?>
        <li><a class="tile" href="/topic/<?= (int) $topic['id'] ?>"><?= e($topic['name']) ?></a></li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
</section>
<?php endforeach ?>
