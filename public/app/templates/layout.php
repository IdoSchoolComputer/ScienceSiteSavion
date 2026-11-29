<!doctype html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | מדעים סביון גני יהודה</title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<?php if ($logo = logo_asset()): ?>
<link rel="icon" href="<?= e(asset($logo)) ?>">
<?php else: ?>
<link rel="icon" href="data:,">
<?php endif ?>
<?php if ($isAdmin): ?><meta name="robots" content="noindex"><?php endif ?>
</head>
<body>
<a class="skip" href="#main">דילוג לתוכן</a>
<header class="top">
  <a class="brand" href="/">
    <?php if ($logo): ?><img src="<?= e(asset($logo)) ?>" alt="סמל בית הספר" height="48"><?php endif ?>
    <span>מדעים סביון גני יהודה</span>
  </a>
  <a class="top-link" href="/admin">כניסת מורים</a>
</header>
<main id="main"><?= $content ?></main>
</body>
</html>
