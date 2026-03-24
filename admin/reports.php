<?php
require_once '../includes/config.php';
requireRole('admin');
$pageTitle = 'Reports & Analytics';
$pdo = getDB();

$totalRevenue     = $pdo->query("SELECT COALESCE(SUM(TotalAmount),0) FROM bookings WHERE Status IN ('completed','active')")->fetchColumn();
$completedRentals = $pdo->query("SELECT COUNT(*) FROM bookings WHERE Status='completed'")->fetchColumn();
$avgBookingVal    = $pdo->query("SELECT COALESCE(AVG(TotalAmount),0) FROM bookings WHERE Status IN ('completed','active')")->fetchColumn();
$flashSaleRev     = $pdo->query("SELECT COALESCE(SUM(b.TotalAmount),0) FROM bookings b JOIN vehicles v ON b.VehicleID=v.VehicleID WHERE v.IsFlashSale=1 AND b.Status IN ('completed','active')")->fetchColumn();

// Monthly bookings
$monthly = $pdo->query("SELECT DATE_FORMAT(CreatedAt,'%Y-%m') as mon, COUNT(*) as cnt, SUM(TotalAmount) as rev FROM bookings WHERE Status NOT IN ('cancelled','declined') GROUP BY mon ORDER BY mon DESC LIMIT 6")->fetchAll();

// Top vehicles
$topVehicles = $pdo->query("SELECT v.Make, v.Model, v.Year, COUNT(b.BookingID) as bookings, COALESCE(SUM(b.TotalAmount),0) as revenue FROM vehicles v LEFT JOIN bookings b ON v.VehicleID=b.VehicleID AND b.Status IN ('completed','active') GROUP BY v.VehicleID ORDER BY bookings DESC LIMIT 5")->fetchAll();

// Category breakdown
$categories = $pdo->query("SELECT Category, COUNT(*) as total FROM vehicles GROUP BY Category ORDER BY total DESC")->fetchAll();

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <h4 class="fw-bold mb-4"><i class="fas fa-chart-bar me-2 text-warning"></i>Reports & Analytics</h4>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
      <div class="col-sm-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <p class="text-muted small mb-1">Total Revenue</p>
          <h4 class="fw-bold text-success mb-0"><?= formatCurrency($totalRevenue) ?></h4>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <p class="text-muted small mb-1">Completed Rentals</p>
          <h4 class="fw-bold mb-0"><?= $completedRentals ?></h4>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <p class="text-muted small mb-1">Avg. Booking Value</p>
          <h4 class="fw-bold mb-0"><?= formatCurrency($avgBookingVal) ?></h4>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <p class="text-muted small mb-1">Flash Sale Revenue</p>
          <h4 class="fw-bold text-danger mb-0"><?= formatCurrency($flashSaleRev) ?></h4>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <!-- Monthly Breakdown -->
      <div class="col-lg-7">
        <div class="table-card">
          <div class="p-3 border-bottom"><h6 class="fw-bold mb-0">Monthly Booking Summary</h6></div>
          <div class="table-responsive">
            <table class="table">
              <thead><tr><th>Month</th><th>Bookings</th><th>Revenue</th></tr></thead>
              <tbody>
                <?php foreach($monthly as $m): ?>
                <tr>
                  <td><?= date('F Y', strtotime($m['mon'].'-01')) ?></td>
                  <td><?= $m['cnt'] ?></td>
                  <td><?= formatCurrency($m['rev']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($monthly)): ?>
                <tr><td colspan="3" class="text-center text-muted">No data yet</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Category Breakdown -->
      <div class="col-lg-5">
        <div class="table-card mb-4">
          <div class="p-3 border-bottom"><h6 class="fw-bold mb-0">Vehicles by Category</h6></div>
          <div class="p-3">
            <?php foreach($categories as $c):
              $pct = $totalVehicles > 0 ? round($c['total'] / $totalVehicles * 100) : 0;
            ?>
            <div class="mb-2">
              <div class="d-flex justify-content-between small mb-1">
                <span class="fw-semibold"><?= ucfirst($c['Category']) ?></span>
                <span><?= $c['total'] ?> (<?= $pct ?>%)</span>
              </div>
              <div class="progress" style="height:8px">
                <div class="progress-bar bg-warning" style="width:<?= $pct ?>%"></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Top Vehicles -->
      <div class="col-12">
        <div class="table-card">
          <div class="p-3 border-bottom"><h6 class="fw-bold mb-0">Top Performing Vehicles</h6></div>
          <div class="table-responsive">
            <table class="table">
              <thead><tr><th>Vehicle</th><th>Total Bookings</th><th>Revenue Generated</th></tr></thead>
              <tbody>
                <?php foreach($topVehicles as $tv): ?>
                <tr>
                  <td class="fw-semibold"><?= sanitize($tv['Year'].' '.$tv['Make'].' '.$tv['Model']) ?></td>
                  <td><?= $tv['bookings'] ?></td>
                  <td><?= formatCurrency($tv['revenue']) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
