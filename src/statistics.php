<?php
define('PAGE_TITLE', 'Library statistics');
define('PAGE_NAME', 'statistics');
require_once(__DIR__. "/includes/header.php");
$u_admin = FALSE;
$u_librarian = FALSE;
$u_user = FALSE;
if (isset($_SESSION['username'])) {
    $username = $_SESSION['username'];
    $u_admin = (strpos(htmlspecialchars($_SESSION['roles'] ?? ''), 'administrator') !== FALSE ? TRUE : FALSE);
    $u_librarian = (strpos(htmlspecialchars($_SESSION['roles'] ?? ''), 'librarian') !== FALSE ? TRUE : FALSE);
    $u_user = (strpos(htmlspecialchars($_SESSION['roles'] ?? ''), 'user') !== FALSE ? TRUE : FALSE);
}
require_once(__DIR__ . "/../config/config.php");
require_once(__DIR__. "/includes/navbar.php");
require_once(__DIR__ . "/includes/functions.php");

ferror_log("RUNNING statistics.php");

// Get database connection
$f_link = f_sqlConnect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get summary statistics
$stats = array();

// Compositions statistics
$sql = "SELECT 
    COUNT(*) as total_compositions,
    COUNT(CASE WHEN enabled = 1 THEN 1 END) as enabled_compositions,
    AVG(grade) as avg_grade,
    COUNT(CASE WHEN last_performance_date IS NOT NULL THEN 1 END) as performed_compositions
FROM compositions";
$res = mysqli_query($f_link, $sql);
$stats['compositions'] = mysqli_fetch_assoc($res);
ferror_log("Returned ". mysqli_num_rows($res)." counts for compositions");
// Parts statistics
$sql = "SELECT 
    COUNT(*) as total_parts,
    COUNT(DISTINCT catalog_number) as compositions_with_parts,
    AVG(page_count) as avg_page_count,
    SUM(originals_count) as total_originals,
    SUM(copies_count) as total_copies
FROM parts";
$res = mysqli_query($f_link, $sql);
$stats['parts'] = mysqli_fetch_assoc($res);
ferror_log("Returned ". mysqli_num_rows($res)." counts for parts");
// Recordings statistics
$sql = "SELECT 
    COUNT(*) as total_recordings,
    COUNT(DISTINCT catalog_number) as recorded_compositions,
    COUNT(DISTINCT id_concert) as recording_sessions
FROM recordings WHERE 1=1";
$res = mysqli_query($f_link, $sql);
if ($res) {
    $stats['recordings'] = mysqli_fetch_assoc($res);
} else {
    $stats['recordings'] = array('total_recordings' => 0, 'recorded_compositions' => 0, 'recording_sessions' => 0);
}
// Concerts statistics  
$sql = "SELECT 
    COUNT(*) as total_concerts,
    COUNT(DISTINCT DATE(performance_date)) as concert_dates
FROM concerts WHERE 1=1";
$res = mysqli_query($f_link, $sql);
if ($res) {
    $stats['concerts'] = mysqli_fetch_assoc($res);
} else {
    $stats['concerts'] = array('total_concerts' => 0, 'concert_dates' => 0);
}
// Ensembles, Genres, Part Types statistics
$sql = "SELECT COUNT(*) as total FROM ensembles WHERE enabled = 1";
$res = mysqli_query($f_link, $sql);
$stats['ensembles'] = mysqli_fetch_assoc($res)['total'];

$sql = "SELECT COUNT(*) as total FROM genres WHERE enabled = 1";
$res = mysqli_query($f_link, $sql);
$stats['genres'] = mysqli_fetch_assoc($res)['total'];

$sql = "SELECT COUNT(*) as total FROM part_types WHERE enabled = 1";
$res = mysqli_query($f_link, $sql);
$stats['part_types'] = mysqli_fetch_assoc($res)['total'];

$sql = "SELECT COUNT(*) as total FROM instruments WHERE enabled = 1";
$res = mysqli_query($f_link, $sql);
$stats['instruments'] = mysqli_fetch_assoc($res)['total'];

// Playgrams statistics
$sql = "SELECT COUNT(*) as total_playgrams FROM playgrams WHERE enabled = 1";
$res = mysqli_query($f_link, $sql);
if ($res) {
    $stats['playgrams'] = mysqli_fetch_assoc($res);
} else {
    $stats['playgrams'] = array('total_playgrams' => 0);
}

// Get compositions by genre
$sql = "SELECT 
    g.name as genre_name,
    COUNT(c.catalog_number) as count
FROM genres g
LEFT JOIN compositions c ON g.id_genre = c.genre AND c.enabled = 1
WHERE g.enabled = 1
GROUP BY g.id_genre, g.name
ORDER BY count DESC
LIMIT 10";
$genre_stats = array();
$res = mysqli_query($f_link, $sql);
while ($row = mysqli_fetch_assoc($res)) {
    $genre_stats[] = $row;
}

// Get compositions by ensemble
$sql = "SELECT 
    e.name as ensemble_name,
    COUNT(c.catalog_number) as count
FROM ensembles e
LEFT JOIN compositions c ON e.id_ensemble = c.ensemble AND c.enabled = 1
WHERE e.enabled = 1
GROUP BY e.id_ensemble, e.name
ORDER BY count DESC
LIMIT 10";
$ensemble_stats = array();
$res = mysqli_query($f_link, $sql);
while ($row = mysqli_fetch_assoc($res)) {
    $ensemble_stats[] = $row;
}

// Get performance statistics by genre
$sql = "SELECT 
    g.name as genre_name,
    COALESCE(r.recordings_count, 0) as recordings_count,
    COALESCE(cp.concert_performances, 0) as concert_performances,
    (COALESCE(r.recordings_count, 0) + COALESCE(cp.concert_performances, 0)) as total_performances
FROM genres g
LEFT JOIN (
    SELECT
        c.genre,
        COUNT(*) as recordings_count
    FROM recordings r
    INNER JOIN compositions c ON c.catalog_number = r.catalog_number
    WHERE c.enabled = 1
    GROUP BY c.genre
) r ON r.genre = g.id_genre
LEFT JOIN (
    SELECT
        c.genre,
        COUNT(DISTINCT ci.id_concert, pi.catalog_number) as concert_performances
    FROM playgram_items pi
    INNER JOIN compositions c ON c.catalog_number = pi.catalog_number
    INNER JOIN concerts ci ON ci.id_playgram = pi.id_playgram
    WHERE c.enabled = 1
    GROUP BY c.genre
) cp ON cp.genre = g.id_genre
WHERE g.enabled = 1
GROUP BY g.id_genre, g.name
HAVING total_performances > 0
ORDER BY total_performances DESC
LIMIT 10";
$performance_stats = array();
$res = mysqli_query($f_link, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $performance_stats[] = $row;
    }
}

// Get concerts by venue
$sql = "SELECT 
    venue,
    COUNT(*) as concert_count
FROM concerts 
WHERE venue IS NOT NULL AND venue != ''
GROUP BY venue
ORDER BY concert_count DESC
LIMIT 15";
$venue_stats = array();
$res = mysqli_query($f_link, $sql);
while ($row = mysqli_fetch_assoc($res)) {
    $venue_stats[] = $row;
}

mysqli_close($f_link);
?>

<main role="main" class="container-fluid">
    <div class="container">
        <div class="row pb-3 pt-5 border-bottom">
            <div class="col">
                <h1>Library statistics</h1>
                <p class="lead">What's in the <?php echo ORGNAME ?> music library, and how it gets used</p>
            </div>
        </div>

        <!-- Quick Statistics Panel -->
        <div class="row mt-4 mb-4">
            <div class="col-12">
                <div class="card bg-light border-0">
                    <div class="card-body py-3">
                        <div class="row text-center g-0">
                            <div class="col-3">
                                <div class="d-flex flex-column align-items-center">
                                    <h3 class="display-5 text-secondary mb-0"><?php echo number_format($stats['compositions']['total_compositions']); ?></h3>
                                    <small class="text-muted">Compositions</small>
                                </div>
                            </div>
                            <div class="col-3 border-start">
                                <div class="d-flex flex-column align-items-center">
                                    <h3 class="display-5 text-secondary mb-0"><?php echo number_format($stats['parts']['total_parts']); ?></h3>
                                    <small class="text-muted">Parts</small>
                                </div>
                            </div>
                            <div class="col-3 border-start">
                                <div class="d-flex flex-column align-items-center">
                                    <h3 class="display-5 text-secondary mb-0"><?php echo number_format($stats['recordings']['total_recordings']); ?></h3>
                                    <small class="text-muted">Recordings</small>
                                </div>
                            </div>
                            <div class="col-3 border-start">
                                <div class="d-flex flex-column align-items-center">
                                    <h3 class="display-5 text-secondary mb-0"><?php echo number_format($stats['concerts']['total_concerts']); ?></h3>
                                    <small class="text-muted">Concerts</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Library at a glance (formerly the badges on the home page cards) -->
        <div class="row mb-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="fas fa-table"></i> Library at a glance</h5></div>
                    <div class="card-body">
                        <table class="table table-sm mb-0">
                            <tbody>
                                <tr><td>Compositions (enabled)</td><td class="text-end"><?php echo number_format($stats['compositions']['enabled_compositions'] ?? 0); ?> of <?php echo number_format($stats['compositions']['total_compositions'] ?? 0); ?></td></tr>
                                <tr><td>Compositions with parts</td><td class="text-end"><?php echo number_format($stats['parts']['compositions_with_parts'] ?? 0); ?></td></tr>
                                <tr><td>Compositions with recordings</td><td class="text-end"><?php echo number_format($stats['recordings']['recorded_compositions'] ?? 0); ?></td></tr>
                                <tr><td>Concerts with recordings</td><td class="text-end"><?php echo number_format($stats['recordings']['recording_sessions'] ?? 0); ?></td></tr>
                                <tr><td>Concert dates</td><td class="text-end"><?php echo number_format($stats['concerts']['concert_dates'] ?? 0); ?></td></tr>
                                <tr><td>Playgrams (enabled)</td><td class="text-end"><?php echo number_format($stats['playgrams']['total_playgrams'] ?? 0); ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0"><i class="fas fa-database"></i> Supporting data</h5></div>
                    <div class="card-body">
                        <table class="table table-sm mb-0">
                            <tbody>
                                <tr><td>Instruments</td><td class="text-end"><?php echo number_format($stats['instruments'] ?? 0); ?></td></tr>
                                <tr><td>Part types</td><td class="text-end"><?php echo number_format($stats['part_types'] ?? 0); ?></td></tr>
                                <tr><td>Ensembles</td><td class="text-end"><?php echo number_format($stats['ensembles'] ?? 0); ?></td></tr>
                                <tr><td>Genres</td><td class="text-end"><?php echo number_format($stats['genres'] ?? 0); ?></td></tr>
                            </tbody>
                        </table>
                        <small class="text-muted">Enabled items only.</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie"></i> Compositions by genre</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($genre_stats)): ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Genre</th>
                                            <th class="text-end">Count</th>
                                            <th>Distribution</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $max_count = max(array_column($genre_stats, 'count'));
                                        foreach ($genre_stats as $genre): 
                                            $percentage = $max_count > 0 ? ($genre['count'] / $max_count) * 100 : 0;
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($genre['genre_name'] ?? ''); ?></td>
                                            <td class="text-end"><?php echo number_format($genre['count']); ?></td>
                                            <td>
                                                <div class="progress" style="height: 10px;">
                                                    <div class="progress-bar bg-primary" role="progressbar" 
                                                         style="width: <?php echo $percentage; ?>%" 
                                                         aria-valuenow="<?php echo $genre['count']; ?>" 
                                                         aria-valuemin="0" aria-valuemax="<?php echo $max_count; ?>"></div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No genre data available</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-bar"></i> Compositions by ensemble</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($ensemble_stats)): ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Ensemble</th>
                                            <th class="text-end">Count</th>
                                            <th>Distribution</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $max_count = max(array_column($ensemble_stats, 'count'));
                                        foreach ($ensemble_stats as $ensemble): 
                                            $percentage = $max_count > 0 ? ($ensemble['count'] / $max_count) * 100 : 0;
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($ensemble['ensemble_name'] ?? ''); ?></td>
                                            <td class="text-end"><?php echo number_format($ensemble['count']); ?></td>
                                            <td>
                                                <div class="progress" style="height: 10px;">
                                                    <div class="progress-bar bg-success" role="progressbar" 
                                                         style="width: <?php echo $percentage; ?>%" 
                                                         aria-valuenow="<?php echo $ensemble['count']; ?>" 
                                                         aria-valuemin="0" aria-valuemax="<?php echo $max_count; ?>"></div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No ensemble data available</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Analysis -->
        <div class="row mt-4">
            <div class="col-12 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-line"></i> Performance activity by genre</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($performance_stats)): ?>
                            <div class="row">
                                <div class="col-lg-8">
                                    <!-- Bar Chart -->
                                    <div class="chart-container" style="position: relative; height: 400px;">
                                        <canvas id="performanceChart"></canvas>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <!-- Performance Statistics Table -->
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Genre</th>
                                                    <th class="text-center">Recordings</th>
                                                    <th class="text-center">Concerts</th>
                                                    <th class="text-center">Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($performance_stats as $stat): ?>
                                                <tr>
                                                    <td><small><?php echo htmlspecialchars($stat['genre_name'] ?? ''); ?></small></td>
                                                    <td class="text-center">
                                                        <span class="badge bg-info"><?php echo $stat['recordings_count']; ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-warning"><?php echo $stat['concert_performances']; ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-success"><?php echo $stat['total_performances']; ?></span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-3">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i> Shows recordings and concert performances by genre. 
                                            This helps identify which genres are most actively performed.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No performance data available yet.</p>
                                <small>Performance data will appear when recordings or concerts are added to the system.</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Venue Analysis -->
        <div class="row mt-4">
            <div class="col-lg-12 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie"></i> Concerts by venue</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($venue_stats)): ?>
                            <div class="row">
                                <div class="col-lg-8">
                                    <!-- Pie Chart -->
                                    <div class="chart-container" style="position: relative; height: 300px;">
                                        <canvas id="venueChart"></canvas>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <!-- Venue Statistics Table -->
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Venue</th>
                                                    <th class="text-center">Concerts</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($venue_stats as $venue): ?>
                                                <tr>
                                                    <td><small><?php echo htmlspecialchars($venue['venue'] ?? ''); ?></small></td>
                                                    <td class="text-center">
                                                        <span class="badge bg-primary"><?php echo $venue['concert_count']; ?></span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-3">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i> Shows the distribution of concerts across different venues. 
                                            This helps identify the most frequently used performance locations.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-chart-pie fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No venue data available yet.</p>
                                <small>Venue data will appear when concerts are added to the system.</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>


    </div>
</main>

<?php require_once(__DIR__. "/includes/footer.php");?>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<script>
$(document).ready(function(){
    // Home page loaded
    console.log("Home page loaded");

    <?php if (!empty($performance_stats)): ?>
    // Performance Chart by Genre
    const performanceCtx = document.getElementById('performanceChart').getContext('2d');
    const performanceChart = new Chart(performanceCtx, {
        type: 'bar',
        data: {
            labels: [
                <?php foreach ($performance_stats as $stat): ?>
                <?php echo json_encode($stat['genre_name'] ?? ''); ?>,
                <?php endforeach; ?>
            ],
            datasets: [{
                label: 'Recordings',
                data: [
                    <?php foreach ($performance_stats as $stat): ?>
                    <?php echo $stat['recordings_count']; ?>,
                    <?php endforeach; ?>
                ],
                backgroundColor: 'rgba(13, 202, 240, 0.7)',
                borderColor: 'rgba(13, 202, 240, 1)',
                borderWidth: 1
            }, {
                label: 'Concert Performances',
                data: [
                    <?php foreach ($performance_stats as $stat): ?>
                    <?php echo $stat['concert_performances']; ?>,
                    <?php endforeach; ?>
                ],
                backgroundColor: 'rgba(255, 193, 7, 0.7)',
                borderColor: 'rgba(255, 193, 7, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Performance activity by genre',
                    font: {
                        size: 16
                    }
                },
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    },
                    title: {
                        display: true,
                        text: 'Number of performances'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Genre'
                    },
                    ticks: {
                        maxRotation: 45,
                        minRotation: 45
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
    <?php endif; ?>
    
    <?php if (!empty($venue_stats)): ?>
    // Venue Pie Chart
    const venueCtx = document.getElementById('venueChart').getContext('2d');
    const venueChart = new Chart(venueCtx, {
        type: 'pie',
        data: {
            labels: [
                <?php foreach ($venue_stats as $venue): ?>
                <?php echo json_encode($venue['venue'] ?? ''); ?>,
                <?php endforeach; ?>
            ],
            datasets: [{
                data: [
                    <?php foreach ($venue_stats as $venue): ?>
                    <?php echo $venue['concert_count']; ?>,
                    <?php endforeach; ?>
                ],
                backgroundColor: [
                    'rgba(255, 99, 132, 0.8)',   // Red
                    'rgba(54, 162, 235, 0.8)',   // Blue
                    'rgba(255, 205, 86, 0.8)',   // Yellow
                    'rgba(75, 192, 192, 0.8)',   // Green
                    'rgba(153, 102, 255, 0.8)',  // Purple
                    'rgba(255, 159, 64, 0.8)',   // Orange
                    'rgba(199, 199, 199, 0.8)',  // Grey
                    'rgba(83, 102, 255, 0.8)',   // Indigo
                    'rgba(255, 99, 255, 0.8)',   // Pink
                    'rgba(99, 255, 132, 0.8)'    // Light Green
                ],
                borderColor: [
                    'rgba(255, 99, 132, 1)',
                    'rgba(54, 162, 235, 1)',
                    'rgba(255, 205, 86, 1)',
                    'rgba(75, 192, 192, 1)',
                    'rgba(153, 102, 255, 1)',
                    'rgba(255, 159, 64, 1)',
                    'rgba(199, 199, 199, 1)',
                    'rgba(83, 102, 255, 1)',
                    'rgba(255, 99, 255, 1)',
                    'rgba(99, 255, 132, 1)'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Concert distribution by venue',
                    font: {
                        size: 16
                    }
                },
                legend: {
                    position: 'right',
                    labels: {
                        boxWidth: 15,
                        padding: 10,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((context.parsed * 100) / total).toFixed(1);
                            return context.label + ': ' + context.parsed + ' concerts (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
    <?php endif; ?>
});
</script>

</body>
</html>
