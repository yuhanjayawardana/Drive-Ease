<?php
require_once '../includes/config.php';
requireRole('owner');
$pageTitle = 'Edit Vehicle';
$pdo = getDB();
$ownerID = $_SESSION['user_id'];
$vid = (int)($_GET['id'] ?? 0);

$vstmt = $pdo->prepare("SELECT * FROM vehicles WHERE VehicleID=? AND OwnerID=?");
$vstmt->execute([$vid, $ownerID]);
$v = $vstmt->fetch();
if (!$v) { setFlash('error', 'Vehicle not found.'); redirect(SITE_URL.'/owner/vehicles.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $make        = trim($_POST['make'] ?? '');
    $model       = trim($_POST['model'] ?? '');
    $year        = (int)($_POST['year'] ?? 0);
    $category    = $_POST['category'] ?? '';
    $transmission= $_POST['transmission'] ?? '';
    $fuel        = $_POST['fuel'] ?? 'petrol';
    $seats       = (int)($_POST['seats'] ?? 4);
    $dailyRate   = (float)($_POST['daily_rate'] ?? 0);
    $deposit     = (float)($_POST['security_deposit'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $status      = $_POST['status'] ?? 'available';

    if (!$make || !$model || !$year || $dailyRate <= 0) {
        $error = 'Please fill in all required fields.';
    } else {
        $pdo->prepare("UPDATE vehicles SET Make=?,Model=?,Year=?,Category=?,Transmission=?,FuelType=?,Seats=?,DailyRate=?,SecurityDeposit=?,Description=?,Status=? WHERE VehicleID=? AND OwnerID=?")
            ->execute([$make,$model,$year,$category,$transmission,$fuel,$seats,$dailyRate,$deposit,$description,$status,$vid,$ownerID]);

        // New image
        if (!empty($_FILES['vehicle_image']['name']) && $_FILES['vehicle_image']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['vehicle_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                $filename = 'v'.$vid.'_'.time().'.'.$ext;
                $uploadDir = $_SERVER['DOCUMENT_ROOT'].'/driverease/uploads/vehicles/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                move_uploaded_file($_FILES['vehicle_image']['tmp_name'], $uploadDir.$filename);
                $pdo->prepare("UPDATE vehicle_images SET IsPrimary=0 WHERE VehicleID=?")->execute([$vid]);
                $pdo->prepare("INSERT INTO vehicle_images (VehicleID,ImageURL,IsPrimary) VALUES (?,?,1)")
                    ->execute([$vid, 'uploads/vehicles/'.$filename]);
            }
        }
        setFlash('success', 'Vehicle updated successfully!');
        redirect(SITE_URL.'/owner/vehicles.php');
    }
}
include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <h4 class="fw-bold mb-4"><i class="fas fa-edit me-2 text-warning"></i>Edit Vehicle</h4>
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="form-card">
          <?php if($error): ?>
            <div class="alert alert-danger"><?= sanitize($error) ?></div>
          <?php endif; ?>
          <form method="POST" enctype="multipart/form-data">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Make</label>
                <input type="text" name="make" class="form-control" value="<?= sanitize($v['Make']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Model</label>
                <input type="text" name="model" class="form-control" value="<?= sanitize($v['Model']) ?>" required>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Year</label>
                <input type="number" name="year" class="form-control" min="1990" max="<?= date('Y') ?>" value="<?= $v['Year'] ?>" required>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Category</label>
                <select name="category" class="form-select">
                  <?php foreach(['sedan','suv','van','bike','truck','luxury'] as $c): ?>
                    <option value="<?= $c ?>" <?= $v['Category']===$c?'selected':'' ?>><?= ucfirst($c) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Transmission</label>
                <select name="transmission" class="form-select">
                  <option value="automatic" <?= $v['Transmission']==='automatic'?'selected':'' ?>>Automatic</option>
                  <option value="manual" <?= $v['Transmission']==='manual'?'selected':'' ?>>Manual</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Seats</label>
                <input type="number" name="seats" class="form-control" min="2" max="15" value="<?= $v['Seats'] ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Fuel Type</label>
                <select name="fuel" class="form-select">
                  <?php foreach(['petrol','diesel','electric','hybrid'] as $f): ?>
                    <option value="<?= $f ?>" <?= $v['FuelType']===$f?'selected':'' ?>><?= ucfirst($f) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Daily Rate (Rs.)</label>
                <input type="number" name="daily_rate" class="form-control" step="0.01" value="<?= $v['DailyRate'] ?>" required>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Security Deposit (Rs.)</label>
                <input type="number" name="security_deposit" class="form-control" step="0.01" value="<?= $v['SecurityDeposit'] ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                  <option value="available" <?= $v['Status']==='available'?'selected':'' ?>>Available</option>
                  <option value="maintenance" <?= $v['Status']==='maintenance'?'selected':'' ?>>Maintenance</option>
                  <option value="inactive" <?= $v['Status']==='inactive'?'selected':'' ?>>Inactive</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Update Photo</label>
                <input type="file" name="vehicle_image" id="vehicle_image" class="form-control" accept="image/*">
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Description</label>
                <textarea name="description" class="form-control" rows="3"><?= sanitize($v['Description']) ?></textarea>
              </div>
            </div>
            <hr class="my-4">
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-warning fw-bold px-4">
                <i class="fas fa-save me-2"></i>Save Changes
              </button>
              <a href="vehicles.php" class="btn btn-outline-secondary px-4">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
