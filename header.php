<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($page_title) ? "$page_title | " . SITE_NAME : SITE_NAME . " - Book Bus Tickets" ?></title>
  <meta name="description" content="Book bus tickets online with Pravas. Fast, easy, and secure bus ticket reservations across India.">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@400;500;600;700&family=Syne:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link href="<?= SITE_URL ?>/css/style.css" rel="stylesheet">
  <style>
    #page-loader {
      position: fixed; inset: 0; background: var(--bg-dark);
      display: flex; align-items: center; justify-content: center;
      z-index: 99999; transition: opacity 0.4s ease;
    }
    .loader-spinner {
      width: 50px; height: 50px; border-radius: 50%;
      border: 3px solid var(--border);
      border-top-color: var(--primary);
      animation: spin 0.8s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
  </style>
</head>
<body>
<div id="page-loader">
  <div class="d-flex flex-column align-items-center gap-3">
    <div class="loader-spinner"></div>
    <p style="color: var(--text-muted); font-size: 0.85rem; letter-spacing: 1px;">LOADING...</p>
  </div>
</div>
<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand" href="<?= SITE_URL ?>/index.php">
      <div class="brand-icon"><i class="fas fa-bus"></i></div>
      Pravas
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"
      style="border: 1px solid var(--border); background: transparent; padding: 6px 10px;">
      <i class="fas fa-bars" style="color: var(--text-primary);"></i>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav ms-auto align-items-center gap-1">
        <li class="nav-item">
          <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/index.php">
            <i class="fas fa-home me-1"></i> Home
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'search.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/search.php">
            <i class="fas fa-search me-1"></i> Search Buses
          </a>
        </li>
        <?php if (isLoggedIn()): ?>
          <li class="nav-item">
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'my-bookings.php' ? 'active' : '' ?>" href="<?= SITE_URL ?>/my-bookings.php">
              <i class="fas fa-ticket-alt me-1"></i> My Bookings
            </a>
          </li>
          <?php if (isAdmin()): ?>
            <li class="nav-item">
              <a class="nav-link" href="<?= SITE_URL ?>/admin/dashboard.php">
                <i class="fas fa-cog me-1"></i> Admin
              </a>
            </li>
          <?php endif; ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= SITE_URL ?>/logout.php">
              <i class="fas fa-sign-out-alt me-1"></i> Logout
            </a>
          </li>
          <li class="nav-item ms-2">
            <div style="background: rgba(255,107,53,0.1); border: 1px solid rgba(255,107,53,0.3); border-radius: 50px; padding: 0.4rem 1rem; font-size: 0.85rem; color: var(--primary);">
              <i class="fas fa-user me-1"></i> <?= htmlspecialchars($_SESSION['name'] ?? 'User') ?>
            </div>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= SITE_URL ?>/login.php">
              <i class="fas fa-sign-in-alt me-1"></i> Login
            </a>
          </li>
          <li class="nav-item ms-2">
            <a class="nav-link btn-nav-primary" href="<?= SITE_URL ?>/register.php">
              <i class="fas fa-user-plus me-1"></i> Register
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
