<?php /* One small POST button. Expects $kind, $id, $action, $label; optional $class, $aria. */ ?>
<form method="post" action="/admin/<?= e($kind) ?>/<?= e($action) ?>" class="inline">
  <?= $csrf ?><input type="hidden" name="id" value="<?= (int) $id ?>">
  <button type="submit" class="small<?= isset($class) ? ' ' . e($class) : '' ?>"<?= isset($aria) ? ' aria-label="' . e($aria) . '"' : '' ?>><?= e($label) ?></button>
</form>
