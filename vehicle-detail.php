<?php
require_once 'includes/config.php';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/vehicles.php');

$stmt = $pdo->prepare("SELECT v.*, u.FullName as OwnerName, u.Phone as OwnerPhone,
    op.BusinessName, op.AverageRating,
    (SELECT DiscountPercentage FROM flash_sales WHERE VehicleID = v.VehicleID AND IsActive=1 AND EndTime > NOW() LIMIT 1) as Discount
    FROM vehicles v
    JOIN users u ON v.OwnerID = u.UserID
    LEFT JOIN owner_profiles op ON v.OwnerID = op.OwnerID
    WHERE v.VehicleID = ? AND v.Status != 'inactive'");
$stmt->execute([$id]);
$v = $stmt->fetch();
if (!$v) redirect(SITE_URL . '/vehicles.php');

// Images
$imgStmt = $pdo->prepare("SELECT * FROM vehicle_images WHERE VehicleID = ?");
$imgStmt->execute([$id]);
$images = $imgStmt->fetchAll();

// Reviews
$revStmt = $pdo->prepare("SELECT r.*, u.FullName FROM reviews r JOIN users u ON r.CustomerID = u.UserID WHERE r.VehicleID = ? ORDER BY r.CreatedAt DESC");
$revStmt->execute([$id]);
$reviews = $revStmt->fetchAll();

// Booked dates (for disabling in calendar)
$bookedStmt = $pdo->prepare("SELECT StartDate, EndDate FROM bookings WHERE VehicleID = ? AND Status IN ('pending','approved','active')");
$bookedStmt->execute([$id]);
$booked = $bookedStmt->fetchAll();

$effectiveRate = $v['DailyRate'];
if ($v['Discount']) {
    $effectiveRate = $v['DailyRate'] * (1 - $v['Discount'] / 100);
}

// Handle booking submission
$bookingError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn() && $_SESSION['role'] === 'customer') {
    $startDate = $_POST['start_date'] ?? '';
    $endDate   = $_POST['end_date'] ?? '';
    $total     = (float)($_POST['total_amount'] ?? 0);

    if (!$startDate || !$endDate) {
        $bookingError = 'Please select start and end dates.';
    } elseif ($startDate >= $endDate) {
        $bookingError = 'End date must be after start date.';
    } elseif ($total <= 0) {
        $bookingError = 'Invalid total amount.';
    } else {
        // Check overlap
        $overlapStmt = $pdo->prepare("SELECT BookingID FROM bookings WHERE VehicleID = ? AND Status IN ('pending','approved','active') AND NOT (EndDate <= ? OR StartDate >= ?)");
        $overlapStmt->execute([$id, $startDate, $endDate]);
        if ($overlapStmt->fetch()) {
            $bookingError = 'These dates are already booked. Please choose different dates.';
        } else {
            $pdo->prepare("INSERT INTO bookings (CustomerID, VehicleID, StartDate, EndDate, TotalAmount, DepositAmount, Status) VALUES (?,?,?,?,?,?,'pending')")
                ->execute([$_SESSION['user_id'], $id, $startDate, $endDate, $total, $v['SecurityDeposit']]);
            $bookingID = $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO payments (BookingID, Amount, PaymentMethod, TransactionRef, Status) VALUES (?,'?','online',?,?)")
                ->execute([$bookingID, $total, 'TXN-'.strtoupper(uniqid()), 'pending']);
            // notify owner
            $pdo->prepare("INSERT INTO alerts (VehicleID, OwnerID, AlertType, Message) VALUES (?,?,'booking_request',?)")
                ->execute([$id, $v['OwnerID'], "New booking request for your {$v['Make']} {$v['Model']} from ".date('d M Y', strtotime($startDate))." to ".date('d M Y', strtotime($endDate))]);
            setFlash('success', 'Booking request submitted successfully! Awaiting owner approval.');
            redirect(SITE_URL . '/customer/bookings.php');
        }
    }
}

$pageTitle = $v['Year'].' '.$v['Make'].' '.$v['Model'];
include 'includes/header.php';
?>
<div class="container py-4">
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= SITE_URL ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/vehicles.php">Vehicles</a></li>
      <li class="breadcrumb-item active"><?= sanitize($v['Make'].' '.$v['Model']) ?></li>
    </ol>
  </nav>

  <div class="row g-4">
    <!-- LEFT: Vehicle Info -->
    <div class="col-lg-8">
      <!-- Image Gallery -->
      <div class="rounded-3 overflow-hidden mb-3" style="background:#eee;min-height:300px;display:flex;align-items:center;justify-content:center;">
        <?php if(!empty($images) && file_exists($_SERVER['DOCUMENT_ROOT'].'/driverease/'.$images[0]['ImageURL'])): ?>
          <img src="<?= SITE_URL.'/'.$images[0]['ImageURL'] ?>" class="w-100" style="max-height:400px;object-fit:cover;" id="mainImg">
        <?php else: ?>
          <div style="font-size:6rem;color:#aaa;"><i class="fas fa-car"></i></div>
        <?php endif; ?>
      </div>

      <!-- Details Card -->
      <div class="form-card mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap">
          <div>
            <h2 class="fw-bold mb-1"><?= sanitize($v['Year'].' '.$v['Make'].' '.$v['Model']) ?></h2>
            <p class="text-muted mb-2">
              <i class="fas fa-building me-1"></i><?= sanitize($v['BusinessName'] ?? $v['OwnerName']) ?>
              <?php if($v['AverageRating'] > 0): ?>
                <span class="ms-3"><i class="fas fa-star text-warning"></i> <?= number_format($v['AverageRating'],1) ?> (<?= count($reviews) ?> reviews)</span>
              <?php endif; ?>
            </p>
          </div>
          <div class="text-end">
            <?php if($v['IsFlashSale'] && $v['Discount']): ?>
              <div class="flash-sale-banner mb-1"><i class="fas fa-bolt me-1"></i>FLASH SALE - <?= $v['Discount'] ?>% OFF!</div>
              <div class="text-muted text-decoration-line-through"><?= formatCurrency($v['DailyRate']) ?>/day</div>
              <div class="price-tag text-danger"><?= formatCurrency($effectiveRate) ?><span class="per-day">/day</span></div>
            <?php else: ?>
              <div class="price-tag"><?= formatCurrency($v['DailyRate']) ?><span class="per-day">/day</span></div>
            <?php endif; ?>
          </div>
        </div>

        <hr>
        <div class="row g-3">
          <div class="col-6 col-md-3 text-center">
            <i class="fas fa-tag fa-xl text-warning mb-1"></i>
            <p class="small mb-0 fw-semibold"><?= ucfirst($v['Category']) ?></p>
            <p class="text-muted small">Category</p>
          </div>
          <div class="col-6 col-md-3 text-center">
            <i class="fas fa-cog fa-xl text-warning mb-1"></i>
            <p class="small mb-0 fw-semibold"><?= ucfirst($v['Transmission']) ?></p>
            <p class="text-muted small">Transmission</p>
          </div>
          <div class="col-6 col-md-3 text-center">
            <i class="fas fa-gas-pump fa-xl text-warning mb-1"></i>
            <p class="small mb-0 fw-semibold"><?= ucfirst($v['FuelType']) ?></p>
            <p class="text-muted small">Fuel Type</p>
          </div>
          <div class="col-6 col-md-3 text-center">
            <i class="fas fa-users fa-xl text-warning mb-1"></i>
            <p class="small mb-0 fw-semibold"><?= $v['Seats'] ?> Seats</p>
            <p class="text-muted small">Capacity</p>
          </div>
        </div>

        <?php if($v['Description']): ?>
        <hr>
        <h6 class="fw-bold">Description</h6>
        <p class="text-muted"><?= nl2br(sanitize($v['Description'])) ?></p>
        <?php endif; ?>

        <hr>
        <div class="row">
          <div class="col-md-6">
            <p class="mb-1"><i class="fas fa-money-bill me-2 text-warning"></i><strong>Security Deposit:</strong> <?= formatCurrency($v['SecurityDeposit']) ?></p>
          </div>
          <div class="col-md-6">
            <p class="mb-1">
              <i class="fas fa-circle me-2 <?= $v['Status']==='available'?'text-success':'text-danger' ?>"></i>
              <strong>Status:</strong> <?= ucfirst($v['Status']) ?>
            </p>
          </div>
        </div>
      </div>

      <!-- REVIEWS -->
      <div class="form-card">
        <h5 class="fw-bold mb-3"><i class="fas fa-star me-2 text-warning"></i>Customer Reviews (<?= count($reviews) ?>)</h5>
        <?php if(empty($reviews)): ?>
          <p class="text-muted">No reviews yet. Be the first to review after your rental!</p>
        <?php else: ?>
          <?php foreach($reviews as $r): ?>
          <div class="border-bottom pb-3 mb-3">
            <div class="d-flex justify-content-between">
              <strong><?= sanitize($r['FullName']) ?></strong>
              <small class="text-muted"><?= date('d M Y', strtotime($r['CreatedAt'])) ?></small>
            </div>
            <div class="rating-stars my-1">
              <?php for($i=1;$i<=5;$i++): ?>
                <i class="<?= $i<=$r['Rating']?'fas':'far' ?> fa-star"></i>
              <?php endfor; ?>
            </div>
            <?php if($r['Comment']): ?>
              <p class="mb-0 text-muted small"><?= sanitize($r['Comment']) ?></p>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- RIGHT: Booking Box -->
    <div class="col-lg-4">
      <div class="booking-summary mb-3">
        <h5 class="fw-semibold mb-3"><i class="fas fa-calendar-check me-2"></i>Book This Vehicle</h5>
        <p class="text-secondary small mb-0">Daily Rate</p>
        <p class="price mb-0"><?= formatCurrency($effectiveRate) ?></p>
        <p class="text-secondary small">+ Security Deposit: <?= formatCurrency($v['SecurityDeposit']) ?></p>
      </div>

      <?php if(!isLoggedIn()): ?>
        <div class="form-card text-center">
          <i class="fas fa-lock fa-2x text-warning mb-2"></i>
          <p class="fw-semibold">Login to Book</p>
          <a href="<?= SITE_URL ?>/login.php" class="btn btn-warning w-100 fw-bold">Login Now</a>
          <a href="<?= SITE_URL ?>/register.php" class="btn btn-outline-dark w-100 mt-2">Create Account</a>
        </div>
      <?php elseif($_SESSION['role'] === 'customer'): ?>
        <div class="form-card">
          <?php if($bookingError): ?>
            <div class="alert alert-danger small"><?= sanitize($bookingError) ?></div>
          <?php endif; ?>
          <form method="POST">
            <input type="hidden" name="daily_rate" id="daily_rate" value="<?= $effectiveRate ?>">
            <input type="hidden" name="deposit_amount" id="deposit_amount" value="<?= $v['SecurityDeposit'] ?>">
            <input type="hidden" name="total_amount" id="total_amount" value="0">
            <div class="mb-3">
              <label class="form-label fw-semibold small">Pick-up Date</label>
              <input type="text" id="start_date" name="start_date" class="form-control" placeholder="Select date" readonly required>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold small">Return Date</label>
              <input type="text" id="end_date" name="end_date" class="form-control" placeholder="Select date" readonly required>
            </div>
            <div id="booking_summary" style="display:none" class="bg-light rounded p-3 mb-3 small">
              <div class="d-flex justify-content-between"><span>Duration</span><strong id="calc_days">-</strong></div>
              <div class="d-flex justify-content-between"><span>Rental Cost</span><strong id="calc_rental">-</strong></div>
              <div class="d-flex justify-content-between"><span>Security Deposit</span><strong id="calc_deposit">-</strong></div>
              <hr class="my-2">
              <div class="d-flex justify-content-between fw-bold"><span>Total</span><span id="calc_total" class="text-warning">-</span></div>
            </div>
            <button type="submit" class="btn btn-warning w-100 fw-bold">
              <i class="fas fa-calendar-check me-2"></i>Request Booking
            </button>
          </form>
          <p class="text-muted small mt-2 mb-0"><i class="fas fa-info-circle me-1"></i>Booking requires owner approval. You'll be notified shortly.</p>
        </div>
      <?php else: ?>
        <div class="form-card text-center text-muted">
          <i class="fas fa-info-circle fa-2x mb-2"></i>
          <p>Only customers can book vehicles.</p>
        </div>
      <?php endif; ?>

      <!-- Owner Info -->
      <div class="form-card mt-3">
        <h6 class="fw-bold mb-2"><i class="fas fa-user me-2 text-warning"></i>Vehicle Owner</h6>
        <p class="mb-1 fw-semibold"><?= sanitize($v['BusinessName'] ?? $v['OwnerName']) ?></p>
        <?php if($v['AverageRating'] > 0): ?>
          <div class="rating-stars">
            <?php for($i=1;$i<=5;$i++): ?>
              <i class="<?= $i<=$v['AverageRating']?'fas':'far' ?> fa-star small"></i>
            <?php endfor; ?>
            <span class="text-muted small ms-1"><?= number_format($v['AverageRating'],1) ?></span>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
