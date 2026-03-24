<?php
require_once '../includes/config.php';
requireRole('owner');
$pageTitle = 'Add Vehicle';
$pdo = getDB();
$ownerID = $_SESSION['user_id'];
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

    if (!$make || !$model || !$year || !$category || !$transmission || $dailyRate <= 0 || $deposit < 0) {
        $error = 'Please fill in all required fields correctly.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO vehicles (OwnerID, Make, Model, Year, Category, Transmission, FuelType, Seats, DailyRate, SecurityDeposit, Description) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$ownerID, $make, $model, $year, $category, $transmission, $fuel, $seats, $dailyRate, $deposit, $description]);
        $vehicleID = $pdo->lastInsertId();

        // Handle image upload
        if (!empty($_FILES['vehicle_image']['name']) && $_FILES['vehicle_image']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['vehicle_image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp'];
            if (in_array($ext, $allowed)) {
                $filename = 'v' . $vehicleID . '_' . time() . '.' . $ext;
                $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/driverease/uploads/vehicles/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                move_uploaded_file($_FILES['vehicle_image']['tmp_name'], $uploadDir . $filename);
                $pdo->prepare("INSERT INTO vehicle_images (VehicleID, ImageURL, IsPrimary) VALUES (?,?,1)")
                    ->execute([$vehicleID, 'uploads/vehicles/' . $filename]);
            }
        }

        setFlash('success', 'Vehicle added successfully!');
        redirect(SITE_URL . '/owner/vehicles.php');
    }
}

include '../includes/header.php';
$currentYear = date('Y');
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <h4 class="fw-bold mb-4"><i class="fas fa-plus-circle me-2 text-warning"></i>Add New Vehicle</h4>
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="form-card">
          <?php if($error): ?>
            <div class="alert alert-danger"><?= sanitize($error) ?></div>
          <?php endif; ?>
          <form method="POST" enctype="multipart/form-data">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Make <span class="text-danger">*</span></label>
                <input type="text" name="make" class="form-control" placeholder="e.g. Toyota" value="<?= sanitize($_POST['make'] ?? '') ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Model <span class="text-danger">*</span></label>
                <input type="text" name="model" class="form-control" placeholder="e.g. Aqua" value="<?= sanitize($_POST['model'] ?? '') ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Year <span class="text-danger">*</span></label>
                <input type="number" name="year" class="form-control" min="1990" max="<?= $currentYear ?>" value="<?= sanitize($_POST['year'] ?? $currentYear) ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                <select name="category" class="form-select" required>
                  <option value="">Select Category</option>
                  <?php foreach(['sedan','suv','van','bike','truck','luxury'] as $c): ?>
                    <option value="<?= $c ?>" <?= ($_POST['category'] ?? '')===$c?'selected':'' ?>><?= ucfirst($c) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Seats</label>
                <input type="number" name="seats" class="form-control" min="2" max="15" value="<?= sanitize($_POST['seats'] ?? '5') ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Transmission <span class="text-danger">*</span></label>
                <select name="transmission" class="form-select" required>
                  <option value="">Select</option>
                  <option value="automatic" <?= ($_POST['transmission'] ?? '')==='automatic'?'selected':'' ?>>Automatic</option>
                  <option value="manual" <?= ($_POST['transmission'] ?? '')==='manual'?'selected':'' ?>>Manual</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Fuel Type</label>
                <select name="fuel" class="form-select">
                  <?php foreach(['petrol','diesel','electric','hybrid'] as $f): ?>
                    <option value="<?= $f ?>" <?= ($_POST['fuel'] ?? '')===$f?'selected':'' ?>><?= ucfirst($f) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Daily Rate (Rs.) <span class="text-danger">*</span></label>
                <input type="number" name="daily_rate" class="form-control" step="0.01" min="0" value="<?= sanitize($_POST['daily_rate'] ?? '') ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Security Deposit (Rs.) <span class="text-danger">*</span></label>
                <input type="number" name="security_deposit" class="form-control" step="0.01" min="0" value="<?= sanitize($_POST['security_deposit'] ?? '') ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Vehicle Photo</label>
                <input type="file" name="vehicle_image" id="vehicle_image" class="form-control" accept="image/*">
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Description</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Describe your vehicle, features, condition..."><?= sanitize($_POST['description'] ?? '') ?></textarea>
              </div>
            </div>
            <hr class="my-4">
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-warning fw-bold px-4">
                <i class="fas fa-plus me-2"></i>Add Vehicle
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
