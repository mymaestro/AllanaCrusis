<?php
/**
 * Display-form helpers for the program export (fetch_program_export).
 *
 * Library data is stored in sort form ("Suppé, Franz von", "Rhapsody on
 * Christmas Carols, A"); printed programs need reading form.
 */

/** Articles that may be stored after a comma, e.g. "Traum des Oenghus, Der". */
const PROGRAM_TITLE_ARTICLES = ['A', 'An', 'The', 'Der', 'Die', 'Das', 'La', 'Le', 'Les', "L'", 'El', 'Los', 'Las', 'Il'];

/**
 * "Rhapsody on Christmas Carols, A"       -> "A Rhapsody on Christmas Carols"
 * "Traum des Oenghus, Der: Teil 1"        -> "Der Traum des Oenghus: Teil 1"
 * "Eighth Candle, The"                    -> "The Eighth Candle"
 * Titles without a trailing article are returned unchanged.
 */
function program_display_title(?string $title): ?string
{
    if ($title === null) {
        return null;
    }
    $title = trim($title);
    $articles = implode('|', array_map(fn($a) => preg_quote($a, '/'), PROGRAM_TITLE_ARTICLES));
    // main part, ", Article", then optional ": subtitle" / " - subtitle" remainder
    if (preg_match('/^(.+?),\s*(' . $articles . ')(\s*[:\x{2013}\x{2014}-].*)?$/u', $title, $m)) {
        $article = $m[2];
        $sep = substr($article, -1) === "'" ? '' : ' ';
        return $article . $sep . $m[1] . ($m[3] ?? '');
    }
    return $title;
}

/**
 * "Suppé, Franz von"   -> "Franz von Suppé"
 * "Smith, Claude T."   -> "Claude T. Smith"
 * "Fletcher"           -> "Fletcher"
 * With $surnameOnly (house style for arrangers): "Meyrelles, Miguel C." -> "Meyrelles"
 * Multiple people separated by ";" or " & " are handled individually.
 */
function program_display_person(?string $name, bool $surnameOnly = false): ?string
{
    if ($name === null || trim($name) === '') {
        return null;
    }
    $people = preg_split('/\s*(?:;|&|\band\b)\s*/u', trim($name));
    $out = [];
    foreach ($people as $p) {
        $parts = array_map('trim', explode(',', $p, 2));
        if (count($parts) === 2 && $parts[1] !== '') {
            $out[] = $surnameOnly ? $parts[0] : $parts[1] . ' ' . $parts[0];
        } else {
            $out[] = $parts[0];
        }
    }
    return count($out) > 2
        ? implode(', ', array_slice($out, 0, -1)) . ' and ' . end($out)
        : implode(' and ', $out);
}

/** "2026-10-24" -> "Saturday, October 24" */
function program_display_date(?string $ymd): ?string
{
    if (!$ymd) {
        return null;
    }
    $d = DateTime::createFromFormat('Y-m-d', $ymd);
    return $d ? $d->format('l, F j') : $ymd;
}
