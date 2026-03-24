<?php // owner/sidebar.php
$unreadAlerts = getUnreadAlerts($_SESSION['user_id']);
?>
<nav class="sidebar d-flex flex-column py-3">
  <div class="px-3 mb-3">
    <p class="text-warning fw-bold small text-uppercase mb-0">Owner Panel</p>
    <p class="text-secondary small mb-0"><?= sanitize($_SESSION['fullname'] ?? '') ?></p>
  </div>
  <ul class="nav flex-column">
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='dashboard.php'?'active':'' ?>" href="<?= SITE_URL ?>/owner/dashboard.php">
        <i class="fas fa-tachometer-alt"></i> Dashboard
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='vehicles.php'?'active':'' ?>" href="<?= SITE_URL ?>/owner/vehicles.php">
        <i class="fas fa-car"></i> My Fleet
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='add-vehicle.php'?'active':'' ?>" href="<?= SITE_URL ?>/owner/add-vehicle.php">
        <i class="fas fa-plus-circle"></i> Add Vehicle
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='bookings.php'?'active':'' ?>" href="<?= SITE_URL ?>/owner/bookings.php">
        <i class="fas fa-calendar-alt"></i> Bookings
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='alerts.php'?'active':'' ?>" href="<?= SITE_URL ?>/owner/alerts.php">
        <i class="fas fa-bell"></i> Alerts
        <?php if($unreadAlerts > 0): ?>
          <span class="badge bg-danger ms-1"><?= $unreadAlerts ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='revenue.php'?'active':'' ?>" href="<?= SITE_URL ?>/owner/revenue.php">
        <i class="fas fa-chart-line"></i> Revenue
      </a>
    </li>
    <li class="nav-item mt-2">
      <hr class="border-secondary mx-3">
    </li>
    <li class="nav-item">
      <a class="nav-link text-danger" href="<?= SITE_URL ?>/logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
      </a>
    </li>
  </ul>
</nav>
