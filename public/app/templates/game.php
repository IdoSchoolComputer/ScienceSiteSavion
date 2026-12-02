<!doctype html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | מדעים סביון</title>
<meta name="robots" content="noindex">
<link rel="stylesheet" href="<?= e(asset('css/player.css')) ?>">
</head>
<body>
<div class="bar">
  <strong><?= e($title) ?></strong>
  <span>
    <button type="button" id="restart">התחלה מחדש</button>
    <button type="button" id="full" hidden>מסך מלא</button>
  </span>
</div>
<p id="notice" role="alert" hidden></p>
<iframe id="game" title="<?= e($title) ?>" sandbox="allow-scripts allow-downloads"></iframe>
<script type="application/json" id="game-data"><?= $payload ?></script>
<script src="<?= e(asset('js/player.js')) ?>"></script>
</body>
</html>
