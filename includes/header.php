<?php
// includes/header.php
$flash = getFlash();
$currentUser = isLoggedIn() ? getCurrentUser() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' | DriveEase' : 'DriveEase - Vehicle Rental Management' ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold fs-4" href="<?= SITE_URL ?>">
      <i class="fas fa-car-side me-2 text-warning"></i>Drive<span class="text-warning">Ease</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="<?= SITE_URL ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= SITE_URL ?>/vehicles.php">Browse Vehicles</a></li>
        <?php if(isLoggedIn() && $_SESSION['role'] === 'customer'): ?>
        <li class="nav-item"><a class="nav-link" href="<?= SITE_URL ?>/customer/bookings.php">My Bookings</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav ms-auto">
        <?php if(isLoggedIn()): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
              <i class="fas fa-user-circle me-1"></i><?= sanitize($currentUser['FullName']) ?>
              <?php if($_SESSION['role']==='owner'): $uc=getUnreadAlerts($_SESSION['user_id']); if($uc>0): ?>
                <span class="badge bg-danger"><?= $uc ?></span>
              <?php endif; endif; ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <?php if($_SESSION['role']==='admin'): ?>
                <li><a class="dropdown-item" href="<?= SITE_URL ?>/admin/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Admin Panel</a></li>
              <?php elseif($_SESSION['role']==='owner'): ?>
                <li><a class="dropdown-item" href="<?= SITE_URL ?>/owner/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Owner Dashboard</a></li>
                <li><a class="dropdown-item" href="<?= SITE_URL ?>/owner/vehicles.php"><i class="fas fa-car me-2"></i>My Fleet</a></li>
                <li><a class="dropdown-item" href="<?= SITE_URL ?>/owner/bookings.php"><i class="fas fa-calendar me-2"></i>Bookings</a></li>
                <li><a class="dropdown-item" href="<?= SITE_URL ?>/owner/alerts.php"><i class="fas fa-bell me-2"></i>Alerts</a></li>
              <?php elseif($_SESSION['role']==='customer'): ?>
                <li><a class="dropdown-item" href="<?= SITE_URL ?>/customer/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>My Dashboard</a></li>
                <li><a class="dropdown-item" href="<?= SITE_URL ?>/customer/bookings.php"><i class="fas fa-calendar me-2"></i>My Bookings</a></li>
                <li><a class="dropdown-item" href="<?= SITE_URL ?>/customer/profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="<?= SITE_URL ?>/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= SITE_URL ?>/login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a></li>
          <li class="nav-item"><a class="btn btn-warning ms-2 fw-bold" href="<?= SITE_URL ?>/register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<?php if($flash): ?>
<div class="container mt-3">
  <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> alert-dismissible fade show">
    <?= sanitize($flash['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
</div>
<?php endif; ?>
