<?php // includes/footer.php ?>
<footer class="bg-dark text-light py-4 mt-5">
  <div class="container">
    <div class="row">
      <div class="col-md-4 mb-3">
        <h5 class="text-warning fw-bold"><i class="fas fa-car-side me-2"></i>DriveEase</h5>
        <p class="small text-secondary">Vehicle Rental Management System.</p>
      </div>
      <div class="col-md-4 mb-3">
        <h6 class="text-warning">Quick Links</h6>
        <ul class="list-unstyled small">
          <li><a href="<?= SITE_URL ?>" class="text-secondary text-decoration-none">Home</a></li>
          <li><a href="<?= SITE_URL ?>/vehicles.php" class="text-secondary text-decoration-none">Browse Vehicles</a></li>
          <li><a href="<?= SITE_URL ?>/register.php" class="text-secondary text-decoration-none">Register</a></li>
          <li><a href="<?= SITE_URL ?>/login.php" class="text-secondary text-decoration-none">Login</a></li>
        </ul>
      </div>
      <div class="col-md-4 mb-3">
        <h6 class="text-warning">Contact</h6>
        <p class="small text-secondary">
          <i class="fas fa-envelope me-2"></i>info@driverease.com<br>
          <i class="fas fa-phone me-2"></i>+94 77 123 4567<br>
          <i class="fas fa-map-marker-alt me-2"></i>Colombo, Sri Lanka
        </p>
      </div>
    </div>
    <hr class="border-secondary">
    <p class="text-center text-secondary small mb-0">&copy; <?= date('Y') ?> DriveEase. All rights reserved. | Group 05</p>
  </div>
</footer>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
<script src="<?= SITE_URL ?>/js/main.js"></script>
</body>
</html>
