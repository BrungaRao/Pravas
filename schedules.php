<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$admin_page_title = 'Schedules';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bus_id = (int)$_POST['bus_id'];
    $route_id = (int)$_POST['route_id'];
    $travel_date = sanitize($conn, $_POST['travel_date']);
    $departure = sanitize($conn, $_POST['departure_time']);
    $arrival = sanitize($conn, $_POST['arrival_time']);
    $fare = (float)$_POST['fare'];
    $avail_seats = (int)$_POST['available_seats'];
    $status = sanitize($conn, $_POST['status']);

    if ($action === 'add') {
        $stmt = $conn->prepare(
            "INSERT INTO schedules (bus_id, route_id, travel_date, departure_time, arrival_time, fare, available_seats, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("iisssdis", $bus_id, $route_id, $travel_date, $departure, $arrival, $fare, $avail_seats, $status);
        $stmt->execute();
        
        $_SESSION['flash_message'] = 'Schedule added.';
        $_SESSION['flash_type'] = 'success';
    } elseif ($action === 'edit') {
        $id = (int)$_POST['schedule_id'];
        $stmt = $conn->prepare(
            "UPDATE schedules SET bus_id=?, route_id=?, travel_date=?, departure_time=?, arrival_time=?, fare=?, available_seats=?, status=?
             WHERE id=?"
        );
        $stmt->bind_param("iisssdisi", $bus_id, $route_id, $travel_date, $departure, $arrival, $fare, $avail_seats, $status, $id);
        $stmt->execute();
        
        $_SESSION['flash_message'] = 'Schedule updated.';
        $_SESSION['flash_type'] = 'success';
    }
    
    redirect(SITE_URL . '/admin/schedules.php');
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM schedules WHERE id=$id");
    
    $_SESSION['flash_message'] = 'Schedule deleted.';
    $_SESSION['flash_type'] = 'success';
    
    redirect(SITE_URL . '/admin/schedules.php');
}

$edit_sch = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $edit_sch = $conn->query("SELECT * FROM schedules WHERE id=$eid")->fetch_assoc();
}

// Filters
$status_filter = sanitize($conn, $_GET['status'] ?? '');
$travel_date_filter = sanitize($conn, $_GET['travel_date'] ?? '');
$search = sanitize($conn, $_GET['search'] ?? '');

$where = "WHERE 1=1";
if ($status_filter) {
    $where .= " AND s.status='$status_filter'";
}
if ($travel_date_filter) {
    $where .= " AND s.travel_date='$travel_date_filter'";
}
if ($search) {
    $where .= " AND (
        b.bus_name LIKE '%$search%'
        OR b.bus_number LIKE '%$search%'
        OR r.origin LIKE '%$search%'
        OR r.destination LIKE '%$search%'
    )";
}

$schedules = $conn->query("
    SELECT
        s.*,
        b.bus_name,
        b.bus_number,
        r.origin,
        r.destination
    FROM schedules s
    JOIN buses b ON b.id = s.bus_id
    JOIN routes r ON r.id = s.route_id
    $where
    ORDER BY s.travel_date DESC, s.departure_time ASC
    LIMIT 200
");

$buses = $conn->query("SELECT id, bus_name, bus_number FROM buses WHERE status='active' ORDER BY bus_name");
$routes = $conn->query("SELECT id, origin, destination FROM routes ORDER BY origin");

$buses_arr = [];
while ($b = $buses->fetch_assoc()) {
    $buses_arr[] = $b;
}

$routes_arr = [];
while ($r = $routes->fetch_assoc()) {
    $routes_arr[] = $r;
}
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
                <h2 style="font-family:var(--font-display); font-weight:700; margin:0;">Schedules</h2>
                <p style="color:var(--text-muted); font-size:0.85rem; margin:0;">Manage bus schedules & fares</p>
            </div>
            <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#schModal" onclick="resetForm()">
                <i class="fas fa-plus"></i> Add Schedule
            </button>
        </div>

        <!-- FILTERS -->
        <div class="card-custom mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Bus, route, origin or destination..."
                        value="<?= htmlspecialchars($search) ?>"
                    >
                </div>

                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <?php foreach (['scheduled', 'completed', 'cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>>
                                <?= ucfirst($s) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Journey Date</label>
                    <input
                        type="date"
                        name="travel_date"
                        class="form-control"
                        value="<?= htmlspecialchars($travel_date_filter) ?>"
                    >
                </div>

                <div class="col-md-1">
                    <button type="submit" class="btn-primary-custom w-100 justify-content-center">
                        <i class="fas fa-search"></i>
                    </button>
                </div>

                <div class="col-md-1">
                    <a href="schedules.php" class="btn-primary-custom w-100 justify-content-center">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </form>
        </div>

        <div class="card-custom">
            <div style="overflow-x:auto;">
                <table class="table-custom w-100">
                    <thead>
                        <tr>
                            <th>Bus</th>
                            <th>Route</th>
                            <th>Date</th>
                            <th>Departure</th>
                            <th>Arrival</th>
                            <th>Fare</th>
                            <th>Avail.</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($s = $schedules->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600; font-size:0.88rem;">
                                        <?= htmlspecialchars($s['bus_name']) ?>
                                    </div>
                                    <div style="font-size:0.75rem; color:var(--text-muted);">
                                        <?= $s['bus_number'] ?>
                                    </div>
                                </td>
                                <td style="font-size:0.85rem;">
                                    <?= htmlspecialchars($s['origin']) ?> → <?= htmlspecialchars($s['destination']) ?>
                                </td>
                                <td style="font-size:0.85rem; color:var(--text-muted);">
                                    <?= date('d M Y', strtotime($s['travel_date'])) ?>
                                </td>
                                <td><?= date('h:i A', strtotime($s['departure_time'])) ?></td>
                                <td><?= date('h:i A', strtotime($s['arrival_time'])) ?></td>
                                <td style="color:var(--success); font-weight:700;">
                                    ₹<?= number_format($s['fare'], 0) ?>
                                </td>
                                <td><?= $s['available_seats'] ?></td>
                                <td>
                                    <?php
                                    $status_class = 'status-confirmed';
                                    if ($s['status'] === 'completed') {
                                        $status_class = 'status-pending';
                                    } elseif ($s['status'] === 'cancelled') {
                                        $status_class = 'status-cancelled';
                                    }
                                    ?>
                                    <span class="status-badge <?= $status_class ?>">
                                        <?= ucfirst($s['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="#" onclick="openEdit(<?= htmlspecialchars(json_encode($s)) ?>); return false;"
                                           class="btn-outline-custom" style="padding:0.3rem 0.8rem; font-size:0.8rem;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="schedules.php?delete=<?= $s['id'] ?>" class="delete-btn btn-danger-custom"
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
        <div class="modal fade" id="schModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content" style="background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius);">
                    <div class="modal-header" style="border-bottom:1px solid var(--border);">
                        <h5 class="modal-title" id="schModalTitle" style="font-family:var(--font-heading); font-weight:700;">
                            Add Schedule
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form method="POST">
                            <input type="hidden" name="action" id="sAction" value="add">
                            <input type="hidden" name="schedule_id" id="sId">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Bus</label>
                                    <select name="bus_id" id="sBusId" class="form-select" required>
                                        <option value="">Select Bus</option>
                                        <?php foreach ($buses_arr as $b): ?>
                                            <option value="<?= $b['id'] ?>">
                                                <?= htmlspecialchars($b['bus_name']) ?> (<?= $b['bus_number'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Route</label>
                                    <select name="route_id" id="sRouteId" class="form-select" required>
                                        <option value="">Select Route</option>
                                        <?php foreach ($routes_arr as $r): ?>
                                            <option value="<?= $r['id'] ?>">
                                                <?= htmlspecialchars($r['origin']) ?> → <?= htmlspecialchars($r['destination']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Journey Date</label>
                                    <input type="date" name="travel_date" id="sDate" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Departure Time</label>
                                    <input type="time" name="departure_time" id="sDep" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Arrival Time</label>
                                    <input type="time" name="arrival_time" id="sArr" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Fare (₹)</label>
                                    <input type="number" name="fare" id="sFare" class="form-control" min="1" step="0.01" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Available Seats</label>
                                    <input type="number" name="available_seats" id="sSeats" class="form-control" min="0" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Status</label>
                                    <select name="status" id="sStatus" class="form-select">
                                        <option value="scheduled">Scheduled</option>
                                        <option value="completed">Completed</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                </div>
                            </div>
                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="button" class="btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn-primary-custom">
                                    <i class="fas fa-save"></i> Save Schedule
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
            document.getElementById('schModalTitle').textContent = 'Add Schedule';
            document.getElementById('sAction').value = 'add';
            document.getElementById('sId').value = '';
            ['sBusId', 'sRouteId', 'sDate', 'sDep', 'sArr', 'sFare', 'sSeats'].forEach(id =>
                document.getElementById(id).value = ''
            );
            document.getElementById('sStatus').value = 'scheduled';
        }

        function openEdit(s) {
            document.getElementById('schModalTitle').textContent = 'Edit Schedule';
            document.getElementById('sAction').value = 'edit';
            document.getElementById('sId').value = s.id;
            document.getElementById('sBusId').value = s.bus_id;
            document.getElementById('sRouteId').value = s.route_id;
            document.getElementById('sDate').value = s.travel_date;
            document.getElementById('sDep').value = s.departure_time;
            document.getElementById('sArr').value = s.arrival_time;
            document.getElementById('sFare').value = s.fare;
            document.getElementById('sSeats').value = s.available_seats;
            document.getElementById('sStatus').value = s.status;
            new bootstrap.Modal(document.getElementById('schModal')).show();
        }
    </script>
</body>
</html>