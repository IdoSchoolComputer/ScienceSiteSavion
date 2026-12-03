<!doctype html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | מדעים סביון גני יהודה</title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<?php $logo = logo_asset() ?>
<link rel="icon" type="image/png" href="<?= e(asset('img/icon-64.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/icon-180.png')) ?>">
<meta name="theme-color" content="#161616">
<?php if ($isAdmin): ?><meta name="robots" content="noindex"><?php endif ?>
</head>
<body>
<a class="skip" href="#main">דילוג לתוכן</a>
<header class="top">
  <a class="brand" href="/">
    <?php if ($logo): ?><img src="<?= e(asset($logo)) ?>" alt="סמל חט״ב סביון" width="170" height="150"><?php endif ?>
    <span><strong>מדעים סביון</strong><small>חט״ב סביון גני יהודה</small></span>
  </a>
  <?php if (!empty($nav)): ?>
  <nav class="quick" aria-label="קישורים מהירים">
    <a href="/"<?= !empty($isHome) ? ' aria-current="page"' : '' ?>>בית</a>
    <?php foreach ($nav as $navGrade): ?>
      <?php if ($navGrade['topics'] !== []): ?>
        <details name="quick">
          <summary><?= e($navGrade['name']) ?></summary>
          <ul>
            <li><a href="/grade/<?= (int) $navGrade['id'] ?>">כל הנושאים של <?= e($navGrade['name']) ?></a></li>
            <?php foreach ($navGrade['topics'] as $navTopic): ?>
              <li><a href="/topic/<?= (int) $navTopic['id'] ?>"<?= isset($topic) && (int) $topic['id'] === (int) $navTopic['id'] ? ' aria-current="page"' : '' ?>><?= e($navTopic['name']) ?></a></li>
            <?php endforeach ?>
          </ul>
        </details>
      <?php endif ?>
    <?php endforeach ?>
  </nav>
  <?php endif ?>
  <a class="top-link" href="/admin"><?= icon('lock') ?><span>כניסת מורים</span></a>
</header>
<main id="main"><?= $content ?></main>
<footer class="credits"><p>נבנה על ידי עידו פלנר ואלון גנשפט · © <?= date('Y') ?> כל הזכויות שמורות</p></footer>
<?php if ($isAdmin): ?><script src="<?= e(asset('js/admin.js')) ?>" defer></script><?php endif ?>
</body>
</html>
