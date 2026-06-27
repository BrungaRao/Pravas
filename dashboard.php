<?php
$page_title = 'Admin Dashboard';
require_once '../includes/config.php';

// Stats
$total_bookings = $conn->query("SELECT COUNT(*) as c FROM bookings")->fetch_assoc()['c'];
$confirmed_bookings = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE booking_status='confirmed'")->fetch_assoc()['c'];
$total_revenue = $conn->query("SELECT SUM(total_fare) as t FROM bookings WHERE booking_status='confirmed' AND payment_status='paid'")->fetch_assoc()['t'];
$total_users = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='user'")->fetch_assoc()['c'];
$total_buses = $conn->query("SELECT COUNT(*) as c FROM buses WHERE status='active'")->fetch_assoc()['c'];
$total_routes = $conn->query("SELECT COUNT(*) as c FROM routes")->fetch_assoc()['c'];

// Recent bookings
$recent_bookings = $conn->query("
    SELECT bk.*, u.full_name, u.email,
           r.origin, r.destination,
           bk.travel_date
    FROM bookings bk
    JOIN users u ON u.id = bk.user_id
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN routes r ON r.id = s.route_id
    ORDER BY bk.booked_at DESC
    LIMIT 10
");

// Popular routes
$popular_routes = $conn->query("
    SELECT r.origin, r.destination, COUNT(bk.id) as booking_count, SUM(bk.total_fare) as revenue
    FROM bookings bk
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN routes r ON r.id = s.route_id
    WHERE bk.booking_status != 'cancelled'
    GROUP BY r.id ORDER BY booking_count DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard | Pravas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@600;700&family=Syne:wght@400;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="<?= SITE_URL ?>/css/style.css" rel="stylesheet">
</head>
<body>

<!-- NAVBAR -->
<?php include 'navbar.php'; ?>

<!-- MAIN CONTENT -->
<div class="container-fluid px-4 py-4">

  <!-- HEADER -->
  <div class="page-header rounded-custom px-3 py-3 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

      <div>
        <div class="page-title mb-1">Dashboard</div>
        <div class="text-muted-custom" style="font-size:0.85rem;">
          Welcome back, <?= htmlspecialchars($_SESSION['name']) ?>
        </div>
      </div>

      <div class="text-muted-custom" style="font-size:0.85rem;">
        <i class="fas fa-calendar me-1 text-primary-custom"></i>
        <?= date('l, d F Y') ?>
      </div>

    </div>
  </div>

  <!-- STATS GRID -->
  <div class="row g-3 mb-4">
    <?php
    $stats = [
      ['icon' => 'fas fa-ticket-alt', 'color' => 'orange', 'value' => number_format($total_bookings), 'label' => 'Total Bookings'],
      ['icon' => 'fas fa-check-circle', 'color' => 'green', 'value' => number_format($confirmed_bookings), 'label' => 'Confirmed'],
      ['icon' => 'fas fa-rupee-sign', 'color' => 'blue', 'value' => '₹' . number_format($total_revenue ?? 0), 'label' => 'Revenue'],
      ['icon' => 'fas fa-users', 'color' => 'yellow', 'value' => number_format($total_users), 'label' => 'Users'],
      ['icon' => 'fas fa-bus', 'color' => 'orange', 'value' => number_format($total_buses), 'label' => 'Buses'],
      ['icon' => 'fas fa-route', 'color' => 'green', 'value' => number_format($total_routes), 'label' => 'Routes'],
    ];

    foreach ($stats as $s): ?>
      <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card h-100">
          <div class="stat-icon stat-icon-<?= $s['color'] ?>">
            <i class="<?= $s['icon'] ?>"></i>
          </div>
          <div>
            <div class="stat-value"><?= $s['value'] ?></div>
            <div class="stat-label"><?= $s['label'] ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- MAIN CONTENT -->
  <div class="row g-4">

    <!-- RECENT BOOKINGS -->
    <div class="col-lg-8">
      <div class="card-custom h-100">

        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="mb-0 fw-bold">
            <i class="fas fa-clock me-2 text-primary-custom"></i>
            Recent Bookings
          </h5>

          <a href="bookings.php" class="text-primary-custom small">
            View All →
          </a>
        </div>

        <div class="table-responsive">
          <table class="table-custom w-100">
            <thead>
              <tr>
                <th>Ref</th>
                <th>Passenger</th>
                <th>Route</th>
                <th>Date</th>
                <th>Amount</th>
                <th>Status</th>
              </tr>
            </thead>

            <tbody>
              <?php while ($bk = $recent_bookings->fetch_assoc()): ?>
                <tr>
                  <td class="text-primary-custom fw-bold">
                    <?= $bk['booking_ref'] ?>
                  </td>

                  <td>
                    <div class="fw-semibold"><?= htmlspecialchars($bk['full_name']) ?></div>
                    <div class="text-muted-custom small">
                      <?= htmlspecialchars($bk['email']) ?>
                    </div>
                  </td>

                  <td class="text-secondary-custom">
                    <?= htmlspecialchars($bk['origin']) ?> → <?= htmlspecialchars($bk['destination']) ?>
                  </td>

                  <td class="text-muted-custom">
                    <?= date('d M Y', strtotime($bk['travel_date'])) ?>
                  </td>

                  <td class="text-primary-custom fw-bold">
                    ₹<?= number_format($bk['total_fare'], 0) ?>
                  </td>

                  <td>
                    <span class="status-badge status-<?= $bk['booking_status'] ?>">
                      <?= ucfirst($bk['booking_status']) ?>
                    </span>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

      </div>
    </div>

    <!-- POPULAR ROUTES -->
    <div class="col-lg-4">
      <div class="card-custom h-100">

        <h5 class="mb-3 fw-bold">
          <i class="fas fa-fire me-2 text-primary-custom"></i>
          Popular Routes
        </h5>

        <?php while ($route = $popular_routes->fetch_assoc()): ?>
          <div class="mb-3 pb-3 border-bottom border-custom">

            <div class="d-flex justify-content-between align-items-center">
              <div class="fw-semibold small">
                <?= htmlspecialchars($route['origin']) ?> → <?= htmlspecialchars($route['destination']) ?>
              </div>

              <div class="text-success fw-bold small">
                ₹<?= number_format($route['revenue'] ?? 0) ?>
              </div>
            </div>

            <div class="d-flex align-items-center mt-2">
              <div class="flex-grow-1 me-2" style="height:4px;background:var(--border);border-radius:4px;overflow:hidden;">
                <div style="height:100%;width:<?= min(100, $route['booking_count'] * 10) ?>%;background:var(--gradient-primary);"></div>
              </div>

              <small class="text-muted-custom">
                <?= $route['booking_count'] ?> bookings
              </small>
            </div>

          </div>
        <?php endwhile; ?>

      </div>
    </div>

  </div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= SITE_URL ?>/js/main.js"></script>
</body>
</html>