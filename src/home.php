<?php
define('PAGE_TITLE', 'Home');
define('PAGE_NAME', 'home');
require_once(__DIR__. "/includes/header.php");
require_once(__DIR__ . "/../config/config.php");
require_once(__DIR__. "/includes/navbar.php");
require_once(__DIR__ . "/includes/functions.php");
require_once(__DIR__ . "/includes/home_cards.php");

ferror_log("RUNNING home.php");

$roles        = home_visitor_roles();
$is_librarian = (bool)array_intersect($roles, ['librarian', 'administrator']);
$is_browser   = (bool)array_intersect($roles, ['guest', 'user']);

$f_link = f_sqlConnect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Next / recent program dates drive the "Up next" and "Just performed" cards
$ctx      = home_card_context($f_link);
$sections = home_visible_cards($roles, $ctx);

// Recently updated compositions and parts (librarians pick up where they left off)
$recent_activity = array();
$recent_parts_activity = array();
if ($is_librarian) {
    $sql = "SELECT c.catalog_number, c.name, c.composer, c.last_update
            FROM compositions c
            ORDER BY c.last_update DESC
            LIMIT 5";
    if ($res = mysqli_query($f_link, $sql)) {
        while ($row = mysqli_fetch_assoc($res)) {
            $recent_activity[] = $row;
        }
    }

    $sql = "SELECT
        rg.catalog_number,
        c.name as composition_name,
        c.composer,
        rg.last_update_date,
        COUNT(p.id_part_type) as parts_updated,
        GROUP_CONCAT(DISTINCT pt.name ORDER BY pt.name SEPARATOR ', ') as part_types_updated
    FROM (
        SELECT
            p.catalog_number,
            DATE(p.last_update) as last_update_date,
            MAX(p.last_update) as last_update_ts
        FROM parts p
        GROUP BY p.catalog_number, DATE(p.last_update)
        ORDER BY last_update_date DESC, last_update_ts DESC
        LIMIT 5
    ) rg
    LEFT JOIN parts p ON p.catalog_number = rg.catalog_number
        AND p.last_update >= rg.last_update_date
        AND p.last_update < DATE_ADD(rg.last_update_date, INTERVAL 1 DAY)
    LEFT JOIN compositions c ON rg.catalog_number = c.catalog_number
    LEFT JOIN part_types pt ON p.id_part_type = pt.id_part_type
    GROUP BY rg.catalog_number, c.name, c.composer, rg.last_update_date, rg.last_update_ts
    ORDER BY rg.last_update_date DESC, rg.last_update_ts DESC";
    if ($res = mysqli_query($f_link, $sql)) {
        while ($row = mysqli_fetch_assoc($res)) {
            $recent_parts_activity[] = $row;
        }
    }
}

// A random composition and recording for guests and members (moved from the landing page)
$pick_composition = null;
$pick_recording   = null;
if ($is_browser) {
    $sql = "SELECT name, composer FROM compositions WHERE enabled = 1 ORDER BY RAND() LIMIT 1";
    if ($res = mysqli_query($f_link, $sql)) {
        $pick_composition = mysqli_fetch_assoc($res);
    }
    $sql = "SELECT r.name AS recording_name, r.composer, r.link,
                   c.name AS composition_name, con.venue, con.performance_date
            FROM recordings r
            LEFT JOIN compositions c ON r.catalog_number = c.catalog_number
            LEFT JOIN concerts con ON r.id_concert = con.id_concert
            WHERE r.enabled = 1
            ORDER BY RAND() LIMIT 1";
    if ($res = mysqli_query($f_link, $sql)) {
        $pick_recording = mysqli_fetch_assoc($res);
    }
}

mysqli_close($f_link);

/** Short heading detail for the concert-driven sections. */
function home_section_detail(string $key, array $ctx): string
{
    if ($key === 'up_next' && !empty($ctx['next_program'])) {
        return $ctx['concert_title'] . ' — ' . $ctx['concert_date'] . ($ctx['venue'] !== '' ? ' at ' . $ctx['venue'] : '');
    }
    if ($key === 'just_played' && !empty($ctx['last_program'])) {
        return $ctx['last_title'] . ' — ' . $ctx['last_date'];
    }
    return '';
}
?>
<style>
    /* Touch-friendly launch tiles: the whole card is the target */
    .home-tile { min-height: 5.5rem; transition: background-color .15s, border-color .15s; }
    .home-tile:hover, .home-tile:focus-within { background-color: var(--bs-tertiary-bg); border-color: var(--bs-primary); }
    .home-tile .tile-icon { width: 2.75rem; font-size: 1.5rem; text-align: center; flex-shrink: 0; }
    .home-tile .stretched-link { color: inherit; text-decoration: none; }
    .home-section-up_next .home-tile, .home-section-just_played .home-tile { border-color: var(--bs-primary); }
</style>

<main role="main" class="container-fluid">
    <div class="container">
        <div class="row pb-3 pt-5 border-bottom">
            <div class="col">
                <h1><?php echo ORGDESC ?> Music Library</h1>
                <?php if (in_array('guest', $roles, true)) { ?>
                <p class="lead mb-0">Browse our music, past concerts, and recordings. <a href="/login">Sign in</a> to manage the library or get your parts.</p>
                <?php } ?>
            </div>
        </div>

        <?php foreach ($sections as $key => $section) {
            $detail = home_section_detail($key, $ctx); ?>
        <section class="home-section-<?php echo $key; ?> mt-4" aria-labelledby="h-<?php echo $key; ?>">
            <h2 id="h-<?php echo $key; ?>" class="h4 mb-1"><?php echo htmlspecialchars($section['title']); ?></h2>
            <?php if ($detail !== '') { ?>
            <p class="text-muted mb-2"><?php echo htmlspecialchars($detail); ?></p>
            <?php } ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3 pt-1">
                <?php foreach ($section['cards'] as $card) { ?>
                <div class="col">
                    <div class="card h-100 home-tile">
                        <div class="card-body d-flex align-items-center">
                            <i class="<?php echo htmlspecialchars($card['icon']); ?> tile-icon text-secondary me-3" aria-hidden="true"></i>
                            <div>
                                <a href="<?php echo htmlspecialchars($card['url']); ?>" class="stretched-link fw-semibold"><?php echo $card['label']; ?></a>
                                <div class="small text-muted"><?php echo $card['blurb']; ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </section>
        <?php } ?>

        <?php if ($is_browser && ($pick_composition || $pick_recording)) { ?>
        <section class="mt-5" aria-labelledby="h-picks">
            <h2 id="h-picks" class="h4 mb-3">From the library</h2>
            <div class="row row-cols-1 row-cols-md-2 g-3">
                <?php if ($pick_composition) { ?>
                <div class="col">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="h6 text-muted text-uppercase">Today's composition</h3>
                            <p class="mb-0"><strong><em><?php echo htmlspecialchars($pick_composition['name'] ?? ''); ?></em></strong>
                                <?php if (!empty($pick_composition['composer'])) { ?><br>by <?php echo htmlspecialchars($pick_composition['composer']); ?><?php } ?></p>
                        </div>
                    </div>
                </div>
                <?php } ?>
                <?php if ($pick_recording) {
                    $title = $pick_recording['recording_name'] ?: $pick_recording['composition_name'];
                    $play  = !empty($pick_recording['link']) ? ORGRECORDINGS . $pick_recording['performance_date'] . '/' . $pick_recording['link'] : ''; ?>
                <div class="col">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="h6 text-muted text-uppercase">Today's recording</h3>
                            <p class="mb-0"><strong><em>
                                <?php if ($play) { ?><a href="<?php echo htmlspecialchars($play); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($title ?? ''); ?></a>
                                <?php } else { echo htmlspecialchars($title ?? ''); } ?></em></strong>
                                <?php if (!empty($pick_recording['composer'])) { ?><br>by <?php echo htmlspecialchars($pick_recording['composer']); ?><?php } ?>
                                <?php if (!empty($pick_recording['venue']) && !empty($pick_recording['performance_date'])) { ?>
                                <br><small class="text-muted">Recorded at <?php echo htmlspecialchars($pick_recording['venue']); ?> on <?php echo date('F j, Y', strtotime($pick_recording['performance_date'])); ?></small>
                                <?php } ?></p>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </section>
        <?php } ?>

        <?php if ($is_librarian) { ?>
        <section class="mt-5" aria-labelledby="h-recent">
            <h2 id="h-recent" class="h4 mb-3">Recently updated</h2>
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header"><h3 class="h6 mb-0"><i class="fas fa-music"></i> Compositions</h3></div>
                        <div class="list-group list-group-flush">
                            <?php if (empty($recent_activity)) { ?>
                            <div class="list-group-item text-muted">No recent changes</div>
                            <?php } foreach ($recent_activity as $a) { ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <span class="fw-semibold"><?php echo htmlspecialchars($a['name'] ?? ''); ?></span>
                                    <small class="text-muted text-nowrap ms-2"><?php echo date('M j', strtotime($a['last_update'])); ?></small>
                                </div>
                                <small><?php echo htmlspecialchars($a['catalog_number'] ?? ''); ?><?php if (!empty($a['composer'])) { ?> · <?php echo htmlspecialchars($a['composer']); ?><?php } ?></small>
                            </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header"><h3 class="h6 mb-0"><i class="fas fa-puzzle-piece"></i> Parts</h3></div>
                        <div class="list-group list-group-flush">
                            <?php if (empty($recent_parts_activity)) { ?>
                            <div class="list-group-item text-muted">No recent changes</div>
                            <?php } foreach ($recent_parts_activity as $a) {
                                $types = $a['part_types_updated'] ? explode(', ', $a['part_types_updated']) : []; ?>
                            <a class="list-group-item list-group-item-action" href="/parts?catalog_number=<?php echo rawurlencode($a['catalog_number'] ?? ''); ?>">
                                <div class="d-flex w-100 justify-content-between">
                                    <span class="fw-semibold"><?php echo htmlspecialchars($a['composition_name'] ?? ''); ?></span>
                                    <small class="text-muted text-nowrap ms-2"><?php echo date('M j', strtotime($a['last_update_date'])); ?></small>
                                </div>
                                <small><?php echo (int)$a['parts_updated']; ?> part<?php echo $a['parts_updated'] == 1 ? '' : 's'; ?> updated</small>
                                <?php foreach (array_slice($types, 0, 3) as $t) { ?><span class="badge bg-info ms-1"><?php echo htmlspecialchars($t); ?></span><?php } ?>
                                <?php if (count($types) > 3) { ?><span class="badge bg-secondary ms-1">+<?php echo count($types) - 3; ?> more</span><?php } ?>
                            </a>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php } ?>
    </div>
</main>

<?php require_once(__DIR__. "/includes/footer.php");?>
</body>
</html>
