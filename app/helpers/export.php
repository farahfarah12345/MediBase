<?php
// app/helpers/export.php — small helpers shared by v2 pages

/** HTML-escape for output. */
if (!function_exists('e')) {
    function e(mixed $v): string {
        return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

/** Neutralise spreadsheet formula injection (cells starting with = + - @ or tab/CR). */
function csvSafe(mixed $v): string {
    $s = (string)($v ?? '');
    return ($s !== '' && strpbrk($s[0], "=+-@\t\r") !== false) ? "'" . $s : $s;
}

/** Stream a CSV download and exit. Opens cleanly in Excel (UTF-8 BOM). */
function sendCsv(string $filename, array $header, array $rows): never {
    $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header);
    foreach ($rows as $r) fputcsv($out, array_map('csvSafe', $r));
    fclose($out);
    exit;
}

function ageFromDob(?string $dob): string {
    if (!$dob) return '—';
    try { return (string)(new DateTime($dob))->diff(new DateTime())->y; }
    catch (Exception) { return '—'; }
}
