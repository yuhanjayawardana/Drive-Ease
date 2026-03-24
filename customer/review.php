<?php
require_once '../includes/config.php';
requireRole('customer');
$pageTitle = 'Leave a Review';
$pdo = getDB();
$customerID = $_SESSION['user_id'];

$bid = (int)($_GET['bid'] ?? 0);
if (!$bid) redirect(SITE_URL . '/customer/bookings.php');

// Fetch booking - must belong to this customer and be completed
$stmt = $pdo->prepare("SELECT b.*, v.Make, v.Model, v.Year, v.VehicleID, u.FullName as OwnerName FROM bookings b JOIN vehicles v ON b.VehicleID=v.VehicleID JOIN users u ON v.OwnerID=u.UserID WHERE b.BookingID=? AND b.CustomerID=? AND b.Status='completed'");
$stmt->execute([$bid, $customerID]);
$booking = $stmt->fetch();
if (!$booking) { setFlash('error', 'Invalid booking.'); redirect(SITE_URL . '/customer/bookings.php'); }

// Check not already reviewed
$already = $pdo->prepare("SELECT ReviewID FROM reviews WHERE BookingID=?"); $already->execute([$bid]);
if ($already->fetch()) { setFlash('error', 'You have already reviewed this booking.'); redirect(SITE_URL . '/customer/bookings.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a rating (1–5 stars).';
    } else {
        $pdo->prepare("INSERT INTO reviews (BookingID, CustomerID, VehicleID, Rating, Comment) VALUES (?,?,?,?,?)")
            ->execute([$bid, $customerID, $booking['VehicleID'], $rating, $comment]);
        // Update owner average rating
        $avgStmt = $pdo->prepare("SELECT AVG(r.Rating) FROM reviews r JOIN vehicles v ON r.VehicleID=v.VehicleID WHERE v.OwnerID=(SELECT OwnerID FROM vehicles WHERE VehicleID=?)");
        $avgStmt->execute([$booking['VehicleID']]);
        $avg = $avgStmt->fetchColumn();
        $pdo->prepare("UPDATE owner_profiles SET AverageRating=? WHERE OwnerID=(SELECT OwnerID FROM vehicles WHERE VehicleID=?)")
            ->execute([$avg, $booking['VehicleID']]);
        setFlash('success', 'Thank you! Your review has been submitted.');
        redirect(SITE_URL . '/customer/bookings.php');
    }
}
include '../includes/header.php';
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="form-card">
        <h4 class="fw-bold mb-1"><i class="fas fa-star me-2 text-warning"></i>Leave a Review</h4>
        <p class="text-muted mb-4">How was your experience with <strong><?= sanitize($booking['Year'].' '.$booking['Make'].' '.$booking['Model']) ?></strong>?</p>
        <?php if($error): ?>
          <div class="alert alert-danger"><?= sanitize($error) ?></div>
        <?php endif; ?>
        <div class="bg-light rounded-3 p-3 mb-4">
          <p class="mb-1"><strong>Vehicle:</strong> <?= sanitize($booking['Year'].' '.$booking['Make'].' '.$booking['Model']) ?></p>
          <p class="mb-1"><strong>Owner:</strong> <?= sanitize($booking['OwnerName']) ?></p>
          <p class="mb-0"><strong>Rental Period:</strong> <?= $booking['StartDate'] ?> to <?= $booking['EndDate'] ?></p>
        </div>
        <form method="POST">
          <div class="mb-4 text-center">
            <label class="form-label fw-semibold d-block">Your Rating</label>
            <div class="star-rating-group d-flex justify-content-center gap-1">
              <?php for($i=5; $i>=1; $i--): ?>
                <div>
                  <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" class="d-none" required>
                  <label for="star<?= $i ?>" class="fs-1" style="cursor:pointer;color:#ddd;">&#9733;</label>
                </div>
              <?php endfor; ?>
            </div>
            <small class="text-muted" id="ratingText">Click a star to rate</small>
          </div>
          <div class="mb-4">
            <label class="form-label fw-semibold">Your Review (Optional)</label>
            <textarea name="comment" class="form-control" rows="4" placeholder="Share your experience with this vehicle and owner..."><?= sanitize($_POST['comment'] ?? '') ?></textarea>
          </div>
          <button type="submit" class="btn btn-warning fw-bold w-100 btn-lg">
            <i class="fas fa-paper-plane me-2"></i>Submit Review
          </button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
const labels = ['','Terrible','Poor','Average','Good','Excellent'];
document.querySelectorAll('input[name="rating"]').forEach(function(r){
  r.addEventListener('change', function(){
    document.getElementById('ratingText').textContent = labels[this.value] + ' (' + this.value + '/5)';
    document.querySelectorAll('.star-rating-group label').forEach(function(lbl,i,arr){
      lbl.style.color = (arr.length - i) <= r.value ? '#ffc107' : '#ddd';
    });
  });
});
</script>
<?php include '../includes/footer.php'; ?>
