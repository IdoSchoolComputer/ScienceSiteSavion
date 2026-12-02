<?php
declare(strict_types=1);

namespace App\Games;

/** Checks an uploaded HTML game. Errors block the upload; warnings are shown to the teacher. */
final class GameCheck
{
    public const MAX_BYTES = 1048576;

    /** @return array{errors:list<string>,warnings:list<string>} */
    public static function analyze(string $html): array
    {
        $errors = [];
        $warnings = [];
        if ($html === '') {
            return ['errors' => ['הקובץ ריק.'], 'warnings' => []];
        }
        if (strlen($html) > self::MAX_BYTES) {
            $errors[] = 'הקובץ גדול מדי. הגודל המרבי הוא 1MB.';
        }
        if (!mb_check_encoding($html, 'UTF-8')) {
            $errors[] = 'הקובץ חייב להיות שמור בקידוד UTF-8.';
        }
        if (stripos($html, '<html') === false && stripos($html, '<body') === false && stripos($html, '<script') === false) {
            $errors[] = 'זה לא נראה כמו קובץ HTML של משחק.';
        }
        if ($errors !== []) {
            return ['errors' => $errors, 'warnings' => []];
        }
        if (preg_match('#\b(?:src|href)\s*=\s*["\']?\s*(?:https?:)?//#i', $html) || preg_match('#url\(\s*["\']?\s*(?:https?:)?//#i', $html)) {
            $warnings[] = 'במשחק יש קישורים או משאבים מהאינטרנט (ספריות, גופנים, תמונות). הם לא ייטענו באתר.';
        }
        if (!preg_match('#[\x{0590}-\x{05FF}]#u', $html) || !preg_match('#dir\s*=\s*["\']?rtl#i', $html)) {
            $warnings[] = 'לא נמצא עברית או dir="rtl". כדאי לבדוק שהמשחק מוצג מימין לשמאל.';
        }
        if (preg_match('#\b(?:alert|confirm|prompt)\s*\(#', $html)) {
            $warnings[] = 'המשחק משתמש בחלונות קופצים (alert, confirm). באתר הם מוחלפים בהודעה בתוך המשחק או נחסמים.';
        }
        if (stripos($html, '<form') !== false) {
            $warnings[] = 'במשחק יש טופס. שליחת טפסים חסומה באתר.';
        }
        return ['errors' => [], 'warnings' => $warnings];
    }
}
