<?php
require_once '../includes/config.php';
requireRole('owner');
$pageTitle = 'My Fleet';
$pdo = getDB();
$ownerID = $_SESSION['user_id'];

// Delete vehicle
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $vid = (int)$_GET['delete'];
    $check = $pdo->prepare("SELECT OwnerID FROM vehicles WHERE VehicleID=?"); $check->execute([$vid]);
    $vrow = $check->fetch();
    if ($vrow && $vrow['OwnerID'] == $ownerID) {
        $pdo->prepare("DELETE FROM vehicles WHERE VehicleID=?")->execute([$vid]);
        setFlash('success', 'Vehicle removed.');
    }
    redirect(SITE_URL . '/owner/vehicles.php');
}

// Toggle flash sale
if (isset($_GET['flash']) && is_numeric($_GET['flash'])) {
    $vid = (int)$_GET['flash'];
    $vcheck = $pdo->prepare("SELECT OwnerID, IsFlashSale, DailyRate FROM vehicles WHERE VehicleID=?"); $vcheck->execute([$vid]);
    $vrow = $vcheck->fetch();
    if ($vrow && $vrow['OwnerID'] == $ownerID) {
        if ($vrow['IsFlashSale']) {
            $pdo->prepare("UPDATE vehicles SET IsFlashSale=0 WHERE VehicleID=?")->execute([$vid]);
            $pdo->prepare("UPDATE flash_sales SET IsActive=0 WHERE VehicleID=?")->execute([$vid]);
            setFlash('success', 'Flash sale deactivated.');
        } else {
            $discount = (float)($_GET['disc'] ?? 20);
            $pdo->prepare("UPDATE vehicles SET IsFlashSale=1 WHERE VehicleID=?")->execute([$vid]);
            $pdo->prepare("INSERT INTO flash_sales (VehicleID, DiscountPercentage, StartTime, EndTime, IsActive) VALUES (?,?,NOW(),DATE_ADD(NOW(), INTERVAL 3 DAY),1)")->execute([$vid, $discount]);
            setFlash('success', 'Flash sale activated for 3 days!');
        }
    }
    redirect(SITE_URL . '/owner/vehicles.php');
}

$vehicles = $pdo->prepare("SELECT v.*,
    (SELECT ImageURL FROM vehicle_images WHERE VehicleID=v.VehicleID AND IsPrimary=1 LIMIT 1) as PrimaryImage,
    (SELECT COUNT(*) FROM bookings WHERE VehicleID=v.VehicleID AND Status IN ('pending','approved','active')) as activeBookings,
    (SELECT DiscountPercentage FROM flash_sales WHERE VehicleID=v.VehicleID AND IsActive=1 AND EndTime>NOW() LIMIT 1) as Discount
    FROM vehicles v WHERE v.OwnerID=? ORDER BY v.CreatedAt DESC");
$vehicles->execute([$ownerID]);
$vehicles = $vehicles->fetchAll();

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="fw-bold mb-0"><i class="fas fa-car me-2 text-warning"></i>My Fleet (<?= count($vehicles) ?>)</h4>
      <a href="add-vehicle.php" class="btn btn-warning fw-bold">
        <i class="fas fa-plus me-1"></i>Add Vehicle
      </a>
    </div>

    <?php if(empty($vehicles)): ?>
      <div class="text-center py-5">
        <i class="fas fa-car fa-4x text-muted mb-3"></i>
        <h5 class="text-muted">No vehicles yet</h5>
        <a href="add-vehicle.php" class="btn btn-warning mt-2">Add Your First Vehicle</a>
      </div>
    <?php else: ?>
    <div class="row g-4">
      <?php foreach($vehicles as $v): ?>
      <div class="col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm rounded-3 h-100">
          <div class="position-relative">
            <?php if($v['PrimaryImage'] && file_exists($_SERVER['DOCUMENT_ROOT'].'/driverease/'.$v['PrimaryImage'])): ?>
              <img src="<?= SITE_URL.'/'.$v['PrimaryImage'] ?>" class="card-img-top" style="height:180px;object-fit:cover;">
            <?php else: ?>
              <div class="vehicle-img-placeholder" style="height:180px"><i class="fas fa-car fa-3x"></i></div>
            <?php endif; ?>
            <?php if($v['IsFlashSale']): ?>
              <span class="badge bg-danger position-absolute top-0 end-0 m-2"><i class="fas fa-bolt me-1"></i>Flash Sale <?= $v['Discount'] ?>% OFF</span>
            <?php endif; ?>
            <span class="badge bg-dark position-absolute top-0 start-0 m-2"><?= ucfirst($v['Status']) ?></span>
          </div>
          <div class="card-body">
            <h6 class="fw-bold"><?= sanitize($v['Year'].' '.$v['Make'].' '.$v['Model']) ?></h6>
            <p class="text-muted small mb-2"><?= ucfirst($v['Category']) ?> · <?= ucfirst($v['Transmission']) ?> · <?= $v['Seats'] ?> seats</p>
            <div class="d-flex justify-content-between mb-3">
              <span class="fw-bold"><?= formatCurrency($v['DailyRate']) ?>/day</span>
              <?php if($v['activeBookings'] > 0): ?>
                <span class="badge bg-primary"><?= $v['activeBookings'] ?> active booking(s)</span>
              <?php endif; ?>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <a href="edit-vehicle.php?id=<?= $v['VehicleID'] ?>" class="btn btn-sm btn-outline-dark">
                <i class="fas fa-edit me-1"></i>Edit
              </a>
              <?php if(!$v['IsFlashSale']): ?>
                <a href="?flash=<?= $v['VehicleID'] ?>&disc=20" class="btn btn-sm btn-outline-danger"
                   data-confirm="Activate Flash Sale (20% off) for this vehicle?">
                  <i class="fas fa-bolt me-1"></i>Flash Sale
                </a>
              <?php else: ?>
                <a href="?flash=<?= $v['VehicleID'] ?>" class="btn btn-sm btn-warning"
                   data-confirm="Deactivate Flash Sale?">
                  <i class="fas fa-times me-1"></i>Stop Sale
                </a>
              <?php endif; ?>
              <a href="?delete=<?= $v['VehicleID'] ?>" class="btn btn-sm btn-outline-danger"
                 data-confirm="Delete this vehicle? This cannot be undone.">
                <i class="fas fa-trash"></i>
              </a>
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
