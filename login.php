<?php
require_once 'includes/config.php';
$pageTitle = 'Login';

if (isLoggedIn()) {
    redirect(SITE_URL . '/' . $_SESSION['role'] . '/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE Email = ? AND IsSuspended = 0");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['PasswordHash'])) {
            $_SESSION['user_id']  = $user['UserID'];
            $_SESSION['role']     = $user['Role'];
            $_SESSION['fullname'] = $user['FullName'];
            setFlash('success', 'Welcome back, ' . $user['FullName'] . '!');
            redirect(SITE_URL . '/' . $user['Role'] . '/dashboard.php');
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}
include 'includes/header.php';
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="form-card text-center">
        <div class="mb-4">
          <i class="fas fa-car-side fa-3x text-warning"></i>
          <h3 class="fw-bold mt-2">Welcome Back</h3>
          <p class="text-muted">Sign in to your DriveEase account</p>
        </div>
        <?php if($error): ?>
          <div class="alert alert-danger"><?= sanitize($error) ?></div>
        <?php endif; ?>
        <form method="POST" action="">
          <div class="mb-3 text-start">
            <label class="form-label fw-semibold">Email Address</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-envelope"></i></span>
              <input type="email" name="email" class="form-control" placeholder="your@email.com"
                     value="<?= sanitize($_POST['email'] ?? '') ?>" required>
            </div>
          </div>
          <div class="mb-4 text-start">
            <label class="form-label fw-semibold">Password</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-lock"></i></span>
              <input type="password" name="password" class="form-control" placeholder="Enter password" required>
            </div>
          </div>
          <button type="submit" class="btn btn-warning w-100 fw-bold btn-lg">
            <i class="fas fa-sign-in-alt me-2"></i>Login
          </button>
        </form>
        <hr class="my-4">
        <p class="text-muted">Don't have an account? <a href="register.php" class="text-warning fw-bold">Register Here</a></p>
      </div>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
