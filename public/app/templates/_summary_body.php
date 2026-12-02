<?php /* The body of a summary as students see it. Expects $summary: abstract, blocks. All text escaped. */ ?>
<?php if ($summary['abstract'] !== ''): ?><p class="abstract"><?= text_with_ltr($summary['abstract']) ?></p><?php endif ?>
<?php $open = null ?>
<?php foreach ($summary['blocks'] as $block): ?>
  <?php $group = ['bullet' => 'ul', 'term' => 'dl'][$block['type']] ?? null ?>
  <?php if ($open !== null && $open !== $group): ?></<?= $open ?>><?php $open = null ?><?php endif ?>
  <?php if ($group !== null && $open === null): ?><<?= $group ?> class="summary-<?= $group ?>"><?php $open = $group ?><?php endif ?>
  <?php if ($block['type'] === 'heading'): ?>
    <h2><?= text_with_ltr($block['text']) ?></h2>
  <?php elseif ($block['type'] === 'paragraph'): ?>
    <p><?= text_with_ltr($block['text']) ?></p>
  <?php elseif ($block['type'] === 'bullet'): ?>
    <li><?= text_with_ltr($block['text']) ?></li>
  <?php elseif ($block['type'] === 'term'): ?>
    <div><dt><?= text_with_ltr($block['text']) ?></dt><dd><?= text_with_ltr($block['definition']) ?></dd></div>
  <?php endif ?>
<?php endforeach ?>
<?php if ($open !== null): ?></<?= $open ?>><?php endif ?>
