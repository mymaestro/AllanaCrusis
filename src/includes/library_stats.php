<?php
/**
 * Library summary counts shared by the front page (/) and /statistics,
 * so the two pages always show the same numbers.
 *
 * Returns:
 *   compositions  total_compositions, enabled_compositions, avg_grade, performed_compositions
 *   parts         total_parts, compositions_with_parts, avg_page_count, total_originals, total_copies
 *   recordings    total_recordings, recorded_compositions, recording_sessions
 *   concerts      total_concerts, concert_dates
 */
function library_summary_stats($f_link): array
{
    $queries = [
        'compositions' => "SELECT
                COUNT(*) AS total_compositions,
                COUNT(CASE WHEN enabled = 1 THEN 1 END) AS enabled_compositions,
                AVG(grade) AS avg_grade,
                COUNT(CASE WHEN last_performance_date IS NOT NULL THEN 1 END) AS performed_compositions
            FROM compositions",
        'parts' => "SELECT
                COUNT(*) AS total_parts,
                COUNT(DISTINCT catalog_number) AS compositions_with_parts,
                AVG(page_count) AS avg_page_count,
                SUM(originals_count) AS total_originals,
                SUM(copies_count) AS total_copies
            FROM parts",
        'recordings' => "SELECT
                COUNT(*) AS total_recordings,
                COUNT(DISTINCT catalog_number) AS recorded_compositions,
                COUNT(DISTINCT id_concert) AS recording_sessions
            FROM recordings",
        'concerts' => "SELECT
                COUNT(*) AS total_concerts,
                COUNT(DISTINCT DATE(performance_date)) AS concert_dates
            FROM concerts",
    ];
    $empty = [
        'compositions' => ['total_compositions' => 0, 'enabled_compositions' => 0, 'avg_grade' => null, 'performed_compositions' => 0],
        'parts'        => ['total_parts' => 0, 'compositions_with_parts' => 0, 'avg_page_count' => null, 'total_originals' => 0, 'total_copies' => 0],
        'recordings'   => ['total_recordings' => 0, 'recorded_compositions' => 0, 'recording_sessions' => 0],
        'concerts'     => ['total_concerts' => 0, 'concert_dates' => 0],
    ];

    $stats = [];
    foreach ($queries as $key => $sql) {
        $row = null;
        try {
            $res = mysqli_query($f_link, $sql);
            $row = $res ? mysqli_fetch_assoc($res) : null;
        } catch (Throwable $e) {
            // A missing table on a partial install shouldn't take the page down
            ferror_log("library_summary_stats($key) failed: " . $e->getMessage());
        }
        $stats[$key] = $row ?: $empty[$key];
    }
    return $stats;
}
