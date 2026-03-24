<?php
require_once '../includes/config.php';
requireRole('owner');
$pageTitle = 'Revenue';
$pdo = getDB();
$ownerID = $_SESSION['user_id'];

$totalRev  = $pdo->prepare("SELECT COALESCE(SUM(b.TotalAmount),0) FROM bookings b JOIN vehicles v ON b.VehicleID=v.VehicleID WHERE v.OwnerID=? AND b.Status IN ('completed','active')"); $totalRev->execute([$ownerID]); $totalRev = $totalRev->fetchColumn();
$thisMonth = $pdo->prepare("SELECT COALESCE(SUM(b.TotalAmount),0) FROM bookings b JOIN vehicles v ON b.VehicleID=v.VehicleID WHERE v.OwnerID=? AND b.Status IN ('completed','active') AND MONTH(b.CreatedAt)=MONTH(NOW()) AND YEAR(b.CreatedAt)=YEAR(NOW())"); $thisMonth->execute([$ownerID]); $thisMonth = $thisMonth->fetchColumn();
$totalBookings = $pdo->prepare("SELECT COUNT(*) FROM bookings b JOIN vehicles v ON b.VehicleID=v.VehicleID WHERE v.OwnerID=? AND b.Status='completed'"); $totalBookings->execute([$ownerID]); $totalBookings = $totalBookings->fetchColumn();

$perVehicle = $pdo->prepare("SELECT v.Make, v.Model, v.Year, v.DailyRate, COUNT(b.BookingID) as total_bookings, COALESCE(SUM(b.TotalAmount),0) as revenue FROM vehicles v LEFT JOIN bookings b ON v.VehicleID=b.VehicleID AND b.Status IN ('completed','active') WHERE v.OwnerID=? GROUP BY v.VehicleID ORDER BY revenue DESC");
$perVehicle->execute([$ownerID]);
$perVehicle = $perVehicle->fetchAll();

$monthly = $pdo->prepare("SELECT DATE_FORMAT(b.CreatedAt,'%Y-%m') as mon, COUNT(*) as cnt, SUM(b.TotalAmount) as rev FROM bookings b JOIN vehicles v ON b.VehicleID=v.VehicleID WHERE v.OwnerID=? AND b.Status IN ('completed','active') GROUP BY mon ORDER BY mon DESC LIMIT 6");
$monthly->execute([$ownerID]);
$monthly = $monthly->fetchAll();

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <h4 class="fw-bold mb-4"><i class="fas fa-chart-line me-2 text-warning"></i>Revenue & Analytics</h4>

    <div class="row g-3 mb-4">
      <div class="col-sm-4">
        <div class="card border-0 shadow-sm p-3">
          <p class="text-muted small mb-1">Total Revenue</p>
          <h4 class="fw-bold text-success"><?= formatCurrency($totalRev) ?></h4>
        </div>
      </div>
      <div class="col-sm-4">
        <div class="card border-0 shadow-sm p-3">
          <p class="text-muted small mb-1">This Month</p>
          <h4 class="fw-bold"><?= formatCurrency($thisMonth) ?></h4>
        </div>
      </div>
      <div class="col-sm-4">
        <div class="card border-0 shadow-sm p-3">
          <p class="text-muted small mb-1">Completed Rentals</p>
          <h4 class="fw-bold"><?= $totalBookings ?></h4>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-6">
        <div class="table-card">
          <div class="p-3 border-bottom"><h6 class="fw-bold mb-0">Revenue by Vehicle</h6></div>
          <div class="table-responsive">
            <table class="table">
              <thead><tr><th>Vehicle</th><th>Rate/Day</th><th>Bookings</th><th>Revenue</th></tr></thead>
              <tbody>
                <?php foreach($perVehicle as $pv): ?>
                <tr>
                  <td class="fw-semibold"><?= sanitize($pv['Year'].' '.$pv['Make'].' '.$pv['Model']) ?></td>
                  <td><?= formatCurrency($pv['DailyRate']) ?></td>
                  <td><?= $pv['total_bookings'] ?></td>
                  <td class="fw-bold text-success"><?= formatCurrency($pv['revenue']) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="table-card">
          <div class="p-3 border-bottom"><h6 class="fw-bold mb-0">Monthly Summary</h6></div>
          <div class="table-responsive">
            <table class="table">
              <thead><tr><th>Month</th><th>Bookings</th><th>Revenue</th></tr></thead>
              <tbody>
                <?php foreach($monthly as $m): ?>
                <tr>
                  <td><?= date('F Y', strtotime($m['mon'].'-01')) ?></td>
                  <td><?= $m['cnt'] ?></td>
                  <td class="fw-bold"><?= formatCurrency($m['rev']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($monthly)): ?>
                <tr><td colspan="3" class="text-center text-muted py-3">No revenue data yet</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
