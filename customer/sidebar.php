<?php // customer/sidebar.php ?>
<nav class="sidebar d-flex flex-column py-3">
  <div class="px-3 mb-3">
    <p class="text-warning fw-bold small text-uppercase mb-0">My Account</p>
    <p class="text-secondary small mb-0"><?= sanitize($_SESSION['fullname'] ?? '') ?></p>
  </div>
  <ul class="nav flex-column">
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='dashboard.php'?'active':'' ?>" href="<?= SITE_URL ?>/customer/dashboard.php">
        <i class="fas fa-tachometer-alt"></i> Dashboard
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='bookings.php'?'active':'' ?>" href="<?= SITE_URL ?>/customer/bookings.php">
        <i class="fas fa-calendar-check"></i> My Bookings
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" href="<?= SITE_URL ?>/vehicles.php">
        <i class="fas fa-car"></i> Browse Vehicles
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF'])==='profile.php'?'active':'' ?>" href="<?= SITE_URL ?>/customer/profile.php">
        <i class="fas fa-user"></i> My Profile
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
