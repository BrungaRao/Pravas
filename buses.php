<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$page_title = 'Buses';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $bus_name    = sanitize($conn, $_POST['bus_name']);
        $bus_number  = sanitize($conn, $_POST['bus_number']);
        $bus_type    = sanitize($conn, $_POST['bus_type']);
        $total_seats = (int)$_POST['total_seats'];
        $amenities   = sanitize($conn, $_POST['amenities']);
        $status      = sanitize($conn, $_POST['status']);

        if ($action === 'add') {
            $stmt = $conn->prepare("INSERT INTO buses (bus_name, bus_number, bus_type, total_seats, amenities, status) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param("sssiss", $bus_name, $bus_number, $bus_type, $total_seats, $amenities, $status);
            $msg = 'Bus added successfully.';
        } else {
            $id = (int)$_POST['bus_id'];
            $stmt = $conn->prepare("UPDATE buses SET bus_name=?, bus_number=?, bus_type=?, total_seats=?, amenities=?, status=? WHERE id=?");
            $stmt->bind_param("sssissi", $bus_name, $bus_number, $bus_type, $total_seats, $amenities, $status, $id);
            $msg = 'Bus updated successfully.';
        }

        $stmt->execute();
        $_SESSION['flash_message'] = $msg;
        $_SESSION['flash_type']    = 'success';
        redirect(SITE_URL . '/admin/buses.php');
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM buses WHERE id=$id");
    $_SESSION['flash_message'] = 'Bus deleted.';
    $_SESSION['flash_type']    = 'success';
    redirect(SITE_URL . '/admin/buses.php');
}

// Fetch for edit
$edit_bus = null;
if (isset($_GET['edit'])) {
    $eid      = (int)$_GET['edit'];
    $edit_bus = $conn->query("SELECT * FROM buses WHERE id=$eid")->fetch_assoc();
}

// Filters
$status_filter = sanitize($conn, $_GET['status'] ?? '');
$search        = sanitize($conn, $_GET['search'] ?? '');

$where = "WHERE 1=1";

if ($status_filter) {
    $where .= " AND status='$status_filter'";
}

if ($search) {
    $where .= " AND (
        bus_name LIKE '%$search%'
        OR bus_number LIKE '%$search%'
        OR bus_type LIKE '%$search%'
        OR amenities LIKE '%$search%'
    )";
}

$buses = $conn->query("
    SELECT *
    FROM buses
    $where
    ORDER BY id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> | Pravas Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= SITE_URL ?>/css/style.css" rel="stylesheet">
</head>

<body>
    <?php include 'navbar.php'; ?>

    <div class="container-fluid px-4 py-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <h2 style="font-family:var(--font-display); font-weight:700; margin:0;">Buses</h2>
                <p style="color:var(--text-muted); font-size:0.85rem; margin:0;">Manage bus fleet</p>
            </div>
            <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#busModal" onclick="resetForm()">
                <i class="fas fa-plus"></i> Add New Bus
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
                        placeholder="Bus name, number, type or amenities..."
                        value="<?= htmlspecialchars($search) ?>"
                    >
                </div>

                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <?php foreach (['active', 'inactive', 'maintenance'] as $s): ?>
                            <option
                                value="<?= $s ?>"
                                <?= $status_filter === $s ? 'selected' : '' ?>
                            >
                                <?= ucfirst($s) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <button
                        type="submit"
                        class="btn-primary-custom w-100 justify-content-center"
                    >
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>

                <div class="col-md-2">
                    <a
                        href="buses.php"
                        class="btn-outline-custom w-100 justify-content-center"
                    >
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
                            <th>Bus Name</th>
                            <th>Number</th>
                            <th>Type</th>
                            <th>Seats</th>
                            <th>Amenities</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($bus = $buses->fetch_assoc()): ?>
                            <tr>
                                <td style="font-weight:600;"><?= htmlspecialchars($bus['bus_name']) ?></td>
                                <td style="color:var(--text-muted);"><?= $bus['bus_number'] ?></td>
                                <td>
                                    <?php
                                    $badge = 'badge-nonac';
                                    if (str_contains($bus['bus_type'], 'AC') && !str_contains($bus['bus_type'], 'Non')) {
                                        $badge = 'badge-ac';
                                    }
                                    if (str_contains($bus['bus_type'], 'Sleeper')) {
                                        $badge = 'badge-sleeper';
                                    }
                                    if ($bus['bus_type'] === 'Luxury') {
                                        $badge = 'badge-luxury';
                                    }
                                    ?>
                                    <span class="bus-type-badge <?= $badge ?>"><?= $bus['bus_type'] ?></span>
                                </td>
                                <td><?= $bus['total_seats'] ?></td>
                                <td style="font-size:0.8rem; color:var(--text-muted); max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                    <?= htmlspecialchars($bus['amenities']) ?>
                                </td>
                                <td>
                                    <?php
                                    $status_class = 'status-pending';
                                    if ($bus['status'] === 'active') {
                                        $status_class = 'status-confirmed';
                                    } elseif ($bus['status'] === 'inactive') {
                                        $status_class = 'status-cancelled';
                                    }
                                    ?>
                                    <span class="status-badge <?= $status_class ?>">
                                        <?= ucfirst($bus['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="buses.php?edit=<?= $bus['id'] ?>" class="btn-outline-custom" style="padding:0.3rem 0.8rem; font-size:0.8rem;"
                                           onclick="openEditModal(<?= htmlspecialchars(json_encode($bus)) ?>); return false;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="buses.php?delete=<?= $bus['id'] ?>" class="delete-btn btn-danger-custom" style="font-size:0.8rem; padding:0.3rem 0.8rem; border-radius:6px; display:inline-flex; align-items:center;">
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

        <!-- ADD/EDIT MODAL -->
        <div class="modal fade" id="busModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content" style="background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius);">
                    <div class="modal-header" style="border-bottom:1px solid var(--border);">
                        <h5 class="modal-title" id="busModalTitle" style="font-family:var(--font-heading); font-weight:700;">Add New Bus</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" id="busForm">
                            <input type="hidden" name="action" id="formAction" value="add">
                            <input type="hidden" name="bus_id" id="busId">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Bus Name</label>
                                    <input type="text" name="bus_name" id="fBusName" class="form-control" placeholder="e.g. Shivneri Express" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Bus Number</label>
                                    <input type="text" name="bus_number" id="fBusNumber" class="form-control" placeholder="e.g. MH01AB1234" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Bus Type</label>
                                    <select name="bus_type" id="fBusType" class="form-select" required>
                                        <?php foreach (['AC Seater', 'AC Sleeper', 'Non-AC Seater', 'Non-AC Sleeper', 'Luxury'] as $t): ?>
                                            <option><?= $t ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Total Seats</label>
                                    <input type="number" name="total_seats" id="fTotalSeats" class="form-control" min="10" max="60" value="40" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Status</label>
                                    <select name="status" id="fStatus" class="form-select">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="maintenance">Maintenance</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Amenities (comma separated)</label>
                                    <input type="text" name="amenities" id="fAmenities" class="form-control"
                                           placeholder="e.g. WiFi, Charging Point, Water Bottle, Blanket">
                                </div>
                            </div>
                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="button" class="btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn-primary-custom"><i class="fas fa-save"></i> Save Bus</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function resetForm() {
                document.getElementById('busModalTitle').textContent = 'Add New Bus';
                document.getElementById('formAction').value = 'add';
                document.getElementById('busId').value = '';
                ['fBusName', 'fBusNumber', 'fAmenities'].forEach(id => document.getElementById(id).value = '');
                document.getElementById('fTotalSeats').value = '40';
                document.getElementById('fBusType').value = 'AC Seater';
                document.getElementById('fStatus').value = 'active';
            }

            function openEditModal(bus) {
                document.getElementById('busModalTitle').textContent = 'Edit Bus';
                document.getElementById('formAction').value = 'edit';
                document.getElementById('busId').value = bus.id;
                document.getElementById('fBusName').value = bus.bus_name;
                document.getElementById('fBusNumber').value = bus.bus_number;
                document.getElementById('fBusType').value = bus.bus_type;
                document.getElementById('fTotalSeats').value = bus.total_seats;
                document.getElementById('fAmenities').value = bus.amenities;
                document.getElementById('fStatus').value = bus.status;
                var modal = new bootstrap.Modal(document.getElementById('busModal'));
                modal.show();
            }

            <?php if ($edit_bus): ?>
                document.addEventListener('DOMContentLoaded', function() {
                    openEditModal(<?= json_encode($edit_bus) ?>);
                });
            <?php endif; ?>
        </script>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= SITE_URL ?>/js/main.js"></script>
</body>
</html>