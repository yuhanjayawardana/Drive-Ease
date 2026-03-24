<?php
require_once 'includes/config.php';
$pageTitle = 'Browse Vehicles';
$pdo = getDB();

// Filters
$category     = $_GET['category'] ?? '';
$transmission = $_GET['transmission'] ?? '';
$max_price    = $_GET['max_price'] ?? '';
$keyword      = trim($_GET['keyword'] ?? '');

$where = ["v.Status = 'available'"];
$params = [];

if ($category) {
    $where[] = "v.Category = ?";
    $params[] = $category;
}
if ($transmission) {
    $where[] = "v.Transmission = ?";
    $params[] = $transmission;
}
if ($max_price) {
    $where[] = "v.DailyRate <= ?";
    $params[] = $max_price;
}
if ($keyword) {
    $where[] = "(v.Make LIKE ? OR v.Model LIKE ? OR v.Description LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

$sql = "SELECT v.*, u.FullName as OwnerName, op.AverageRating,
    (SELECT ImageURL FROM vehicle_images WHERE VehicleID = v.VehicleID AND IsPrimary=1 LIMIT 1) as PrimaryImage,
    (SELECT DiscountPercentage FROM flash_sales WHERE VehicleID = v.VehicleID AND IsActive=1 AND EndTime > NOW() LIMIT 1) as Discount
    FROM vehicles v
    JOIN users u ON v.OwnerID = u.UserID
    LEFT JOIN owner_profiles op ON v.OwnerID = op.OwnerID
    WHERE " . implode(' AND ', $where) . "
    ORDER BY v.IsFlashSale DESC, v.CreatedAt DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$vehicles = $stmt->fetchAll();

include 'includes/header.php';
?>
<div class="container py-4">
  <div class="row">
    <!-- FILTERS SIDEBAR -->
    <div class="col-lg-3 mb-4">
      <div class="form-card">
        <h5 class="fw-bold mb-3"><i class="fas fa-filter me-2 text-warning"></i>Filter Vehicles</h5>
        <form method="GET">
          <div class="mb-3">
            <label class="form-label fw-semibold small">Search</label>
            <input type="text" name="keyword" class="form-control form-control-sm" placeholder="Make, model..."
                   value="<?= sanitize($keyword) ?>">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Category</label>
            <select name="category" class="form-select form-select-sm">
              <option value="">All Categories</option>
              <?php foreach(['sedan','suv','van','bike','truck','luxury'] as $cat): ?>
              <option value="<?= $cat ?>" <?= $category===$cat?'selected':'' ?>><?= ucfirst($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Transmission</label>
            <select name="transmission" class="form-select form-select-sm">
              <option value="">Any</option>
              <option value="automatic" <?= $transmission==='automatic'?'selected':'' ?>>Automatic</option>
              <option value="manual" <?= $transmission==='manual'?'selected':'' ?>>Manual</option>
            </select>
          </div>
          <div class="mb-4">
            <label class="form-label fw-semibold small">Max Daily Rate</label>
            <select name="max_price" class="form-select form-select-sm">
              <option value="">Any Price</option>
              <option value="5000" <?= $max_price=='5000'?'selected':'' ?>>Under Rs. 5,000</option>
              <option value="8000" <?= $max_price=='8000'?'selected':'' ?>>Under Rs. 8,000</option>
              <option value="12000" <?= $max_price=='12000'?'selected':'' ?>>Under Rs. 12,000</option>
              <option value="20000" <?= $max_price=='20000'?'selected':'' ?>>Under Rs. 20,000</option>
            </select>
          </div>
          <button type="submit" class="btn btn-warning w-100 btn-sm fw-bold">Apply Filters</button>
          <a href="vehicles.php" class="btn btn-outline-secondary w-100 btn-sm mt-2">Clear</a>
        </form>
      </div>
    </div>

    <!-- VEHICLES GRID -->
    <div class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><?= count($vehicles) ?> Vehicle<?= count($vehicles)!==1?'s':'' ?> Found</h5>
        <?php if(array_filter([$category,$transmission,$max_price,$keyword])): ?>
        <a href="vehicles.php" class="btn btn-sm btn-outline-secondary">
          <i class="fas fa-times me-1"></i>Clear Filters
        </a>
        <?php endif; ?>
      </div>

      <?php if(empty($vehicles)): ?>
        <div class="text-center py-5">
          <i class="fas fa-car fa-4x text-muted mb-3"></i>
          <h5 class="text-muted">No vehicles found</h5>
          <p class="text-muted">Try adjusting your filters</p>
          <a href="vehicles.php" class="btn btn-warning">View All Vehicles</a>
        </div>
      <?php else: ?>
      <div class="row g-4">
        <?php foreach($vehicles as $v): ?>
        <div class="col-md-6 col-xl-4">
          <div class="vehicle-card card">
            <div class="position-relative">
              <?php if($v['PrimaryImage'] && file_exists($_SERVER['DOCUMENT_ROOT'].'/driverease/'.$v['PrimaryImage'])): ?>
                <img src="<?= SITE_URL.'/'.$v['PrimaryImage'] ?>" class="card-img-top" alt="<?= sanitize($v['Make']) ?>">
              <?php else: ?>
                <div class="vehicle-img-placeholder"><i class="fas fa-car"></i></div>
              <?php endif; ?>
              <span class="badge bg-dark badge-category"><?= ucfirst($v['Category']) ?></span>
              <?php if($v['IsFlashSale'] && $v['Discount']): ?>
              <span class="badge bg-danger badge-flash"><i class="fas fa-bolt me-1"></i><?= $v['Discount'] ?>% OFF</span>
              <?php endif; ?>
            </div>
            <div class="card-body">
              <h6 class="fw-bold mb-1"><?= sanitize($v['Year'].' '.$v['Make'].' '.$v['Model']) ?></h6>
              <p class="text-muted small mb-2">
                <i class="fas fa-user me-1"></i><?= sanitize($v['OwnerName']) ?>
                <?php if($v['AverageRating'] > 0): ?>
                  <span class="ms-2"><i class="fas fa-star text-warning"></i> <?= number_format($v['AverageRating'],1) ?></span>
                <?php endif; ?>
              </p>
              <div class="mb-2 small text-muted">
                <i class="fas fa-cog me-1"></i><?= ucfirst($v['Transmission']) ?>
                <span class="mx-1">·</span>
                <i class="fas fa-gas-pump me-1"></i><?= ucfirst($v['FuelType']) ?>
                <span class="mx-1">·</span>
                <i class="fas fa-users me-1"></i><?= $v['Seats'] ?> seats
              </div>
              <div class="d-flex justify-content-between align-items-center">
                <div class="price-tag">
                  <?php if($v['IsFlashSale'] && $v['Discount']): ?>
                    <small class="text-muted text-decoration-line-through"><?= formatCurrency($v['DailyRate']) ?></small><br>
                    <span class="text-danger fs-6"><?= formatCurrency($v['DailyRate'] * (1 - $v['Discount']/100)) ?></span>
                  <?php else: ?>
                    <span class="fs-6"><?= formatCurrency($v['DailyRate']) ?></span>
                  <?php endif; ?>
                  <span class="per-day">/day</span>
                </div>
                <a href="vehicle-detail.php?id=<?= $v['VehicleID'] ?>" class="btn btn-warning btn-sm fw-bold">View</a>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
