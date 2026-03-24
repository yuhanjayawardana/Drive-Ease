<?php
// ============================================================
// DRIVEREASE - Database Configuration
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'driverease');

define('SITE_NAME', 'DriveEase');
define('SITE_URL', 'http://localhost/driverease');
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/driverease/uploads/vehicles/');
define('UPLOAD_URL', SITE_URL . '/uploads/vehicles/');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="background:#fee;padding:20px;font-family:sans-serif;color:#c00;border:1px solid #c00;margin:20px;">
                <h3>Database Connection Error</h3>
                <p>Could not connect to database. Please make sure:</p>
                <ul>
                    <li>XAMPP MySQL service is running</li>
                    <li>You have imported <strong>driverease.sql</strong> into phpMyAdmin</li>
                    <li>DB credentials in config.php are correct</li>
                </ul>
                <small>' . htmlspecialchars($e->getMessage()) . '</small>
            </div>');
        }
    }
    return $pdo;
}

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE UserID = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function formatCurrency($amount) {
    return 'Rs. ' . number_format($amount, 2);
}

function getVehiclePrimaryImage($vehicleID) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT ImageURL FROM vehicle_images WHERE VehicleID = ? AND IsPrimary = 1 LIMIT 1");
    $stmt->execute([$vehicleID]);
    $row = $stmt->fetch();
    if ($row && file_exists($_SERVER['DOCUMENT_ROOT'] . '/driverease/' . $row['ImageURL'])) {
        return SITE_URL . '/' . $row['ImageURL'];
    }
    return SITE_URL . '/images/no-vehicle.png';
}

function getUnreadAlerts($ownerID) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM alerts WHERE OwnerID = ? AND IsRead = 0");
    $stmt->execute([$ownerID]);
    return $stmt->fetch()['cnt'];
}

function getUnreadNotifications($userID) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE UserID = ? AND IsRead = 0");
    $stmt->execute([$userID]);
    return $stmt->fetch()['cnt'];
}

// Run idle vehicle check and generate alerts (called periodically)
function checkIdleVehicles() {
    $pdo = getDB();
    $sql = "SELECT v.VehicleID, v.OwnerID, CONCAT(v.Make,' ',v.Model) as VName
            FROM vehicles v
            WHERE v.Status = 'available'
              AND v.IsFlashSale = 0
              AND v.VehicleID NOT IN (
                  SELECT DISTINCT VehicleID FROM bookings
                  WHERE Status IN ('pending','approved','active')
                    AND EndDate >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
              )
              AND v.VehicleID NOT IN (
                  SELECT VehicleID FROM alerts
                  WHERE AlertType = 'idle_vehicle'
                    AND CreatedAt >= DATE_SUB(NOW(), INTERVAL 7 DAY)
              )";
    $stmt = $pdo->query($sql);
    $idle = $stmt->fetchAll();
    foreach ($idle as $v) {
        $pdo->prepare("INSERT INTO alerts (VehicleID, OwnerID, AlertType, Message) VALUES (?,?,?,?)")
            ->execute([$v['VehicleID'], $v['OwnerID'], 'idle_vehicle',
                "Your {$v['VName']} has been idle for 14+ days. Consider activating a Flash Sale!"]);
    }
}
?>
