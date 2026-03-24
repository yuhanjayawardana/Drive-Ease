<?php // admin/sidebar.php ?>
<nav class="sidebar d-flex flex-column py-3">
  <div class="px-3 mb-3">
    <p class="text-warning fw-bold small text-uppercase mb-0">Admin Panel</p>
    <p class="text-secondary small"><?= sanitize($_SESSION['fullname'] ?? '') ?></p>
  </div>
  <ul class="nav flex-column">
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='dashboard.php'?'active':'' ?>" href="<?= SITE_URL ?>/admin/dashboard.php">
        <i class="fas fa-tachometer-alt"></i> Dashboard
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='users.php'?'active':'' ?>" href="<?= SITE_URL ?>/admin/users.php">
        <i class="fas fa-users"></i> Users
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='vehicles.php'?'active':'' ?>" href="<?= SITE_URL ?>/admin/vehicles.php">
        <i class="fas fa-car"></i> All Vehicles
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='bookings.php'?'active':'' ?>" href="<?= SITE_URL ?>/admin/bookings.php">
        <i class="fas fa-calendar"></i> All Bookings
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='reports.php'?'active':'' ?>" href="<?= SITE_URL ?>/admin/reports.php">
        <i class="fas fa-chart-bar"></i> Reports
      </a>
    </li>
    <li class="nav-item mt-auto">
      <a class="nav-link text-danger" href="<?= SITE_URL ?>/logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
      </a>
    </li>
  </ul>
</nav>
