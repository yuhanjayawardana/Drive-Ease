<?php
require_once '../includes/config.php';
requireRole('customer');
$pageTitle = 'My Dashboard';
$pdo = getDB();
$customerID = $_SESSION['user_id'];

$totalBookings    = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE CustomerID=?"); $totalBookings->execute([$customerID]); $totalBookings = $totalBookings->fetchColumn();
$activeBookings   = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE CustomerID=? AND Status IN ('approved','active')"); $activeBookings->execute([$customerID]); $activeBookings = $activeBookings->fetchColumn();
$completedRentals = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE CustomerID=? AND Status='completed'"); $completedRentals->execute([$customerID]); $completedRentals = $completedRentals->fetchColumn();
$totalSpent       = $pdo->prepare("SELECT COALESCE(SUM(TotalAmount),0) FROM bookings WHERE CustomerID=? AND Status IN ('completed','active')"); $totalSpent->execute([$customerID]); $totalSpent = $totalSpent->fetchColumn();

$recentBookings = $pdo->prepare("SELECT b.*, v.Make, v.Model, v.Year,
    (SELECT ImageURL FROM vehicle_images WHERE VehicleID=v.VehicleID AND IsPrimary=1 LIMIT 1) as PrimaryImage
    FROM bookings b JOIN vehicles v ON b.VehicleID=v.VehicleID
    WHERE b.CustomerID=? ORDER BY b.CreatedAt DESC LIMIT 5");
$recentBookings->execute([$customerID]);
$recentBookings = $recentBookings->fetchAll();

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <h4 class="fw-bold mb-4">
      <i class="fas fa-tachometer-alt me-2 text-warning"></i>
      Welcome, <?= sanitize($_SESSION['fullname']) ?>!
    </h4>

    <!-- STATS -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <p class="text-muted small mb-1">Total Bookings</p>
          <h3 class="fw-bold mb-0"><?= $totalBookings ?></h3>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <p class="text-muted small mb-1">Active/Upcoming</p>
          <h3 class="fw-bold mb-0 text-primary"><?= $activeBookings ?></h3>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <p class="text-muted small mb-1">Completed</p>
          <h3 class="fw-bold mb-0 text-success"><?= $completedRentals ?></h3>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <p class="text-muted small mb-1">Total Spent</p>
          <h5 class="fw-bold mb-0"><?= formatCurrency($totalSpent) ?></h5>
        </div>
      </div>
    </div>

    <!-- Quick actions -->
    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <a href="<?= SITE_URL ?>/vehicles.php" class="card border-0 shadow-sm p-4 text-decoration-none text-dark d-flex flex-row align-items-center gap-3 rounded-3">
          <div class="stat-icon bg-warning bg-opacity-10 flex-shrink-0">
            <i class="fas fa-search text-warning fa-lg"></i>
          </div>
          <div>
            <h6 class="fw-bold mb-0">Browse Vehicles</h6>
            <p class="text-muted small mb-0">Find and book your next ride</p>
          </div>
        </a>
      </div>
      <div class="col-md-6">
        <a href="bookings.php" class="card border-0 shadow-sm p-4 text-decoration-none text-dark d-flex flex-row align-items-center gap-3 rounded-3">
          <div class="stat-icon bg-primary bg-opacity-10 flex-shrink-0">
            <i class="fas fa-calendar text-primary fa-lg"></i>
          </div>
          <div>
            <h6 class="fw-bold mb-0">My Bookings</h6>
            <p class="text-muted small mb-0">View and manage your bookings</p>
          </div>
        </a>
      </div>
    </div>

    <!-- Recent Bookings -->
    <div class="table-card">
      <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
        <h6 class="fw-bold mb-0">Recent Bookings</h6>
        <a href="bookings.php" class="btn btn-sm btn-outline-dark">View All</a>
      </div>
      <?php if(empty($recentBookings)): ?>
        <div class="p-5 text-center text-muted">
          <i class="fas fa-car fa-3x mb-3"></i>
          <p>No bookings yet. <a href="<?= SITE_URL ?>/vehicles.php" class="text-warning">Browse vehicles</a> to make your first booking!</p>
        </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Vehicle</th><th>Dates</th><th>Total</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach($recentBookings as $b): ?>
            <tr>
              <td class="fw-semibold"><?= sanitize($b['Year'].' '.$b['Make'].' '.$b['Model']) ?></td>
              <td><small><?= $b['StartDate'] ?> → <?= $b['EndDate'] ?></small></td>
              <td><?= formatCurrency($b['TotalAmount']) ?></td>
              <td><span class="status-badge status-<?= $b['Status'] ?>"><?= ucfirst($b['Status']) ?></span></td>
              <td>
                <?php if($b['Status']==='completed'): ?>
                  <a href="review.php?bid=<?= $b['BookingID'] ?>" class="btn btn-sm btn-outline-warning">
                    <i class="fas fa-star me-1"></i>Review
                  </a>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
