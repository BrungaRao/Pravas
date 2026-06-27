<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$admin_page_title = 'Users';
?>

<?php
$admin_page_title = 'Users';

// Handle role change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $uid  = (int)$_POST['user_id'];
    $role = sanitize($conn, $_POST['role']);
    $conn->query("UPDATE users SET role='$role' WHERE id=$uid");
    $_SESSION['flash_message'] = 'User role updated.';
    $_SESSION['flash_type'] = 'success';
    redirect(SITE_URL . '/admin/users.php');
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id !== (int)$_SESSION['user_id']) {
        $conn->query("DELETE FROM users WHERE id=$id AND role!='admin'");
        $_SESSION['flash_message'] = 'User deleted.';
        $_SESSION['flash_type'] = 'success';
    }
    redirect(SITE_URL . '/admin/users.php');
}

$search = sanitize($conn, $_GET['search'] ?? '');
$where = $search ? "WHERE full_name LIKE '%$search%' OR email LIKE '%$search%'" : '';

$users = $conn->query("
    SELECT u.*, COUNT(bk.id) as booking_count, SUM(bk.total_fare) as total_spent
    FROM users u
    LEFT JOIN bookings bk ON bk.user_id = u.id AND bk.booking_status = 'confirmed'
    $where
    GROUP BY u.id ORDER BY u.created_at DESC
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
    <h2 style="font-family:var(--font-display); font-weight:700; margin:0;">Users</h2>
    <p style="color:var(--text-muted); font-size:0.85rem; margin:0;">Manage registered users</p>
  </div>
</div>

<!-- SEARCH -->
<div class="card-custom mb-4">
  <form method="GET" class="row g-3 align-items-end">
    <div class="col-md-6">
      <label class="form-label">Search Users</label>
      <input type="text" name="search" class="form-control" placeholder="Name or email..."
             value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn-primary-custom w-100 justify-content-center">
        <i class="fas fa-search"></i> Search
      </button>
    </div>
    <div class="col-md-3">
      <a href="users.php" class="btn-outline-custom w-100 justify-content-center">
        <i class="fas fa-times"></i> Clear
      </a>
    </div>
  </form>
</div>

<div class="card-custom">
  <div style="overflow-x:auto;">
    <table class="table-custom w-100">
      <thead>
        <tr><th>User</th><th>Phone</th><th>Bookings</th><th>Total Spent</th><th>Joined</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php while ($u = $users->fetch_assoc()): ?>
          <tr>
            <td>
              <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:36px; height:36px; border-radius:50%; background:rgba(255,107,53,0.15); display:flex; align-items:center; justify-content:center; color:var(--primary); font-weight:700; font-size:0.85rem; flex-shrink:0;">
                  <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                </div>
                <div>
                  <div style="font-weight:600; font-size:0.88rem;"><?= htmlspecialchars($u['full_name']) ?></div>
                  <div style="font-size:0.75rem; color:var(--text-muted);"><?= htmlspecialchars($u['email']) ?></div>
                </div>
              </div>
            </td>
            <td style="color:var(--text-muted); font-size:0.85rem;"><?= $u['phone'] ?? '—' ?></td>
            <td style="font-weight:600;"><?= $u['booking_count'] ?></td>
            <td style="color:var(--success); font-weight:600;">₹<?= number_format($u['total_spent'] ?? 0, 0) ?></td>
            <td style="font-size:0.82rem; color:var(--text-muted);"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ($u['id'] !== (int)$_SESSION['user_id'] && $u['role'] !== 'admin'): ?>
                <a href="users.php?delete=<?= $u['id'] ?>" class="delete-btn btn-danger-custom"
                   style="font-size:0.78rem; padding:0.3rem 0.8rem; border-radius:6px; display:inline-flex; align-items:center; gap:4px;">
                  <i class="fas fa-trash"></i> Delete
                </a>
              <?php else: ?>
                <span style="font-size:0.78rem; color:var(--text-muted);">—</span>
              <?php endif; ?>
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
