<?php /* One topic as a die-cut sticker. Expects $topic (id, name, icon, color, optional num and grade_name). */ ?>
<li><a class="sticker c-<?= e(\App\Content\TopicStyle::color((string) ($topic['color'] ?? ''))) ?>" href="/topic/<?= (int) $topic['id'] ?>">
  <span class="badge" aria-hidden="true"><?php if (!empty($topic['num'])): ?><span class="num"><?= (int) $topic['num'] ?></span><?php endif ?><?= icon(\App\Content\TopicStyle::icon((string) ($topic['icon'] ?? ''))) ?></span>
  <span class="name"><?= e($topic['name']) ?><?php if (!empty($topic['grade_name'])): ?><br><small class="hint"><?= e($topic['grade_name']) ?></small><?php endif ?></span>
  <?= icon('arrow', 'ic go') ?>
</a></li>
