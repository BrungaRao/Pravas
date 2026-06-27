<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$admin_page_title = 'Routes';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $origin = trim($_POST['origin'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $distance_km = (int)($_POST['distance_km'] ?? 0);
    $duration = trim($_POST['estimated_duration'] ?? '');

    if ($action === 'add') {
        $stmt = $conn->prepare(
            "INSERT INTO routes (origin, destination, distance_km, estimated_duration)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("ssis", $origin, $destination, $distance_km, $duration);
        $stmt->execute();

        $_SESSION['flash_message'] = 'Route added.';
        $_SESSION['flash_type'] = 'success';
    } elseif ($action === 'edit') {
        $id = (int)($_POST['route_id'] ?? 0);

        $stmt = $conn->prepare(
            "UPDATE routes
             SET origin=?, destination=?, distance_km=?, estimated_duration=?
             WHERE id=?"
        );
        $stmt->bind_param("ssisi", $origin, $destination, $distance_km, $duration, $id);
        $stmt->execute();

        $_SESSION['flash_message'] = 'Route updated.';
        $_SESSION['flash_type'] = 'success';
    }

    redirect(SITE_URL . '/admin/routes.php');
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM routes WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $_SESSION['flash_message'] = 'Route deleted.';
    $_SESSION['flash_type'] = 'success';

    redirect(SITE_URL . '/admin/routes.php');
}

$edit_route = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM routes WHERE id=?");
    $stmt->bind_param("i", $eid);
    $stmt->execute();

    $edit_route = $stmt->get_result()->fetch_assoc();
}

// Filters
$schedule_filter = sanitize($conn, $_GET['schedule'] ?? '');
$search = sanitize($conn, $_GET['search'] ?? '');

$where = "WHERE 1=1";
if ($search) {
    $where .= " AND (
        r.origin LIKE '%$search%'
        OR r.destination LIKE '%$search%'
        OR r.estimated_duration LIKE '%$search%'
    )";
}

$having = '';
if ($schedule_filter === 'with') {
    $having = 'HAVING schedule_count > 0';
} elseif ($schedule_filter === 'without') {
    $having = 'HAVING schedule_count = 0';
}

$routes = $conn->query("
    SELECT
        r.*,
        COUNT(s.id) AS schedule_count
    FROM routes r
    LEFT JOIN schedules s ON s.route_id = r.id
    $where
    GROUP BY r.id
    $having
    ORDER BY r.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $admin_page_title ?> | Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= SITE_URL ?>/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container-fluid px-4 py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 style="font-family:var(--font-display); font-weight:700; margin:0;">Routes</h2>
                <p style="color:var(--text-muted); font-size:0.85rem; margin:0;">Manage bus routes</p>
            </div>
            <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#routeModal" onclick="resetForm()">
                <i class="fas fa-plus"></i> Add Route
            </button>
        </div>

        <!-- FILTERS -->
        <div class="card-custom mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Search</label>
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Origin, destination or duration..."
                        value="<?= htmlspecialchars($search) ?>"
                    >
                </div>

                <div class="col-md-3">
                    <label class="form-label">Schedules</label>
                    <select name="schedule" class="form-select">
                        <option value="">All Routes</option>
                        <option value="with" <?= $schedule_filter === 'with' ? 'selected' : '' ?>>
                            With Schedules
                        </option>
                        <option value="without" <?= $schedule_filter === 'without' ? 'selected' : '' ?>>
                            Without Schedules
                        </option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn-primary-custom w-100 justify-content-center">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>

                <div class="col-md-2">
                    <a href="routes.php" class="btn-outline-custom w-100 justify-content-center">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>

        <div class="card-custom">
            <div style="overflow-x:auto;">
                <table class="table-custom w-100">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Origin</th>
                            <th>Destination</th>
                            <th>Distance</th>
                            <th>Duration</th>
                            <th>Schedules</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($r = $routes->fetch_assoc()): ?>
                            <tr>
                                <td style="color:var(--text-muted);"><?= $r['id'] ?></td>
                                <td style="font-weight:600;"><?= htmlspecialchars($r['origin']) ?></td>
                                <td style="font-weight:600;"><?= htmlspecialchars($r['destination']) ?></td>
                                <td><?= $r['distance_km'] ?> km</td>
                                <td style="color:var(--text-muted);"><?= $r['estimated_duration'] ?? '—' ?></td>
                                <td>
                                    <?php
                                    $badge = $r['schedule_count'] > 0 ? 'status-confirmed' : 'status-pending';
                                    ?>
                                    <span class="status-badge <?= $badge ?>">
                                        <?= $r['schedule_count'] ?> schedule<?= $r['schedule_count'] != 1 ? 's' : '' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="#" onclick="openEditModal(<?= htmlspecialchars(json_encode($r)) ?>); return false;"
                                           class="btn-outline-custom" style="padding:0.3rem 0.8rem; font-size:0.8rem;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="routes.php?delete=<?= $r['id'] ?>" class="delete-btn btn-danger-custom"
                                           style="font-size:0.8rem; padding:0.3rem 0.8rem; border-radius:6px; display:inline-flex; align-items:center;">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL -->
        <div class="modal fade" id="routeModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content" style="background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius);">
                    <div class="modal-header" style="border-bottom:1px solid var(--border);">
                        <h5 class="modal-title" id="routeModalTitle" style="font-family:var(--font-heading); font-weight:700;">
                            Add Route
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form method="POST">
                            <input type="hidden" name="action" id="rAction" value="add">
                            <input type="hidden" name="route_id" id="rId">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Origin City</label>
                                    <input type="text" name="origin" id="rOrigin" class="form-control"
                                           placeholder="e.g. Mumbai" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Destination City</label>
                                    <input type="text" name="destination" id="rDestination" class="form-control"
                                           placeholder="e.g. Pune" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Distance (km)</label>
                                    <input type="number" name="distance_km" id="rDistance" class="form-control"
                                           min="1" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Estimated Duration</label>
                                    <input type="text" name="estimated_duration" id="rDuration" class="form-control"
                                           placeholder="e.g. 3h 30m">
                                </div>
                            </div>
                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="button" class="btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn-primary-custom">
                                    <i class="fas fa-save"></i> Save Route
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= SITE_URL ?>/js/main.js"></script>
    <script>
        function resetForm() {
            document.getElementById('routeModalTitle').textContent = 'Add Route';
            document.getElementById('rAction').value = 'add';
            document.getElementById('rId').value = '';
            ['rOrigin', 'rDestination', 'rDistance', 'rDuration'].forEach(id =>
                document.getElementById(id).value = ''
            );
        }

        function openEditModal(r) {
            document.getElementById('routeModalTitle').textContent = 'Edit Route';
            document.getElementById('rAction').value = 'edit';
            document.getElementById('rId').value = r.id;
            document.getElementById('rOrigin').value = r.origin;
            document.getElementById('rDestination').value = r.destination;
            document.getElementById('rDistance').value = r.distance_km;
            document.getElementById('rDuration').value = r.estimated_duration || '';
            new bootstrap.Modal(document.getElementById('routeModal')).show();
        }
    </script>
</body>
</html>