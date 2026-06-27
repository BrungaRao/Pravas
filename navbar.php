<?php
$nav_items = [
    ['icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard',  'url' => 'dashboard.php'],
    ['icon' => 'fas fa-ticket-alt',     'label' => 'Bookings',   'url' => 'bookings.php'],
    ['icon' => 'fas fa-bus',            'label' => 'Buses',      'url' => 'buses.php'],
    ['icon' => 'fas fa-route',          'label' => 'Routes',     'url' => 'routes.php'],
    ['icon' => 'fas fa-calendar-alt',   'label' => 'Schedules',  'url' => 'schedules.php'],
    ['icon' => 'fas fa-users',          'label' => 'Users',      'url' => 'users.php'],
    ['icon' => 'fas fa-chart-bar',      'label' => 'Reports',    'url' => 'reports.php'],
];

$current = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar">
  <div class="container-fluid px-4 d-flex align-items-center justify-content-between">

    <!-- Brand -->
    <a class="navbar-brand" href="dashboard.php">
      <div class="brand-icon">
        <i class="fas fa-bus"></i>
      </div>
      <span>Pravas</span>
    </a>

    <!-- Center Nav -->
    <div class="d-flex align-items-center flex-wrap gap-1">
      <?php foreach ($nav_items as $item): ?>
        <a href="<?= $item['url'] ?>"
           class="nav-link <?= $current === $item['url'] ? 'active' : '' ?>">
          <i class="<?= $item['icon'] ?>"></i>
          <span class="ms-1"><?= $item['label'] ?></span>
        </a>
      <?php endforeach; ?>
    </div>

    <!-- Right Actions -->
    <div class="d-flex align-items-center gap-2">

      <a href="<?= SITE_URL ?>/logout.php" class="btn-nav-primary">
        <i class="fas fa-sign-out-alt"></i>
        <span class="ms-1">Logout</span>
      </a>

    </div>

  </div>
</nav>