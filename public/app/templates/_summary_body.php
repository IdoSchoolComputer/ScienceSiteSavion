<?php /* The body of a summary as students see it. Expects $summary: abstract, blocks; $imageUrl (file id => URL)
         for image blocks, else the student route. All text escaped. */ ?>
<?php $imageUrl ??= static fn (int $file): string => '/summary/' . (int) $summary['id'] . '/image/' . $file ?>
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
  <?php elseif ($block['type'] === 'image' && (int) ($block['file_id'] ?? 0) > 0): ?>
    <figure class="summary-figure"><img src="<?= e($imageUrl((int) $block['file_id'])) ?>" alt="<?= e($block['text']) ?>" loading="lazy"><?php if ($block['text'] !== ''): ?><figcaption aria-hidden="true"><?= text_with_ltr($block['text']) ?></figcaption><?php endif ?></figure>
  <?php elseif ($block['type'] === 'term'): ?>
    <div><dt><?= text_with_ltr($block['text']) ?></dt><dd><?= text_with_ltr($block['definition']) ?></dd></div>
  <?php endif ?>
<?php endforeach ?>
<?php if ($open !== null): ?></<?= $open ?>><?php endif ?>
