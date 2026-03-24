<?php
require_once 'includes/config.php';
$pageTitle = 'Register';

if (isLoggedIn()) redirect(SITE_URL);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm'] ?? '');
    $role     = $_POST['role'] ?? 'customer';

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif (!in_array($role, ['customer', 'owner'])) {
        $error = 'Invalid role selected.';
    } else {
        $pdo = getDB();
        $check = $pdo->prepare("SELECT UserID FROM users WHERE Email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (FullName, Email, PasswordHash, Phone, Role, IsVerified) VALUES (?,?,?,?,?,1)");
            $stmt->execute([$name, $email, $hash, $phone, $role]);
            $userID = $pdo->lastInsertId();

            if ($role === 'customer') {
                $pdo->prepare("INSERT INTO customer_profiles (CustomerID, VerificationStatus) VALUES (?, 'pending')")
                    ->execute([$userID]);
            } elseif ($role === 'owner') {
                $biz = trim($_POST['business_name'] ?? $name . ' Rentals');
                $pdo->prepare("INSERT INTO owner_profiles (OwnerID, BusinessName, RegistrationNumber) VALUES (?,?,?)")
                    ->execute([$userID, $biz, 'PENDING']);
            }

            setFlash('success', 'Account created successfully! Please login.');
            redirect(SITE_URL . '/login.php');
        }
    }
}
include 'includes/header.php';
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="form-card">
        <div class="text-center mb-4">
          <i class="fas fa-user-plus fa-3x text-warning"></i>
          <h3 class="fw-bold mt-2">Create Account</h3>
          <p class="text-muted">Join DriveEase today</p>
        </div>
        <?php if($error): ?>
          <div class="alert alert-danger"><?= sanitize($error) ?></div>
        <?php endif; ?>
        <form method="POST">
          <!-- Role Selection -->
          <div class="mb-4">
            <label class="form-label fw-semibold">I am a...</label>
            <div class="row g-2">
              <div class="col-6">
                <input type="radio" class="btn-check" name="role" id="roleCustomer" value="customer" checked>
                <label class="btn btn-outline-dark w-100" for="roleCustomer">
                  <i class="fas fa-user me-2"></i>Customer
                </label>
              </div>
              <div class="col-6">
                <input type="radio" class="btn-check" name="role" id="roleOwner" value="owner">
                <label class="btn btn-outline-dark w-100" for="roleOwner">
                  <i class="fas fa-key me-2"></i>Vehicle Owner
                </label>
              </div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="<?= sanitize($_POST['name'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control" value="<?= sanitize($_POST['email'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Phone Number</label>
            <input type="text" name="phone" class="form-control" value="<?= sanitize($_POST['phone'] ?? '') ?>">
          </div>

          <div id="ownerFields" style="display:none">
            <div class="mb-3">
              <label class="form-label fw-semibold">Business Name</label>
              <input type="text" name="business_name" class="form-control" placeholder="Your rental business name">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
            <input type="password" name="password" class="form-control" minlength="6" required>
          </div>
          <div class="mb-4">
            <label class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
            <input type="password" name="confirm" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-warning w-100 fw-bold btn-lg">
            <i class="fas fa-user-plus me-2"></i>Create Account
          </button>
        </form>
        <hr class="my-3">
        <p class="text-center text-muted">Already have an account? <a href="login.php" class="text-warning fw-bold">Login Here</a></p>
      </div>
    </div>
  </div>
</div>
<script>
document.querySelectorAll('input[name="role"]').forEach(function(r){
  r.addEventListener('change', function(){
    document.getElementById('ownerFields').style.display = this.value === 'owner' ? 'block' : 'none';
  });
});
</script>
<?php include 'includes/footer.php'; ?>
