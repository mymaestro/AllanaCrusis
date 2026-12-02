<?php
define('PAGE_TITLE', 'Music Library');
define('PAGE_NAME', 'front');
require_once(__DIR__. "/includes/header.php");

$configFile = __DIR__ . '/../config/config.php';
if (!file_exists($configFile)) {
    echo "<div class='alert alert-danger'>Error: failed to read required config.php. Did you create it yet?</div>
    </body>
</html>";
    exit; // we are done here
}
require_once($configFile);
require_once(__DIR__. "/includes/navbar.php");
require_once(__DIR__ . "/includes/functions.php");
require_once(__DIR__ . "/includes/library_stats.php");
ferror_log("RUNNING index.php");

$f_link = f_sqlConnect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

$stats = library_summary_stats($f_link);
$headline = [
    ['label' => 'Compositions', 'value' => $stats['compositions']['total_compositions'], 'url' => '/compositions'],
    ['label' => 'Parts',        'value' => $stats['parts']['total_parts'],               'url' => '/parts'],
    ['label' => 'Recordings',   'value' => $stats['recordings']['total_recordings'],     'url' => '/recordings'],
    ['label' => 'Concerts',     'value' => $stats['concerts']['total_concerts'],         'url' => '/concerts'],
];

// Today's picks (enabled items only)
$pick_composition = null;
$pick_recording   = null;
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
mysqli_close($f_link);
?>
<style>
    .front-stat { color: inherit; text-decoration: none; border-radius: .5rem; transition: background-color .15s; }
    .front-stat:hover, .front-stat:focus { background-color: var(--bs-tertiary-bg); }
    @media (min-width: 768px) { .front-stat-col + .front-stat-col { border-left: var(--bs-border-width) solid var(--bs-border-color); } }
    .front-stat .front-stat-value { font-size: clamp(1.75rem, 5vw, 2.75rem); font-weight: 300; line-height: 1.1; }
</style>
<main role="main" class="container">
    <div class="px-4 py-5 my-5 text-center rounded-3 border shadow-lg">
        <img class="d-block mx-auto mb-4" src="<?php echo ORGLOGO ?>" alt="<?php echo ORGDESC ?>" height="160">
        <h1 class="display-5 fw-bold text-body-emphasis"><?php echo ORGDESC ?></h1>
        <p class="lead text-muted mb-4">Music library</p>

        <div class="row row-cols-2 row-cols-md-4 g-2 mx-auto mb-4" style="max-width: 48rem;">
            <?php foreach ($headline as $i => $h) { ?>
            <div class="col front-stat-col">
                <a class="front-stat d-block py-2" href="<?php echo $h['url']; ?>">
                    <div class="front-stat-value text-secondary"><?php echo number_format((int)$h['value']); ?></div>
                    <div class="small text-muted text-uppercase"><?php echo $h['label']; ?></div>
                </a>
            </div>
            <?php } ?>
        </div>

        <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
            <a href="/home" class="btn btn-primary btn-lg px-4">Open the library</a>
            <a href="/statistics" class="btn btn-outline-secondary btn-lg px-4">More statistics</a>
            <a href="/about" class="btn btn-outline-secondary btn-lg px-4">About</a>
        </div>
    </div>

    <div class="row g-4 py-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h5 class="card-title">Today's composition</h5>
                    <?php if ($pick_composition) { ?>
                    <p class="card-text"><strong><em><?php echo htmlspecialchars($pick_composition['name'] ?? ''); ?></em></strong>
                        <?php if (!empty($pick_composition['composer'])) { ?><br>by <?php echo htmlspecialchars($pick_composition['composer']); ?><?php } ?></p>
                    <?php } else { ?>
                    <p class="card-text text-muted">No compositions yet</p>
                    <?php } ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body text-center">
                    <h5 class="card-title">Today's recording</h5>
                    <?php if ($pick_recording) {
                        $title = $pick_recording['recording_name'] ?: $pick_recording['composition_name'];
                        $play  = !empty($pick_recording['link']) ? ORGRECORDINGS . $pick_recording['performance_date'] . '/' . $pick_recording['link'] : ''; ?>
                    <p class="card-text"><strong><em>
                        <?php if ($play) { ?><a href="<?php echo htmlspecialchars($play); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($title ?? ''); ?></a>
                        <?php } else { echo htmlspecialchars($title ?? ''); } ?></em></strong>
                        <?php if (!empty($pick_recording['composer'])) { ?><br>by <?php echo htmlspecialchars($pick_recording['composer']); ?><?php } ?>
                        <?php if (!empty($pick_recording['venue']) && !empty($pick_recording['performance_date'])) { ?>
                        <br><small class="text-muted">Recorded at <?php echo htmlspecialchars($pick_recording['venue']); ?> on <?php echo date('F j, Y', strtotime($pick_recording['performance_date'])); ?></small>
                        <?php } ?></p>
                    <?php } else { ?>
                    <p class="card-text text-muted">No recordings available</p>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once(__DIR__. "/includes/footer.php");?>
</body>
</html>
