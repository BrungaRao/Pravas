<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$page_title = 'Reports';
?>

<?php
// Date filters
$from_date = sanitize($conn, $_GET['from'] ?? date('Y-m-01'));
$to_date   = sanitize($conn, $_GET['to']   ?? date('Y-m-d'));

// Revenue summary
$revenue = $conn->query("
    SELECT
        COUNT(*) as total_bookings,
        SUM(CASE WHEN booking_status='confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN booking_status='cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(CASE WHEN booking_status='confirmed' AND payment_status='paid' THEN total_fare ELSE 0 END) as revenue,
        SUM(CASE WHEN booking_status='confirmed' THEN num_seats ELSE 0 END) as total_seats
    FROM bookings
    WHERE DATE(booked_at) BETWEEN '$from_date' AND '$to_date'
")->fetch_assoc();

// Daily revenue
$daily = $conn->query("
    SELECT DATE(booked_at) as day, COUNT(*) as bookings, SUM(total_fare) as revenue
    FROM bookings
    WHERE booking_status='confirmed' AND DATE(booked_at) BETWEEN '$from_date' AND '$to_date'
    GROUP BY DATE(booked_at) ORDER BY day ASC
");

// Top routes
$top_routes = $conn->query("
    SELECT r.origin, r.destination, COUNT(bk.id) as cnt, SUM(bk.total_fare) as rev
    FROM bookings bk
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN routes r ON r.id = s.route_id
    WHERE bk.booking_status='confirmed' AND DATE(bk.booked_at) BETWEEN '$from_date' AND '$to_date'
    GROUP BY r.id ORDER BY cnt DESC LIMIT 10
");

// Top buses
$top_buses = $conn->query("
    SELECT b.bus_name, b.bus_type, COUNT(bk.id) as cnt, SUM(bk.total_fare) as rev
    FROM bookings bk
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN buses b ON b.id = s.bus_id
    WHERE bk.booking_status='confirmed' AND DATE(bk.booked_at) BETWEEN '$from_date' AND '$to_date'
    GROUP BY b.id ORDER BY cnt DESC LIMIT 10
");

// Payment methods
$payment_methods = $conn->query("
    SELECT payment_method, COUNT(*) as cnt, SUM(total_fare) as rev
    FROM bookings WHERE booking_status='confirmed' AND DATE(booked_at) BETWEEN '$from_date' AND '$to_date'
    GROUP BY payment_method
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

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
  <div>
    <h2 style="font-family:var(--font-display); font-weight:700; margin:0;">Reports</h2>
    <p style="color:var(--text-muted); font-size:0.85rem; margin:0;">Analytics & revenue overview</p>
  </div>
</div>

<!-- DATE FILTER -->
<div class="card-custom mb-4">
  <form method="GET" class="row g-3 align-items-end">
    <div class="col-md-4">
      <label class="form-label">From Date</label>
      <input type="date" name="from" class="form-control" value="<?= $from_date ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">To Date</label>
      <input type="date" name="to" class="form-control" value="<?= $to_date ?>">
    </div>
    <div class="col-md-4">
      <button type="submit" class="btn-primary-custom w-100 justify-content-center">
        <i class="fas fa-filter"></i> Apply Filter
      </button>
    </div>
  </form>
</div>

<!-- SUMMARY STATS -->
<div class="row g-3 mb-4">
  <?php
  $stats = [
    ['icon' => 'fas fa-ticket-alt', 'color' => 'orange', 'value' => number_format($revenue['total_bookings']), 'label' => 'Total Bookings'],
    ['icon' => 'fas fa-check-circle','color' => 'green',  'value' => number_format($revenue['confirmed']),      'label' => 'Confirmed'],
    ['icon' => 'fas fa-times-circle','color' => 'blue',   'value' => number_format($revenue['cancelled']),      'label' => 'Cancelled'],
    ['icon' => 'fas fa-rupee-sign',  'color' => 'yellow', 'value' => '₹'.number_format($revenue['revenue']??0),'label' => 'Revenue'],
    ['icon' => 'fas fa-chair',       'color' => 'orange', 'value' => number_format($revenue['total_seats']??0),'label' => 'Seats Sold'],
  ];
  foreach ($stats as $s): ?>
    <div class="col-6 col-md-4 col-xl">
      <div class="stat-card">
        <div class="stat-icon stat-icon-<?= $s['color'] ?>"><i class="<?= $s['icon'] ?>"></i></div>
        <div>
          <div class="stat-value" style="font-size:1.3rem;"><?= $s['value'] ?></div>
          <div class="stat-label"><?= $s['label'] ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <!-- DAILY BOOKINGS TABLE -->
  <div class="col-lg-6">
    <div class="card-custom h-100">
      <h5 style="font-weight:700; margin-bottom:1.2rem;"><i class="fas fa-calendar-alt me-2" style="color:var(--primary);"></i>Daily Summary</h5>
      <div style="overflow-y:auto; max-height:350px;">
        <table class="table-custom w-100">
          <thead><tr><th>Date</th><th>Bookings</th><th>Revenue</th></tr></thead>
          <tbody>
            <?php $total_rev = 0; while ($d = $daily->fetch_assoc()):
              $total_rev += $d['revenue']; ?>
              <tr>
                <td style="font-size:0.85rem;"><?= date('d M Y', strtotime($d['day'])) ?></td>
                <td style="font-weight:600;"><?= $d['bookings'] ?></td>
                <td style="color:var(--success); font-weight:600;">₹<?= number_format($d['revenue'], 0) ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TOP ROUTES -->
  <div class="col-lg-6">
    <div class="card-custom h-100">
      <h5 style="font-weight:700; margin-bottom:1.2rem;"><i class="fas fa-route me-2" style="color:var(--primary);"></i>Top Routes</h5>
      <table class="table-custom w-100">
        <thead><tr><th>Route</th><th>Bookings</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php while ($r = $top_routes->fetch_assoc()): ?>
            <tr>
              <td style="font-size:0.85rem;"><?= htmlspecialchars($r['origin']) ?> → <?= htmlspecialchars($r['destination']) ?></td>
              <td style="font-weight:600;"><?= $r['cnt'] ?></td>
              <td style="color:var(--success); font-weight:600;">₹<?= number_format($r['rev'], 0) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- TOP BUSES -->
  <div class="col-lg-6">
    <div class="card-custom">
      <h5 style="font-weight:700; margin-bottom:1.2rem;"><i class="fas fa-bus me-2" style="color:var(--primary);"></i>Top Buses</h5>
      <table class="table-custom w-100">
        <thead><tr><th>Bus</th><th>Type</th><th>Bookings</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php while ($b = $top_buses->fetch_assoc()): ?>
            <tr>
              <td style="font-weight:600; font-size:0.88rem;"><?= htmlspecialchars($b['bus_name']) ?></td>
              <td><span class="bus-type-badge badge-ac" style="font-size:0.7rem;"><?= $b['bus_type'] ?></span></td>
              <td><?= $b['cnt'] ?></td>
              <td style="color:var(--success); font-weight:600;">₹<?= number_format($b['rev'], 0) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- PAYMENT METHODS -->
  <div class="col-lg-6">
    <div class="card-custom">
      <h5 style="font-weight:700; margin-bottom:1.2rem;"><i class="fas fa-credit-card me-2" style="color:var(--primary);"></i>Payment Methods</h5>
      <table class="table-custom w-100">
        <thead><tr><th>Method</th><th>Count</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php while ($pm = $payment_methods->fetch_assoc()): ?>
            <tr>
              <td style="font-weight:600;"><?= $pm['payment_method'] ?></td>
              <td><?= $pm['cnt'] ?></td>
              <td style="color:var(--success); font-weight:600;">₹<?= number_format($pm['rev'], 0) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= SITE_URL ?>/js/main.js"></script>

</body>
</html>