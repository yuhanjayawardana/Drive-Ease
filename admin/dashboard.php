<?php
require_once '../includes/config.php';
requireRole('admin');
$pageTitle = 'Admin Dashboard';
$pdo = getDB();

$totalUsers    = $pdo->query("SELECT COUNT(*) FROM users WHERE Role='customer'")->fetchColumn();
$totalOwners   = $pdo->query("SELECT COUNT(*) FROM users WHERE Role='owner'")->fetchColumn();
$totalVehicles = $pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$totalRevenue  = $pdo->query("SELECT COALESCE(SUM(TotalAmount),0) FROM bookings WHERE Status IN ('completed','active')")->fetchColumn();
$pendingBook   = $pdo->query("SELECT COUNT(*) FROM bookings WHERE Status='pending'")->fetchColumn();

// Recent bookings
$recentBookings = $pdo->query("SELECT b.*, u.FullName as CustomerName, v.Make, v.Model
    FROM bookings b
    JOIN users u ON b.CustomerID = u.UserID
    JOIN vehicles v ON b.VehicleID = v.VehicleID
    ORDER BY b.CreatedAt DESC LIMIT 8")->fetchAll();

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="fw-bold mb-0"><i class="fas fa-tachometer-alt me-2 text-warning"></i>Dashboard Overview</h4>
      <span class="text-muted small"><?= date('l, d F Y') ?></span>
    </div>

    <!-- STAT CARDS -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="text-muted small mb-1">Total Customers</p>
              <h3 class="fw-bold mb-0"><?= $totalUsers ?></h3>
            </div>
            <div class="stat-icon bg-primary bg-opacity-10"><i class="fas fa-users text-primary"></i></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="text-muted small mb-1">Vehicle Owners</p>
              <h3 class="fw-bold mb-0"><?= $totalOwners ?></h3>
            </div>
            <div class="stat-icon bg-warning bg-opacity-10"><i class="fas fa-key text-warning"></i></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="text-muted small mb-1">Total Vehicles</p>
              <h3 class="fw-bold mb-0"><?= $totalVehicles ?></h3>
            </div>
            <div class="stat-icon bg-success bg-opacity-10"><i class="fas fa-car text-success"></i></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="text-muted small mb-1">Total Revenue</p>
              <h4 class="fw-bold mb-0 small"><?= formatCurrency($totalRevenue) ?></h4>
            </div>
            <div class="stat-icon bg-danger bg-opacity-10"><i class="fas fa-money-bill text-danger"></i></div>
          </div>
        </div>
      </div>
    </div>

    <?php if($pendingBook > 0): ?>
    <div class="alert alert-warning mb-4">
      <i class="fas fa-bell me-2"></i>
      <strong><?= $pendingBook ?> pending booking(s)</strong> awaiting owner action.
      <a href="bookings.php" class="alert-link ms-2">View All</a>
    </div>
    <?php endif; ?>

    <!-- RECENT BOOKINGS -->
    <div class="table-card">
      <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
        <h6 class="fw-bold mb-0">Recent Bookings</h6>
        <a href="bookings.php" class="btn btn-sm btn-outline-dark">View All</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>#ID</th><th>Customer</th><th>Vehicle</th><th>Dates</th><th>Amount</th><th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($recentBookings as $b): ?>
            <tr>
              <td>#<?= $b['BookingID'] ?></td>
              <td><?= sanitize($b['CustomerName']) ?></td>
              <td><?= sanitize($b['Make'].' '.$b['Model']) ?></td>
              <td><small><?= $b['StartDate'] ?> → <?= $b['EndDate'] ?></small></td>
              <td><?= formatCurrency($b['TotalAmount']) ?></td>
              <td><span class="status-badge status-<?= $b['Status'] ?>"><?= ucfirst($b['Status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
