<?php
require_once '../includes/config.php';
requireRole('customer');
$pageTitle = 'My Bookings';
$pdo = getDB();
$customerID = $_SESSION['user_id'];

// Cancel booking
if (isset($_GET['cancel'], $_GET['bid'])) {
    $bid = (int)$_GET['bid'];
    $check = $pdo->prepare("SELECT * FROM bookings WHERE BookingID=? AND CustomerID=? AND Status IN ('pending','approved')");
    $check->execute([$bid, $customerID]);
    if ($check->fetch()) {
        $pdo->prepare("UPDATE bookings SET Status='cancelled' WHERE BookingID=?")->execute([$bid]);
        setFlash('success', 'Booking cancelled.');
    }
    redirect(SITE_URL . '/customer/bookings.php');
}

$filter = $_GET['status'] ?? '';
$where = "WHERE b.CustomerID=?";
$params = [$customerID];
if ($filter) { $where .= " AND b.Status=?"; $params[] = $filter; }

$stmt = $pdo->prepare("SELECT b.*, v.Make, v.Model, v.Year, u.FullName as OwnerName, u.Phone as OwnerPhone,
    (SELECT ImageURL FROM vehicle_images WHERE VehicleID=v.VehicleID AND IsPrimary=1 LIMIT 1) as PrimaryImage,
    (SELECT ReviewID FROM reviews WHERE BookingID=b.BookingID LIMIT 1) as HasReview
    FROM bookings b
    JOIN vehicles v ON b.VehicleID=v.VehicleID
    JOIN users u ON v.OwnerID=u.UserID
    $where ORDER BY b.CreatedAt DESC");
$stmt->execute($params);
$bookings = $stmt->fetchAll();

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="fw-bold mb-0"><i class="fas fa-calendar-check me-2 text-warning"></i>My Bookings</h4>
      <div class="d-flex gap-1 flex-wrap">
        <?php foreach(['','pending','approved','active','completed','cancelled','declined'] as $s): ?>
          <a href="?status=<?= $s ?>" class="btn btn-sm <?= $filter===$s?'btn-dark':'btn-outline-secondary' ?>">
            <?= $s ? ucfirst($s) : 'All' ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if(empty($bookings)): ?>
      <div class="text-center py-5 text-muted">
        <i class="fas fa-calendar fa-4x mb-3"></i>
        <h5>No bookings found</h5>
        <a href="<?= SITE_URL ?>/vehicles.php" class="btn btn-warning mt-2">Browse Vehicles</a>
      </div>
    <?php else: ?>
    <div class="row g-3">
      <?php foreach($bookings as $b): ?>
      <div class="col-12">
        <div class="card border-0 shadow-sm rounded-3">
          <div class="card-body">
            <div class="row g-3 align-items-center">
              <div class="col-md-1">
                <?php if($b['PrimaryImage'] && file_exists($_SERVER['DOCUMENT_ROOT'].'/driverease/'.$b['PrimaryImage'])): ?>
                  <img src="<?= SITE_URL.'/'.$b['PrimaryImage'] ?>" class="rounded-2 w-100" style="height:60px;object-fit:cover;">
                <?php else: ?>
                  <div class="bg-light rounded-2 d-flex align-items-center justify-content-center" style="height:60px">
                    <i class="fas fa-car text-muted"></i>
                  </div>
                <?php endif; ?>
              </div>
              <div class="col-md-3">
                <p class="fw-bold mb-0"><?= sanitize($b['Year'].' '.$b['Make'].' '.$b['Model']) ?></p>
                <small class="text-muted">Owner: <?= sanitize($b['OwnerName']) ?></small>
              </div>
              <div class="col-md-2">
                <p class="text-muted small mb-0">Rental Dates</p>
                <p class="fw-semibold mb-0 small"><?= $b['StartDate'] ?></p>
                <p class="text-muted small mb-0">to <?= $b['EndDate'] ?></p>
              </div>
              <div class="col-md-2">
                <p class="text-muted small mb-0">Total</p>
                <p class="fw-bold mb-0"><?= formatCurrency($b['TotalAmount']) ?></p>
                <small class="text-muted">Deposit: <?= formatCurrency($b['DepositAmount']) ?></small>
              </div>
              <div class="col-md-2">
                <span class="status-badge status-<?= $b['Status'] ?>"><?= ucfirst($b['Status']) ?></span>
                <p class="text-muted small mt-1 mb-0"><?= date('d M Y', strtotime($b['CreatedAt'])) ?></p>
              </div>
              <div class="col-md-2 text-end">
                <?php if(in_array($b['Status'],['pending','approved'])): ?>
                  <a href="?cancel=1&bid=<?= $b['BookingID'] ?>" class="btn btn-sm btn-outline-danger"
                     data-confirm="Cancel this booking?">Cancel</a>
                <?php elseif($b['Status']==='completed' && !$b['HasReview']): ?>
                  <a href="review.php?bid=<?= $b['BookingID'] ?>" class="btn btn-sm btn-warning fw-bold">
                    <i class="fas fa-star me-1"></i>Leave Review
                  </a>
                <?php elseif($b['Status']==='completed' && $b['HasReview']): ?>
                  <span class="text-success small"><i class="fas fa-check me-1"></i>Reviewed</span>
                <?php else: ?>
                  <span class="text-muted small">—</span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
