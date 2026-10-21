<?php
//fetch_program_export.php
// Exports a playgram as a printable concert program (JSON or plain text).
// Reached through the front controller:
//   /index.php?action=fetch_program_export&id_playgram=N&format=json|text
require_once(__DIR__ . "/../../config/config.php");
require_once(__DIR__ . "/functions.php");
require_once(__DIR__ . "/program_display.php");

ferror_log("Running fetch_program_export.php");

// Check if user has permission (librarian or administrator)
$u_librarian = FALSE;
$u_admin = FALSE;
if (isset($_SESSION['username'])) {
    $u_admin = (strpos(htmlspecialchars($_SESSION['roles'] ?? ''), 'administrator') !== FALSE ? TRUE : FALSE);
    $u_librarian = (strpos(htmlspecialchars($_SESSION['roles'] ?? ''), 'librarian') !== FALSE ? TRUE : FALSE);
}

$format = strtolower($_GET['format'] ?? 'json');

function exportError($format, $code, $message) {
    http_response_code($code);
    if ($format === 'text') {
        header('Content-Type: text/plain; charset=UTF-8');
        echo $message;
    } else {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if (!$u_librarian && !$u_admin) {
    exportError($format, isset($_SESSION['username']) ? 403 : 401, 'Access denied. Librarian privileges required.');
}
if (!in_array($format, ['json', 'text'], true)) {
    exportError('json', 400, "Invalid format. Use 'json' or 'text'.");
}
$id_playgram = filter_var($_GET['id_playgram'] ?? null, FILTER_VALIDATE_INT);
if ($id_playgram === false || $id_playgram < 1) {
    exportError($format, 400, 'A valid id_playgram is required.');
}

$f_link = f_sqlConnect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Playgram
$stmt = mysqli_prepare($f_link, "SELECT id_playgram, name, description FROM playgrams WHERE id_playgram = ?");
mysqli_stmt_bind_param($stmt, 'i', $id_playgram);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$playgram = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if (!$playgram) {
    mysqli_close($f_link);
    exportError($format, 404, 'Playgram not found.');
}

// Concerts
$stmt = mysqli_prepare($f_link, "SELECT performance_date, venue, conductor, notes
    FROM concerts WHERE id_playgram = ? ORDER BY performance_date, venue");
mysqli_stmt_bind_param($stmt, 'i', $id_playgram);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$concerts = [];
while ($row = mysqli_fetch_assoc($res)) {
    $concerts[] = [
        'date' => $row['performance_date'],
        'date_display' => program_display_date($row['performance_date']),
        'venue' => $row['venue'],
        'conductor' => $row['conductor'],
        'notes' => $row['notes'],
    ];
}
mysqli_stmt_close($stmt);

// Items
$stmt = mysqli_prepare($f_link, "SELECT pi.comp_order, c.catalog_number, c.name, c.composer, c.arranger,
        c.editor, c.duration, c.description, c.performance_notes
    FROM playgram_items pi
    JOIN compositions c ON pi.catalog_number = c.catalog_number
    WHERE pi.id_playgram = ?
    ORDER BY pi.comp_order, pi.id_playgram_item");
mysqli_stmt_bind_param($stmt, 'i', $id_playgram);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$items = [];
while ($row = mysqli_fetch_assoc($res)) {
    $items[] = [
        'order' => (int)$row['comp_order'],
        'catalog_number' => $row['catalog_number'],
        'title' => $row['name'],
        'title_display' => program_display_title($row['name']),
        'composer' => $row['composer'],
        'arranger' => $row['arranger'],
        'composer_display' => program_display_person($row['composer']),
        'arranger_display' => program_display_person($row['arranger'], true),
        'editor' => $row['editor'],
        'duration_seconds' => $row['duration'] === null ? null : (int)$row['duration'],
        'duration' => $row['duration'] === null ? null : gmdate('H:i:s', (int)$row['duration']),
        'description' => $row['description'],
        'program_notes' => $row['performance_notes'],
    ];
}
mysqli_stmt_close($stmt);
mysqli_close($f_link);

if ($format === 'json') {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => true,
        'data' => [
            'playgram' => [
                'id_playgram' => (int)$playgram['id_playgram'],
                'name' => $playgram['name'],
                'description' => $playgram['description'],
            ],
            'concerts' => $concerts,
            'items' => $items,
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Plain text: header block, then one "Title — Composer, arr. Arranger" line per piece followed by its notes.
$nonEmpty = function ($v) { return $v !== null && trim($v) !== ''; };
$out = [];
$out[] = $playgram['name'];
if ($nonEmpty($playgram['description'])) $out[] = trim($playgram['description']);
foreach ($concerts as $c) {
    $parts = array_filter([$c['date_display'] ?? $c['date'], $c['venue'], $nonEmpty($c['conductor']) ? 'Conductor: ' . $c['conductor'] : null]);
    $out[] = '';
    $out[] = implode(' — ', $parts);
    if ($nonEmpty($c['notes'])) $out[] = trim($c['notes']);
}
$out[] = '';
foreach ($items as $it) {
    $credit = '';
    if ($nonEmpty($it['composer_display'])) $credit = $it['composer_display'];
    if ($nonEmpty($it['arranger_display'])) $credit .= ($credit !== '' ? ', ' : '') . 'arr. ' . $it['arranger_display'];
    $out[] = $it['title_display'] . ($credit !== '' ? ' — ' . $credit : '');
    if ($nonEmpty($it['program_notes'])) $out[] = trim($it['program_notes']);
    $out[] = '';
}

header('Content-Type: text/plain; charset=UTF-8');
echo implode("\n", $out);
