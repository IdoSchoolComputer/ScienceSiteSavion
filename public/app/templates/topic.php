<p><a href="/">חזרה לדף הבית</a> · <?= e($topic['grade_name']) ?></p>
<h1><?= e($topic['name']) ?></h1>
<?php if ($decks === []): ?>
  <p>עוד לא הוספו חומרים לנושא הזה. כדאי לחזור בקרוב.</p>
<?php else: ?>
  <h2>מצגות</h2>
  <?php foreach ($decks as $item): ?>
    <article class="card">
      <h3><?= e($item['title']) ?></h3>
      <iframe class="deck" src="<?= e($item['deck']->embedUrl()) ?>" title="<?= e($item['title']) ?>" loading="lazy" allowfullscreen></iframe>
      <p><a href="<?= e($item['deck']->openUrl()) ?>" target="_blank" rel="noopener">פתיחה במסך מלא</a></p>
    </article>
  <?php endforeach ?>
<?php endif ?>
