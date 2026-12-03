<?php /* A list of materials with their place in the site. Expects $listItems. */ ?>
<ul class="item-list">
  <?php foreach ($listItems as $item): ?>
    <li><a href="<?= e(item_url($item)) ?>"<?= $item['type'] === 'file' ? ' target="_blank" rel="noopener"' : '' ?>>
      <span class="type t-<?= e($item['type']) ?>"><?= icon(item_icon($item['type'])) ?><?= e(item_type($item['type'])) ?></span>
      <span class="text"><strong><?= text_with_ltr($item['title']) ?></strong><small><?= e($item['grade_name']) ?> · <?= e($item['topic_name']) ?></small></span>
    </a></li>
  <?php endforeach ?>
</ul>
