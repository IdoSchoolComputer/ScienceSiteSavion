<nav class="admin-nav" aria-label="ניהול">
  <a href="/admin"<?= ($active ?? '') === 'start' ? ' aria-current="page"' : '' ?>>ראשי</a>
  <a href="/admin/structure"<?= ($active ?? '') === 'structure' ? ' aria-current="page"' : '' ?>>כיתות ונושאים</a>
  <a href="/admin/bin"<?= ($active ?? '') === 'bin' ? ' aria-current="page"' : '' ?>>סל המחזור</a>
  <a href="/admin/backup"<?= ($active ?? '') === 'backup' ? ' aria-current="page"' : '' ?>>גיבוי</a>
  <a href="/admin/guide"<?= ($active ?? '') === 'guide' ? ' aria-current="page"' : '' ?>>מדריך למורים</a>
  <a href="/" target="_blank" rel="noopener">לאתר כמו שתלמידים רואים</a>
</nav>
<?php foreach ($flash ?? [] as $message): ?><p class="note" role="status"><?= e($message) ?></p><?php endforeach ?>
