<?php
require_once '../includes/config.php';
requireRole('customer');
$pageTitle = 'My Profile';
$pdo = getDB();
$customerID = $_SESSION['user_id'];

$user = $pdo->prepare("SELECT u.*, cp.LicenseNumber, cp.HomeAddress, cp.VerificationStatus FROM users u LEFT JOIN customer_profiles cp ON u.UserID=cp.CustomerID WHERE u.UserID=?");
$user->execute([$customerID]);
$user = $user->fetch();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $license  = trim($_POST['license'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $newpass  = trim($_POST['new_password'] ?? '');
    $confirm  = trim($_POST['confirm_password'] ?? '');

    if (!$fullname) {
        $error = 'Name cannot be empty.';
    } elseif ($newpass && $newpass !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif ($newpass && strlen($newpass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $pdo->prepare("UPDATE users SET FullName=?, Phone=? WHERE UserID=?")->execute([$fullname, $phone, $customerID]);
        $pdo->prepare("INSERT INTO customer_profiles (CustomerID, LicenseNumber, HomeAddress) VALUES (?,?,?) ON DUPLICATE KEY UPDATE LicenseNumber=?, HomeAddress=?")
            ->execute([$customerID, $license, $address, $license, $address]);
        if ($newpass) {
            $hash = password_hash($newpass, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET PasswordHash=? WHERE UserID=?")->execute([$hash, $customerID]);
        }
        $_SESSION['fullname'] = $fullname;
        setFlash('success', 'Profile updated successfully!');
        redirect(SITE_URL . '/customer/profile.php');
    }
}
include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <h4 class="fw-bold mb-4"><i class="fas fa-user me-2 text-warning"></i>My Profile</h4>
    <div class="row justify-content-center">
      <div class="col-lg-7">
        <div class="form-card">
          <?php if($error): ?>
            <div class="alert alert-danger"><?= sanitize($error) ?></div>
          <?php endif; ?>
          <form method="POST">
            <h6 class="fw-bold mb-3 text-muted text-uppercase small">Personal Information</h6>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Full Name</label>
                <input type="text" name="fullname" class="form-control" value="<?= sanitize($user['FullName']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Phone Number</label>
                <input type="text" name="phone" class="form-control" value="<?= sanitize($user['Phone']) ?>">
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Email Address</label>
                <input type="email" class="form-control" value="<?= sanitize($user['Email']) ?>" disabled>
                <small class="text-muted">Email cannot be changed.</small>
              </div>
            </div>

            <h6 class="fw-bold mb-3 text-muted text-uppercase small">Verification Details</h6>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Driver's License Number</label>
                <input type="text" name="license" class="form-control" value="<?= sanitize($user['LicenseNumber'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Verification Status</label>
                <input type="text" class="form-control" value="<?= ucfirst($user['VerificationStatus'] ?? 'pending') ?>" disabled>
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Home Address</label>
                <textarea name="address" class="form-control" rows="2"><?= sanitize($user['HomeAddress'] ?? '') ?></textarea>
              </div>
            </div>

            <h6 class="fw-bold mb-3 text-muted text-uppercase small">Change Password (Optional)</h6>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label fw-semibold">New Password</label>
                <input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep current" minlength="6">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password">
              </div>
            </div>

            <button type="submit" class="btn btn-warning fw-bold px-4">
              <i class="fas fa-save me-2"></i>Save Changes
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
