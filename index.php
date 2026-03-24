<?php
require_once 'includes/config.php';
$pageTitle = 'Home';

// Run idle vehicle check
checkIdleVehicles();

$pdo = getDB();

// Featured vehicles
$stmt = $pdo->query("SELECT v.*, u.FullName as OwnerName, op.AverageRating,
    (SELECT ImageURL FROM vehicle_images WHERE VehicleID = v.VehicleID AND IsPrimary=1 LIMIT 1) as PrimaryImage,
    (SELECT DiscountPercentage FROM flash_sales WHERE VehicleID = v.VehicleID AND IsActive=1 AND EndTime > NOW() LIMIT 1) as Discount
    FROM vehicles v
    JOIN users u ON v.OwnerID = u.UserID
    LEFT JOIN owner_profiles op ON v.OwnerID = op.OwnerID
    WHERE v.Status = 'available'
    ORDER BY v.IsFlashSale DESC, v.VehicleID DESC
    LIMIT 6");
$featured = $stmt->fetchAll();

// Stats
$totalVehicles = $pdo->query("SELECT COUNT(*) FROM vehicles WHERE Status='available'")->fetchColumn();
$totalOwners   = $pdo->query("SELECT COUNT(*) FROM users WHERE Role='owner'")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE Status='completed'")->fetchColumn();

include 'includes/header.php';
?>

<!-- HERO -->
<section class="hero-section">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-lg-6 mb-4 mb-lg-0">
        <p class="text-warning fw-semibold mb-2"><i class="fas fa-bolt me-1"></i>Sri Lanka's #1 Vehicle Rental Platform</p>
        <h1 class="hero-title">Find Your Perfect <span class="text-warning">Ride</span> Today</h1>
        <p class="hero-subtitle mt-3">Connect with trusted vehicle owners. Real-time availability. Secure bookings. Smart pricing.</p>
        <div class="d-flex gap-3 mt-4">
          <a href="vehicles.php" class="btn btn-warning btn-lg fw-bold px-4">Browse Vehicles</a>
          <?php if(!isLoggedIn()): ?>
          <a href="register.php" class="btn btn-outline-light btn-lg px-4">Join Free</a>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-6">
        <!-- SEARCH BOX -->
        <div class="search-box">
          <h5 class="fw-bold mb-3"><i class="fas fa-search me-2 text-warning"></i>Search Vehicles</h5>
          <form action="vehicles.php" method="GET">
            <div class="row g-2">
              <div class="col-12">
                <select class="form-select" name="category">
                  <option value="">All Categories</option>
                  <option value="sedan">Sedan</option>
                  <option value="suv">SUV</option>
                  <option value="van">Van</option>
                  <option value="bike">Bike</option>
                  <option value="truck">Truck</option>
                  <option value="luxury">Luxury</option>
                </select>
              </div>
              <div class="col-6">
                <select class="form-select" name="transmission">
                  <option value="">Any Transmission</option>
                  <option value="automatic">Automatic</option>
                  <option value="manual">Manual</option>
                </select>
              </div>
              <div class="col-6">
                <select class="form-select" name="max_price">
                  <option value="">Any Price</option>
                  <option value="5000">Under Rs. 5,000</option>
                  <option value="8000">Under Rs. 8,000</option>
                  <option value="12000">Under Rs. 12,000</option>
                  <option value="20000">Under Rs. 20,000</option>
                </select>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-dark w-100 fw-bold">
                  <i class="fas fa-search me-2"></i>Search Available Vehicles
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- STATS -->
<section class="py-4 bg-warning">
  <div class="container">
    <div class="row text-center text-dark">
      <div class="col-4">
        <h3 class="fw-bold mb-0"><?= $totalVehicles ?>+</h3>
        <small class="fw-semibold">Vehicles Available</small>
      </div>
      <div class="col-4">
        <h3 class="fw-bold mb-0"><?= $totalOwners ?>+</h3>
        <small class="fw-semibold">Verified Owners</small>
      </div>
      <div class="col-4">
        <h3 class="fw-bold mb-0"><?= $totalBookings ?>+</h3>
        <small class="fw-semibold">Completed Rentals</small>
      </div>
    </div>
  </div>
</section>

<!-- FEATURED VEHICLES -->
<section class="py-5">
  <div class="container">
    <h2 class="section-title">Featured Vehicles</h2>
    <div class="row g-4">
      <?php foreach($featured as $v): ?>
      <div class="col-md-6 col-lg-4">
        <div class="vehicle-card card">
          <div class="position-relative">
            <?php if($v['PrimaryImage'] && file_exists($_SERVER['DOCUMENT_ROOT'].'/driverease/'.$v['PrimaryImage'])): ?>
              <img src="<?= SITE_URL.'/'.$v['PrimaryImage'] ?>" class="card-img-top" alt="<?= sanitize($v['Make'].' '.$v['Model']) ?>">
            <?php else: ?>
              <div class="vehicle-img-placeholder"><i class="fas fa-car"></i></div>
            <?php endif; ?>
            <span class="badge bg-dark badge-category"><?= ucfirst($v['Category']) ?></span>
            <?php if($v['IsFlashSale'] && $v['Discount']): ?>
            <span class="badge bg-danger badge-flash"><i class="fas fa-bolt me-1"></i><?= $v['Discount'] ?>% OFF</span>
            <?php endif; ?>
          </div>
          <div class="card-body">
            <h5 class="fw-bold mb-1"><?= sanitize($v['Year'].' '.$v['Make'].' '.$v['Model']) ?></h5>
            <p class="text-muted small mb-2">
              <i class="fas fa-user me-1"></i><?= sanitize($v['OwnerName']) ?>
              <?php if($v['AverageRating'] > 0): ?>
                <span class="ms-2"><i class="fas fa-star text-warning"></i> <?= number_format($v['AverageRating'],1) ?></span>
              <?php endif; ?>
            </p>
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div>
                <i class="fas fa-cog me-1 text-muted"></i><small><?= ucfirst($v['Transmission']) ?></small>
                <span class="mx-2 text-muted">|</span>
                <i class="fas fa-gas-pump me-1 text-muted"></i><small><?= ucfirst($v['FuelType']) ?></small>
                <span class="mx-2 text-muted">|</span>
                <i class="fas fa-users me-1 text-muted"></i><small><?= $v['Seats'] ?> seats</small>
              </div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <div class="price-tag">
                <?php if($v['IsFlashSale'] && $v['Discount']): ?>
                  <small class="text-muted text-decoration-line-through"><?= formatCurrency($v['DailyRate']) ?></small><br>
                  <span class="text-danger"><?= formatCurrency($v['DailyRate'] * (1 - $v['Discount']/100)) ?></span>
                <?php else: ?>
                  <?= formatCurrency($v['DailyRate']) ?>
                <?php endif; ?>
                <span class="per-day">/day</span>
              </div>
              <a href="vehicle-detail.php?id=<?= $v['VehicleID'] ?>" class="btn btn-warning btn-sm fw-bold">Book Now</a>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4">
      <a href="vehicles.php" class="btn btn-dark btn-lg px-5">View All Vehicles</a>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="py-5 bg-white">
  <div class="container">
    <h2 class="section-title text-center" style="text-align:center!important">How DriveEase Works</h2>
    <div class="row g-4 mt-2">
      <div class="col-md-3 text-center">
        <div class="stat-icon bg-warning bg-opacity-10 mx-auto mb-3"><i class="fas fa-search text-warning fa-xl"></i></div>
        <h5 class="fw-bold">1. Search</h5>
        <p class="text-muted small">Browse hundreds of vehicles by category, price, and availability in real-time.</p>
      </div>
      <div class="col-md-3 text-center">
        <div class="stat-icon bg-warning bg-opacity-10 mx-auto mb-3"><i class="fas fa-calendar-check text-warning fa-xl"></i></div>
        <h5 class="fw-bold">2. Book</h5>
        <p class="text-muted small">Select your dates, confirm your booking, and get instant confirmation.</p>
      </div>
      <div class="col-md-3 text-center">
        <div class="stat-icon bg-warning bg-opacity-10 mx-auto mb-3"><i class="fas fa-car-side text-warning fa-xl"></i></div>
        <h5 class="fw-bold">3. Drive</h5>
        <p class="text-muted small">Pick up your vehicle and enjoy your journey with full peace of mind.</p>
      </div>
      <div class="col-md-3 text-center">
        <div class="stat-icon bg-warning bg-opacity-10 mx-auto mb-3"><i class="fas fa-star text-warning fa-xl"></i></div>
        <h5 class="fw-bold">4. Review</h5>
        <p class="text-muted small">Share your experience and help others make better rental decisions.</p>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
