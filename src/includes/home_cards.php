<?php
/**
 * Home page card table (SKETCH — feature/tablet-navigation-ux)
 *
 * Each card is defined once here; src/home.php renders only the cards the
 * current visitor may see. Bands that adopt AllanaCrusis can reorder,
 * relabel, or drop cards by editing this file, without touching markup.
 *
 * Card keys
 *   group    Which section the card renders in (see HOME_GROUPS).
 *   label    Task-phrased title shown on the card.
 *   blurb    One short line under the title.
 *   icon     Font Awesome class (already loaded site-wide).
 *   url      Destination. May contain {placeholders} filled from context.
 *   roles    Who sees it: 'guest' (not logged in), 'user', 'librarian',
 *            'administrator'. Listed explicitly — no implied hierarchy,
 *            matching how roles are stored today.
 *   needs    Optional context key that must exist, e.g. 'next_program'.
 *            The card is hidden when that context is missing.
 *   unless   Optional context key that hides the card when it exists.
 *
 * Context (built by home_card_context()), keyed on each playgram's
 * "first performance date" (playgrams.performance_date), so it works
 * whether or not concerts are entered:
 *   next_program   Enabled playgram with the nearest date on or after today
 *   last_program   Enabled playgram dated within the past HOME_RECENT_DAYS
 *   last_concert   A concerts row exists for last_program (recordings
 *                  attach to concerts, so this decides where that card goes)
 *
 * "Today" is the band's local date: ORGTIMEZONE if defined, otherwise PHP's
 * default time zone. Using PHP rather than the database's CURDATE() keeps
 * concert night from rolling over early on a UTC-clocked server.
 */

const HOME_RECENT_DAYS = 21;

const HOME_GROUPS = [
    'up_next'    => 'Up next',
    'just_played'=> 'Just performed',
    'discover'   => 'Explore the library',
    'maintain'   => 'Maintain the library',
    'distribute' => 'Prepare and distribute music',
    'perform'    => 'Manage performances',
    'support'    => 'Supporting tools',
];

const HOME_CARDS = [
    // ---- Up next: shown when a program has an upcoming date -------------
    [
        'group' => 'up_next', 'label' => 'Review the program',
        'blurb' => 'Order and pieces for {concert_title}',
        'icon'  => 'fas fa-list-ol',
        'url'   => '/playgram_builder?id={id_playgram}',
        'roles' => ['librarian', 'administrator'], 'needs' => 'next_program',
    ],
    [
        'group' => 'up_next', 'label' => 'Distribute parts',
        'blurb' => 'Build section packets for {concert_title}',
        'icon'  => 'fas fa-share-square',
        'url'   => '/part_distribution?id_playgram={id_playgram}',
        'roles' => ['librarian', 'administrator'], 'needs' => 'next_program',
    ],
    [
        'group' => 'up_next', 'label' => 'Export the concert program',
        'blurb' => 'Repertoire, credits, and notes for the printed program',
        'icon'  => 'fas fa-file-export',
        'url'   => '/index.php?action=fetch_program_export&format=text&id_playgram={id_playgram}',
        'roles' => ['librarian', 'administrator'], 'needs' => 'next_program',
    ],
    [
        'group' => 'up_next', 'label' => 'See the program',
        'blurb' => 'What we are playing',
        'icon'  => 'fas fa-calendar-day',
        'url'   => '/playgrams',
        'roles' => ['guest', 'user'], 'needs' => 'next_program',
    ],

    // ---- Just performed: the follow-up chores after a concert -----------
    [
        'group' => 'just_played', 'label' => 'Add concert recordings',
        'blurb' => 'Upload audio from {last_date}',
        'icon'  => 'fas fa-microphone',
        'url'   => '/concert_recordings?id_concert={last_id_concert}',
        'roles' => ['librarian', 'administrator'], 'needs' => 'last_concert',
    ],
    [
        'group' => 'just_played', 'label' => 'Add the concert, then recordings',
        'blurb' => 'Recordings attach to a concert date and venue',
        'icon'  => 'fas fa-microphone',
        'url'   => '/concerts',
        'roles' => ['librarian', 'administrator'], 'needs' => 'last_program', 'unless' => 'last_concert',
    ],

    // ---- Explore: guests and musicians ----------------------------------
    [
        'group' => 'discover', 'label' => 'Search the library',
        'blurb' => 'Find a title, composer, or part',
        'icon'  => 'fas fa-search', 'url' => '/search',
        'roles' => ['guest', 'user'],
    ],
    [
        'group' => 'discover', 'label' => 'Browse compositions',
        'blurb' => 'Everything in the library',
        'icon'  => 'fas fa-music', 'url' => '/compositions',
        'roles' => ['guest', 'user'],
    ],
    [
        'group' => 'discover', 'label' => 'Past concerts',
        'blurb' => 'Where we played and what',
        'icon'  => 'fas fa-calendar-alt', 'url' => '/concerts',
        'roles' => ['guest', 'user'],
    ],
    [
        'group' => 'discover', 'label' => 'Listen to recordings',
        'blurb' => 'Performances from our concerts',
        'icon'  => 'fas fa-headphones', 'url' => '/recordings',
        'roles' => ['guest', 'user'],
    ],
    [
        'group' => 'discover', 'label' => 'Library statistics',
        'blurb' => 'What we have and what we play',
        'icon'  => 'fas fa-chart-bar', 'url' => '/statistics',
        'roles' => ['guest', 'user'],
    ],

    // ---- Maintain the library -------------------------------------------
    [
        'group' => 'maintain', 'label' => 'Find or update compositions',
        'blurb' => 'Titles, composers, grades, and status',
        'icon'  => 'fas fa-music', 'url' => '/compositions',
        'roles' => ['librarian', 'administrator'],
    ],
    [
        'group' => 'maintain', 'label' => 'Manage parts',
        'blurb' => 'Parts, page counts, originals, and PDFs',
        'icon'  => 'fas fa-puzzle-piece', 'url' => '/parts',
        'roles' => ['librarian', 'administrator'],
    ],
    [
        'group' => 'maintain', 'label' => 'Review data issues',
        'blurb' => 'Missing parts, PDFs, and other gaps',
        'icon'  => 'fas fa-clipboard-check', 'url' => '/reports',
        'roles' => ['librarian', 'administrator'],
    ],

    // ---- Prepare and distribute music -----------------------------------
    [
        'group' => 'distribute', 'label' => 'Build a section distribution',
        'blurb' => 'Packets of parts for each section',
        'icon'  => 'fas fa-share-square', 'url' => '/part_distribution',
        'roles' => ['librarian', 'administrator'],
    ],
    [
        'group' => 'distribute', 'label' => 'Part delivery',
        'blurb' => 'Download links sent to members',
        'icon'  => 'fas fa-truck', 'url' => '/part_delivery',
        'roles' => ['librarian', 'administrator'],
    ],
    [
        'group' => 'distribute', 'label' => 'Sections and instruments',
        'blurb' => 'Who gets which parts',
        'icon'  => 'fas fa-th-list', 'url' => '/sections',
        'roles' => ['librarian', 'administrator'],
    ],

    // ---- Manage performances --------------------------------------------
    [
        'group' => 'perform', 'label' => 'Plan a program',
        'blurb' => 'Playgrams: pieces in performance order',
        'icon'  => 'fas fa-list-ol', 'url' => '/playgrams',
        'roles' => ['librarian', 'administrator'],
    ],
    [
        'group' => 'perform', 'label' => 'Concert details',
        'blurb' => 'Dates, venues, and conductors',
        'icon'  => 'fas fa-calendar-alt', 'url' => '/concerts',
        'roles' => ['librarian', 'administrator'],
    ],
    [
        'group' => 'perform', 'label' => 'Recordings',
        'blurb' => 'Audio from past performances',
        'icon'  => 'fas fa-microphone', 'url' => '/recordings',
        'roles' => ['librarian', 'administrator'],
    ],

    // ---- Supporting tools -----------------------------------------------
    [
        'group' => 'support', 'label' => 'Supporting data',
        'blurb' => 'Instruments, part types, ensembles, genres, paper sizes',
        'icon'  => 'fas fa-database', 'url' => '/instruments',   // TODO: or a small hub page
        'roles' => ['librarian', 'administrator'],
    ],
    [
        'group' => 'support', 'label' => 'Enable or disable records',
        'blurb' => 'Hide items without deleting them',
        'icon'  => 'fas fa-toggle-on', 'url' => '/enable_disable_manager',
        'roles' => ['librarian'],
    ],
    [
        'group' => 'support', 'label' => 'Library statistics',
        'blurb' => 'Counts and charts for the whole library',
        'icon'  => 'fas fa-chart-bar', 'url' => '/statistics',
        'roles' => ['librarian', 'administrator'],
    ],
    [
        'group' => 'support', 'label' => 'Users',
        'blurb' => 'Accounts, roles, and verifications',
        'icon'  => 'fas fa-users', 'url' => '/users',
        'roles' => ['administrator'],
    ],
    [
        'group' => 'support', 'label' => 'Settings',
        'blurb' => 'Library-wide configuration',
        'icon'  => 'fas fa-cog', 'url' => '/settings',
        'roles' => ['administrator'],
    ],
];

/** Roles for the current visitor; 'guest' when not logged in. */
function home_visitor_roles(): array
{
    if (!isset($_SESSION['username'])) {
        return ['guest'];
    }
    $roles = [];
    foreach (['user', 'librarian', 'administrator'] as $r) {
        if (strpos($_SESSION['roles'] ?? '', $r) !== false) {
            $roles[] = $r;
        }
    }
    return $roles ?: ['guest'];
}

/** The band's local "today" as Y-m-d. */
function home_today(): string
{
    $tz = defined('ORGTIMEZONE') ? ORGTIMEZONE : date_default_timezone_get();
    try {
        return (new DateTimeImmutable('now', new DateTimeZone($tz)))->format('Y-m-d');
    } catch (Exception $e) {
        return date('Y-m-d');
    }
}

/** Upcoming and recent programs, as placeholder values for card text/urls. */
function home_card_context($f_link): array
{
    $ctx    = [];
    $today  = home_today();
    $recent = (new DateTimeImmutable($today))->modify('-' . HOME_RECENT_DAYS . ' days')->format('Y-m-d');

    // Up next: nearest dated program; venue comes from a matching concert if one was entered
    $stmt = mysqli_prepare($f_link,
        "SELECT p.id_playgram, p.name, p.performance_date,
                (SELECT c.venue FROM concerts c
                  WHERE c.id_playgram = p.id_playgram AND c.performance_date = p.performance_date
                  ORDER BY c.id_concert LIMIT 1) AS venue
         FROM playgrams p
         WHERE p.enabled = 1 AND p.performance_date >= ?
         ORDER BY p.performance_date ASC, p.id_playgram ASC
         LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $today);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($row) {
        $ctx['next_program']  = true;
        $ctx['id_playgram']   = (int)$row['id_playgram'];
        $ctx['concert_title'] = $row['name'];
        $ctx['concert_date']  = date('M j', strtotime($row['performance_date']));
        $ctx['venue']         = (string)($row['venue'] ?? '');
    }

    // Just performed: most recent dated program, plus its concert if one exists
    $stmt = mysqli_prepare($f_link,
        "SELECT p.id_playgram, p.name, p.performance_date,
                (SELECT c.id_concert FROM concerts c
                  WHERE c.id_playgram = p.id_playgram
                    AND c.performance_date <= ? AND c.performance_date >= ?
                  ORDER BY c.performance_date DESC, c.id_concert DESC LIMIT 1) AS id_concert
         FROM playgrams p
         WHERE p.enabled = 1 AND p.performance_date < ? AND p.performance_date >= ?
         ORDER BY p.performance_date DESC, p.id_playgram DESC
         LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'ssss', $today, $recent, $today, $recent);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($row) {
        $ctx['last_program'] = true;
        $ctx['last_title']   = $row['name'];
        $ctx['last_date']    = date('M j', strtotime($row['performance_date']));
        if (!empty($row['id_concert'])) {
            $ctx['last_concert']    = true;
            $ctx['last_id_concert'] = (int)$row['id_concert'];
        }
    }
    return $ctx;
}

/**
 * Visible cards grouped by section, placeholders filled and escaped.
 * Returns [group_key => ['title' => ..., 'cards' => [...]], ...] in HOME_GROUPS order.
 */
function home_visible_cards(array $roles, array $ctx): array
{
    $out = [];
    foreach (HOME_CARDS as $card) {
        if (!array_intersect($roles, $card['roles'])) continue;
        if (!empty($card['needs']) && empty($ctx[$card['needs']])) continue;
        if (!empty($card['unless']) && !empty($ctx[$card['unless']])) continue;

        $fill = function (string $s, bool $is_url) use ($ctx): string {
            return preg_replace_callback('/\{(\w+)\}/', function ($m) use ($ctx, $is_url) {
                $v = (string)($ctx[$m[1]] ?? '');
                return $is_url ? rawurlencode($v) : $v;
            }, $s);
        };
        $card['url']   = $fill($card['url'], true);
        $card['label'] = htmlspecialchars($fill($card['label'], false));
        $card['blurb'] = htmlspecialchars($fill($card['blurb'], false));

        $out[$card['group']][] = $card;
    }
    $sections = [];
    foreach (HOME_GROUPS as $key => $title) {
        if (!empty($out[$key])) {
            $sections[$key] = ['title' => $title, 'cards' => $out[$key]];
        }
    }
    return $sections;
}
