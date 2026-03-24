<?php
require_once '../includes/config.php';
requireRole('owner');
$pageTitle = 'Owner Dashboard';
$pdo = getDB();
$ownerID = $_SESSION['user_id'];

checkIdleVehicles();

$myVehicles   = $pdo->prepare("SELECT COUNT(*) FROM vehicles WHERE OwnerID=?"); $myVehicles->execute([$ownerID]); $myVehicles = $myVehicles->fetchColumn();
$pendingBooks = $pdo->prepare("SELECT COUNT(*) FROM bookings b JOIN vehicles v ON b.VehicleID=v.VehicleID WHERE v.OwnerID=? AND b.Status='pending'"); $pendingBooks->execute([$ownerID]); $pendingBooks = $pendingBooks->fetchColumn();
$activeBooks  = $pdo->prepare("SELECT COUNT(*) FROM bookings b JOIN vehicles v ON b.VehicleID=v.VehicleID WHERE v.OwnerID=? AND b.Status='active'"); $activeBooks->execute([$ownerID]); $activeBooks = $activeBooks->fetchColumn();
$totalRevenue = $pdo->prepare("SELECT COALESCE(SUM(b.TotalAmount),0) FROM bookings b JOIN vehicles v ON b.VehicleID=v.VehicleID WHERE v.OwnerID=? AND b.Status IN ('completed','active')"); $totalRevenue->execute([$ownerID]); $totalRevenue = $totalRevenue->fetchColumn();
$unreadAlerts = getUnreadAlerts($ownerID);

// Recent bookings
$recentStmt = $pdo->prepare("SELECT b.*, u.FullName as CustomerName, veh.Make, veh.Model FROM bookings b JOIN users u ON b.CustomerID=u.UserID JOIN vehicles veh ON b.VehicleID=veh.VehicleID WHERE veh.OwnerID=? ORDER BY b.CreatedAt DESC LIMIT 6");
$recentStmt->execute([$ownerID]);
$recentBookings = $recentStmt->fetchAll();

// My fleet
$fleetStmt = $pdo->prepare("SELECT v.*, (SELECT COUNT(*) FROM bookings WHERE VehicleID=v.VehicleID AND Status IN ('pending','approved','active')) as activeBookings FROM vehicles v WHERE v.OwnerID=? ORDER BY v.CreatedAt DESC LIMIT 5");
$fleetStmt->execute([$ownerID]);
$fleet = $fleetStmt->fetchAll();

// Unread alerts
$alertsStmt = $pdo->prepare("SELECT * FROM alerts WHERE OwnerID=? AND IsRead=0 ORDER BY CreatedAt DESC LIMIT 3");
$alertsStmt->execute([$ownerID]);
$alerts = $alertsStmt->fetchAll();

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="fw-bold mb-0"><i class="fas fa-tachometer-alt me-2 text-warning"></i>Owner Dashboard</h4>
      <a href="<?= SITE_URL ?>/owner/add-vehicle.php" class="btn btn-warning fw-bold">
        <i class="fas fa-plus me-1"></i>Add Vehicle
      </a>
    </div>

    <!-- STATS -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="text-muted small mb-1">My Vehicles</p>
              <h3 class="fw-bold mb-0"><?= $myVehicles ?></h3>
            </div>
            <div class="stat-icon bg-success bg-opacity-10"><i class="fas fa-car text-success fa-lg"></i></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="text-muted small mb-1">Pending Requests</p>
              <h3 class="fw-bold mb-0 <?= $pendingBooks>0?'text-warning':'' ?>"><?= $pendingBooks ?></h3>
            </div>
            <div class="stat-icon bg-warning bg-opacity-10"><i class="fas fa-clock text-warning fa-lg"></i></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="text-muted small mb-1">Active Rentals</p>
              <h3 class="fw-bold mb-0 text-primary"><?= $activeBooks ?></h3>
            </div>
            <div class="stat-icon bg-primary bg-opacity-10"><i class="fas fa-car-side text-primary fa-lg"></i></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card stat-card p-3 border-0 shadow-sm">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <p class="text-muted small mb-1">Total Revenue</p>
              <h5 class="fw-bold mb-0 text-success"><?= formatCurrency($totalRevenue) ?></h5>
            </div>
            <div class="stat-icon bg-danger bg-opacity-10"><i class="fas fa-money-bill text-danger fa-lg"></i></div>
          </div>
        </div>
      </div>
    </div>

    <!-- ALERTS BANNER -->
    <?php if(!empty($alerts)): ?>
    <div class="mb-4">
      <?php foreach($alerts as $a): ?>
      <div class="alert alert-idle d-flex justify-content-between align-items-center mb-2">
        <span><i class="fas fa-bell me-2 text-warning"></i><?= sanitize($a['Message']) ?></span>
        <div>
          <a href="vehicles.php" class="btn btn-warning btn-sm fw-bold me-2">
            <i class="fas fa-bolt me-1"></i>Flash Sale
          </a>
          <a href="alerts.php" class="btn btn-outline-secondary btn-sm">View All</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- Recent Bookings -->
      <div class="col-lg-7">
        <div class="table-card">
          <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
            <h6 class="fw-bold mb-0">Recent Booking Requests</h6>
            <a href="bookings.php" class="btn btn-sm btn-outline-dark">View All</a>
          </div>
          <?php if(empty($recentBookings)): ?>
            <div class="p-4 text-center text-muted"><i class="fas fa-calendar fa-2x mb-2"></i><p>No bookings yet</p></div>
          <?php else: ?>
          <div class="table-responsive">
            <table class="table">
              <thead><tr><th>Customer</th><th>Vehicle</th><th>Dates</th><th>Status</th><th></th></tr></thead>
              <tbody>
                <?php foreach($recentBookings as $b): ?>
                <tr>
                  <td><?= sanitize($b['CustomerName']) ?></td>
                  <td><?= sanitize($b['Make'].' '.$b['Model']) ?></td>
                  <td><small><?= $b['StartDate'] ?><br><?= $b['EndDate'] ?></small></td>
                  <td><span class="status-badge status-<?= $b['Status'] ?>"><?= ucfirst($b['Status']) ?></span></td>
                  <td>
                    <?php if($b['Status']==='pending'): ?>
                    <a href="bookings.php?bid=<?= $b['BookingID'] ?>&action=approve" class="btn btn-xs btn-success btn-sm">Approve</a>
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

      <!-- My Fleet -->
      <div class="col-lg-5">
        <div class="table-card">
          <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
            <h6 class="fw-bold mb-0">My Fleet</h6>
            <a href="vehicles.php" class="btn btn-sm btn-outline-dark">Manage</a>
          </div>
          <?php if(empty($fleet)): ?>
            <div class="p-4 text-center text-muted">
              <i class="fas fa-car fa-2x mb-2"></i>
              <p>No vehicles yet</p>
              <a href="add-vehicle.php" class="btn btn-warning btn-sm">Add First Vehicle</a>
            </div>
          <?php else: ?>
          <ul class="list-group list-group-flush">
            <?php foreach($fleet as $fv): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <div>
                <p class="fw-semibold mb-0 small"><?= sanitize($fv['Year'].' '.$fv['Make'].' '.$fv['Model']) ?></p>
                <small class="text-muted"><?= formatCurrency($fv['DailyRate']) ?>/day</small>
              </div>
              <div class="text-end">
                <span class="status-badge status-<?= $fv['Status'] ?>"><?= ucfirst($fv['Status']) ?></span>
                <?php if($fv['IsFlashSale']): ?>
                  <br><small class="text-danger fw-bold"><i class="fas fa-bolt"></i> Flash Sale</small>
                <?php endif; ?>
              </div>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
