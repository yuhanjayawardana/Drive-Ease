<?php
require_once '../includes/config.php';
requireRole('owner');
$pageTitle = 'Manage Bookings';
$pdo = getDB();
$ownerID = $_SESSION['user_id'];

// Handle approve/decline/complete
if (isset($_GET['action'], $_GET['bid'])) {
    $bid    = (int)$_GET['bid'];
    $action = $_GET['action'];

    // Verify this booking belongs to this owner
    $check = $pdo->prepare("SELECT b.BookingID, b.Status, b.VehicleID, v.OwnerID, v.Make, v.Model, u.FullName as CustomerName FROM bookings b JOIN vehicles v ON b.VehicleID=v.VehicleID JOIN users u ON b.CustomerID=u.UserID WHERE b.BookingID=? AND v.OwnerID=?");
    $check->execute([$bid, $ownerID]);
    $booking = $check->fetch();

    if ($booking) {
        if ($action === 'approve' && $booking['Status'] === 'pending') {
            $pdo->prepare("UPDATE bookings SET Status='approved' WHERE BookingID=?")->execute([$bid]);
            // Block vehicle dates - update vehicle status
            $pdo->prepare("INSERT INTO notifications (UserID, Title, Message) SELECT CustomerID, 'Booking Approved', CONCAT('Your booking for ', ?) FROM bookings WHERE BookingID=?")
                ->execute([$booking['Make'].' '.$booking['Model'], $bid]);
            setFlash('success', 'Booking approved!');
        } elseif ($action === 'decline' && $booking['Status'] === 'pending') {
            $pdo->prepare("UPDATE bookings SET Status='declined' WHERE BookingID=?")->execute([$bid]);
            setFlash('success', 'Booking declined.');
        } elseif ($action === 'active' && $booking['Status'] === 'approved') {
            $pdo->prepare("UPDATE bookings SET Status='active' WHERE BookingID=?")->execute([$bid]);
            $pdo->prepare("UPDATE vehicles SET Status='rented' WHERE VehicleID=?")->execute([$booking['VehicleID']]);
            setFlash('success', 'Booking marked as active (vehicle picked up).');
        } elseif ($action === 'complete' && $booking['Status'] === 'active') {
            $pdo->prepare("UPDATE bookings SET Status='completed' WHERE BookingID=?")->execute([$bid]);
            $pdo->prepare("UPDATE vehicles SET Status='available' WHERE VehicleID=?")->execute([$booking['VehicleID']]);
            $pdo->prepare("UPDATE payments SET Status='completed' WHERE BookingID=?")->execute([$bid]);
            setFlash('success', 'Booking completed. Vehicle returned.');
        }
    }
    redirect(SITE_URL . '/owner/bookings.php');
}

$filter = $_GET['status'] ?? '';
$where = "WHERE v.OwnerID=?";
$params = [$ownerID];
if ($filter) { $where .= " AND b.Status=?"; $params[] = $filter; }

$stmt = $pdo->prepare("SELECT b.*, u.FullName as CustomerName, u.Phone as CustomerPhone, veh.Make, veh.Model, veh.Year, veh.VehicleID
    FROM bookings b
    JOIN users u ON b.CustomerID=u.UserID
    JOIN vehicles veh ON b.VehicleID=veh.VehicleID
    $where ORDER BY FIELD(b.Status,'pending','approved','active','completed','declined','cancelled'), b.CreatedAt DESC");
$stmt->execute($params);
$bookings = $stmt->fetchAll();

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="fw-bold mb-0"><i class="fas fa-calendar-alt me-2 text-warning"></i>Manage Bookings</h4>
      <div class="d-flex gap-1 flex-wrap">
        <?php foreach(['','pending','approved','active','completed','declined'] as $s): ?>
          <a href="?status=<?= $s ?>" class="btn btn-sm <?= $filter===$s?'btn-dark':'btn-outline-secondary' ?>">
            <?= $s ? ucfirst($s) : 'All' ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if(empty($bookings)): ?>
      <div class="text-center py-5 text-muted">
        <i class="fas fa-calendar fa-3x mb-3"></i>
        <p>No bookings found.</p>
      </div>
    <?php else: ?>
    <div class="row g-3">
      <?php foreach($bookings as $b): ?>
      <div class="col-12">
        <div class="card border-0 shadow-sm rounded-3">
          <div class="card-body">
            <div class="row align-items-center g-3">
              <div class="col-md-3">
                <p class="text-muted small mb-0">Vehicle</p>
                <p class="fw-bold mb-0"><?= sanitize($b['Year'].' '.$b['Make'].' '.$b['Model']) ?></p>
              </div>
              <div class="col-md-2">
                <p class="text-muted small mb-0">Customer</p>
                <p class="fw-semibold mb-0"><?= sanitize($b['CustomerName']) ?></p>
                <small class="text-muted"><?= sanitize($b['CustomerPhone']) ?></small>
              </div>
              <div class="col-md-2">
                <p class="text-muted small mb-0">Dates</p>
                <p class="mb-0 small fw-semibold"><?= $b['StartDate'] ?></p>
                <p class="mb-0 small">to <?= $b['EndDate'] ?></p>
              </div>
              <div class="col-md-2">
                <p class="text-muted small mb-0">Total</p>
                <p class="fw-bold mb-0"><?= formatCurrency($b['TotalAmount']) ?></p>
                <small class="text-muted">Deposit: <?= formatCurrency($b['DepositAmount']) ?></small>
              </div>
              <div class="col-md-1">
                <span class="status-badge status-<?= $b['Status'] ?>"><?= ucfirst($b['Status']) ?></span>
              </div>
              <div class="col-md-2 text-end">
                <?php if($b['Status'] === 'pending'): ?>
                  <a href="?action=approve&bid=<?= $b['BookingID'] ?>" class="btn btn-success btn-sm fw-bold">
                    <i class="fas fa-check me-1"></i>Approve
                  </a>
                  <a href="?action=decline&bid=<?= $b['BookingID'] ?>" class="btn btn-outline-danger btn-sm ms-1"
                     data-confirm="Decline this booking?">Decline</a>
                <?php elseif($b['Status'] === 'approved'): ?>
                  <a href="?action=active&bid=<?= $b['BookingID'] ?>" class="btn btn-primary btn-sm fw-bold">
                    <i class="fas fa-car me-1"></i>Mark Picked Up
                  </a>
                <?php elseif($b['Status'] === 'active'): ?>
                  <a href="?action=complete&bid=<?= $b['BookingID'] ?>" class="btn btn-dark btn-sm fw-bold">
                    <i class="fas fa-flag-checkered me-1"></i>Mark Returned
                  </a>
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
