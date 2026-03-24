<?php
require_once '../includes/config.php';
requireRole('owner');
$pageTitle = 'Alerts';
$pdo = getDB();
$ownerID = $_SESSION['user_id'];

// Mark all read
if ($_GET['markread'] ?? '') {
    $pdo->prepare("UPDATE alerts SET IsRead=1 WHERE OwnerID=?")->execute([$ownerID]);
    setFlash('success', 'All alerts marked as read.');
    redirect(SITE_URL . '/owner/alerts.php');
}

$alerts = $pdo->prepare("SELECT a.*, CONCAT(v.Make,' ',v.Model) as VehicleName FROM alerts a JOIN vehicles v ON a.VehicleID=v.VehicleID WHERE a.OwnerID=? ORDER BY a.CreatedAt DESC");
$alerts->execute([$ownerID]);
$alerts = $alerts->fetchAll();

// Mark as read
$pdo->prepare("UPDATE alerts SET IsRead=1 WHERE OwnerID=?")->execute([$ownerID]);

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="fw-bold mb-0"><i class="fas fa-bell me-2 text-warning"></i>Alerts & Notifications (<?= count($alerts) ?>)</h4>
      <?php if(!empty($alerts)): ?>
        <a href="?markread=1" class="btn btn-outline-secondary btn-sm">Mark All Read</a>
      <?php endif; ?>
    </div>

    <?php if(empty($alerts)): ?>
      <div class="text-center py-5 text-muted">
        <i class="fas fa-bell-slash fa-4x mb-3"></i>
        <h5>No alerts</h5>
        <p>You'll be notified here when vehicles become idle or you have new booking requests.</p>
      </div>
    <?php else: ?>
    <div class="row g-3">
      <?php foreach($alerts as $a): ?>
      <div class="col-12">
        <div class="card border-0 shadow-sm rounded-3 <?= !$a['IsRead']?'border-warning border-start border-3':'' ?>">
          <div class="card-body d-flex gap-3 align-items-start">
            <div class="stat-icon <?= $a['AlertType']==='idle_vehicle'?'bg-warning bg-opacity-10':'bg-primary bg-opacity-10' ?> flex-shrink-0">
              <i class="fas <?= $a['AlertType']==='idle_vehicle'?'fa-car text-warning':'fa-bell text-primary' ?>"></i>
            </div>
            <div class="flex-grow-1">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <p class="fw-semibold mb-1"><?= sanitize($a['VehicleName']) ?></p>
                  <p class="text-muted mb-0"><?= sanitize($a['Message']) ?></p>
                </div>
                <small class="text-muted text-nowrap ms-3"><?= date('d M Y H:i', strtotime($a['CreatedAt'])) ?></small>
              </div>
              <?php if($a['AlertType'] === 'idle_vehicle'): ?>
              <div class="mt-2">
                <a href="vehicles.php" class="btn btn-warning btn-sm fw-bold">
                  <i class="fas fa-bolt me-1"></i>Activate Flash Sale
                </a>
                <a href="<?= SITE_URL ?>/vehicle-detail.php?id=<?= $a['VehicleID'] ?>" class="btn btn-outline-dark btn-sm ms-1">View Vehicle</a>
              </div>
              <?php endif; ?>
            </div>
            <?php if(!$a['IsRead']): ?>
              <span class="badge bg-warning text-dark flex-shrink-0">New</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
