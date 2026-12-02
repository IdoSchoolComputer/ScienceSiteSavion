<?php
declare(strict_types=1);

// Makes site-ready copies of the finished games: removes the Google Sites module bar, the "links" dialog
// and the code that navigated the top window. The site draws its own module and slides links.
//   php tools/adapt-games.php            reads FinalGames/*.html, writes reference/games/*.html
// Originals are never modified. Both folders are Git-ignored (they hold real quiz content).

$root = dirname(__DIR__);
$from = $root . '/FinalGames';
$to = $root . '/reference/games';
if (!is_dir($to)) {
    mkdir($to, 0777, true);
}

$problems = 0;
foreach (glob($from . '/*.html') ?: [] as $file) {
    $html = (string) file_get_contents($file);
    $steps = [
        // Module bar with the "Google Sites links" button.
        '#<nav class="nav-bar">.*?</nav>\s*#s' => '',
        // The links dialog (it sits right before the main script).
        '#<!-- Links Settings Modal -->.*?(?=<script>)#s' => '',
        // Navigation helpers: from the section comment up to the final init() call.
        '#// Cross-module links management.*?(?=\ninit\(\);)#s' => '',
        '#^const LS_LINKS = .*\R#m' => '',
        '#\bapplySavedLinks\(\);\s*#' => '',
        '#\[LS_POINTS, LS_AVATAR, LS_LINKS, LS_FLOOR\]#' => '[LS_POINTS, LS_AVATAR, LS_FLOOR]',
        // Comments that only mention Google Sites.
        '#^\s*/\* Modal for Google Sites Links \*/\R#m' => '',
        '#all 4 Google Sites modules#' => 'all 4 modules',
    ];
    foreach ($steps as $pattern => $replacement) {
        $result = preg_replace($pattern, $replacement, $html);
        if (!is_string($result)) {
            fwrite(STDERR, basename($file) . ": regex failed ($pattern)\n");
            $problems++;
            continue 2;
        }
        $html = $result;
    }
    foreach (['window.top', 'sites.google', 'Google Sites', 'LS_LINKS', 'goModule', 'openLinksModal', 'saveLinks', 'applySavedLinks', 'nav-bar"'] as $needle) {
        if (str_contains($html, $needle)) {
            fwrite(STDERR, basename($file) . ": still contains $needle\n");
            $problems++;
        }
    }
    file_put_contents($to . '/' . basename($file), $html);
    printf("%s: %d KB -> %d KB\n", basename($file), (int) (filesize($file) / 1024), (int) (strlen($html) / 1024));
}
exit($problems === 0 ? 0 : 1);
