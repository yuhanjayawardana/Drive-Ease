<?php
require_once '../includes/config.php';
requireRole('admin');
$pageTitle = 'All Vehicles';
$pdo = getDB();

if ($_GET['action'] ?? '' && $_GET['vid'] ?? '') {
    $vid = (int)$_GET['vid'];
    if ($_GET['action'] === 'deactivate') {
        $pdo->prepare("UPDATE vehicles SET Status='inactive' WHERE VehicleID=?")->execute([$vid]);
        setFlash('success', 'Vehicle deactivated.');
    } elseif ($_GET['action'] === 'activate') {
        $pdo->prepare("UPDATE vehicles SET Status='available' WHERE VehicleID=?")->execute([$vid]);
        setFlash('success', 'Vehicle activated.');
    }
    redirect(SITE_URL . '/admin/vehicles.php');
}

$vehicles = $pdo->query("SELECT v.*, u.FullName as OwnerName FROM vehicles v JOIN users u ON v.OwnerID = u.UserID ORDER BY v.CreatedAt DESC")->fetchAll();

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <h4 class="fw-bold mb-4"><i class="fas fa-car me-2 text-warning"></i>All Vehicles (<?= count($vehicles) ?>)</h4>
    <div class="table-card">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr><th>#</th><th>Vehicle</th><th>Owner</th><th>Category</th><th>Daily Rate</th><th>Flash Sale</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach($vehicles as $v): ?>
            <tr>
              <td><?= $v['VehicleID'] ?></td>
              <td class="fw-semibold"><?= sanitize($v['Year'].' '.$v['Make'].' '.$v['Model']) ?></td>
              <td><?= sanitize($v['OwnerName']) ?></td>
              <td><?= ucfirst($v['Category']) ?></td>
              <td><?= formatCurrency($v['DailyRate']) ?></td>
              <td><?= $v['IsFlashSale'] ? '<span class="badge bg-danger">Active</span>' : '—' ?></td>
              <td><span class="status-badge status-<?= $v['Status'] ?>"><?= ucfirst($v['Status']) ?></span></td>
              <td>
                <a href="<?= SITE_URL ?>/vehicle-detail.php?id=<?= $v['VehicleID'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                <?php if($v['Status'] !== 'inactive'): ?>
                  <a href="?action=deactivate&vid=<?= $v['VehicleID'] ?>" class="btn btn-sm btn-outline-warning ms-1"
                     data-confirm="Deactivate this vehicle?">Deactivate</a>
                <?php else: ?>
                  <a href="?action=activate&vid=<?= $v['VehicleID'] ?>" class="btn btn-sm btn-outline-success ms-1">Activate</a>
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
