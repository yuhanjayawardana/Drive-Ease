<?php
require_once '../includes/config.php';
requireRole('admin');
$pageTitle = 'All Bookings';
$pdo = getDB();

// Override booking status if admin
if ($_GET['action'] ?? '' && $_GET['bid'] ?? '') {
    $bid = (int)$_GET['bid'];
    $action = $_GET['action'];
    $allowed = ['cancel','complete'];
    if (in_array($action, $allowed)) {
        $newStatus = $action === 'cancel' ? 'cancelled' : 'completed';
        $pdo->prepare("UPDATE bookings SET Status=? WHERE BookingID=?")->execute([$newStatus, $bid]);
        setFlash('success', 'Booking updated.');
    }
    redirect(SITE_URL . '/admin/bookings.php');
}

$filter = $_GET['status'] ?? '';
$where = $filter ? "WHERE b.Status = ?" : "WHERE 1";
$params = $filter ? [$filter] : [];

$stmt = $pdo->prepare("SELECT b.*, u.FullName as CustomerName, v.Make, v.Model, ow.FullName as OwnerName
    FROM bookings b
    JOIN users u ON b.CustomerID = u.UserID
    JOIN vehicles v ON b.VehicleID = v.VehicleID
    JOIN users ow ON v.OwnerID = ow.UserID
    $where ORDER BY b.CreatedAt DESC");
$stmt->execute($params);
$bookings = $stmt->fetchAll();

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="fw-bold mb-0"><i class="fas fa-calendar me-2 text-warning"></i>All Bookings</h4>
      <div class="d-flex gap-1 flex-wrap">
        <?php foreach(['','pending','approved','active','completed','cancelled','declined'] as $s): ?>
          <a href="?status=<?= $s ?>" class="btn btn-sm <?= $filter===$s?'btn-dark':'btn-outline-secondary' ?>">
            <?= $s ? ucfirst($s) : 'All' ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="table-card">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr><th>#</th><th>Customer</th><th>Vehicle</th><th>Owner</th><th>Dates</th><th>Total</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach($bookings as $b): ?>
            <tr>
              <td>#<?= $b['BookingID'] ?></td>
              <td><?= sanitize($b['CustomerName']) ?></td>
              <td><?= sanitize($b['Make'].' '.$b['Model']) ?></td>
              <td><?= sanitize($b['OwnerName']) ?></td>
              <td><small><?= $b['StartDate'] ?><br><?= $b['EndDate'] ?></small></td>
              <td><?= formatCurrency($b['TotalAmount']) ?></td>
              <td><span class="status-badge status-<?= $b['Status'] ?>"><?= ucfirst($b['Status']) ?></span></td>
              <td>
                <?php if(!in_array($b['Status'],['cancelled','completed'])): ?>
                  <a href="?action=cancel&bid=<?= $b['BookingID'] ?>&status=<?= $filter ?>" class="btn btn-sm btn-outline-danger"
                     data-confirm="Cancel this booking?">Cancel</a>
                  <?php if($b['Status']==='active'): ?>
                    <a href="?action=complete&bid=<?= $b['BookingID'] ?>&status=<?= $filter ?>" class="btn btn-sm btn-outline-success ms-1">Complete</a>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="text-muted small">—</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
