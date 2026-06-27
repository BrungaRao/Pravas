<?php
require_once '../includes/config.php';
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$page_title = 'Bookings';
?>

<?php
$admin_page_title = 'Bookings';
//

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $bid = (int)$_POST['booking_id'];
    $status = sanitize($conn, $_POST['status']);
    $conn->query("UPDATE bookings SET booking_status='$status' WHERE id=$bid");
    $_SESSION['flash_message'] = 'Booking status updated.';
    $_SESSION['flash_type'] = 'success';
    redirect(SITE_URL . '/admin/bookings.php');
}

// Filters
$status_filter = sanitize($conn, $_GET['status'] ?? '');
$search = sanitize($conn, $_GET['search'] ?? '');
$where = "WHERE 1=1";
if ($status_filter) $where .= " AND bk.booking_status='$status_filter'";
if ($search) $where .= " AND (bk.booking_ref LIKE '%$search%' OR u.full_name LIKE '%$search%' OR u.email LIKE '%$search%')";

$bookings = $conn->query("
    SELECT bk.*, u.full_name, u.email, r.origin, r.destination, bk.travel_date
    FROM bookings bk
    JOIN users u ON u.id = bk.user_id
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN routes r ON r.id = s.route_id
    $where
    ORDER BY bk.booked_at DESC
    LIMIT 200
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

<!-- PAGE HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
  <div>
    <h2 style="font-family:var(--font-display); font-weight:700; margin:0;">Bookings</h2>
    <p style="color:var(--text-muted); font-size:0.85rem; margin:0;">Manage all customer bookings</p>
  </div>
</div>

<!-- FILTERS -->
<div class="card-custom mb-4">
  <form method="GET" class="row g-3 align-items-end">
    <div class="col-md-5">
      <label class="form-label">Search</label>
      <input type="text" name="search" class="form-control" placeholder="Booking ref, name, or email..."
             value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Status</label>
      <select name="status" class="form-select">
        <option value="">All Statuses</option>
        <?php foreach (['confirmed', 'pending', 'cancelled'] as $s): ?>
          <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <button type="submit" class="btn-primary-custom w-100 justify-content-center">
        <i class="fas fa-filter"></i> Filter
      </button>
    </div>
    <div class="col-md-2">
      <a href="bookings.php" class="btn-outline-custom w-100 justify-content-center">
        <i class="fas fa-times"></i> Clear
      </a>
    </div>
  </form>
</div>

<!-- TABLE -->
<div class="card-custom">
  <div style="overflow-x:auto;">
    <table class="table-custom w-100">
      <thead>
        <tr>
          <th>Ref</th><th>Passenger / User</th><th>Route</th><th>Date</th>
          <th>Seats</th><th>Fare</th><th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($bk = $bookings->fetch_assoc()): ?>
          <tr>
            <td style="color:var(--primary); font-weight:600; font-family:var(--font-display); font-size:0.85rem;">
              <?= $bk['booking_ref'] ?>
            </td>
            <td>
              <div style="font-weight:600; font-size:0.88rem;"><?= htmlspecialchars($bk['passenger_name']) ?></div>
              <div style="font-size:0.75rem; color:var(--text-muted);"><?= htmlspecialchars($bk['full_name']) ?> &bull; <?= htmlspecialchars($bk['email']) ?></div>
            </td>
            <td style="font-size:0.85rem;"><?= htmlspecialchars($bk['origin']) ?> → <?= htmlspecialchars($bk['destination']) ?></td>
            <td style="font-size:0.82rem; color:var(--text-muted);"><?= date('d M Y', strtotime($bk['travel_date'])) ?></td>
            <td style="color:var(--primary); font-weight:600;"><?= $bk['seat_numbers'] ?></td>
            <td style="color:var(--success); font-weight:700;">₹<?= number_format($bk['total_fare'], 0) ?></td>
            <td><span class="status-badge status-<?= $bk['booking_status'] ?>"><?= ucfirst($bk['booking_status']) ?></span></td>
            <td>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= SITE_URL ?>/js/main.js"></script>

</body>
</html>