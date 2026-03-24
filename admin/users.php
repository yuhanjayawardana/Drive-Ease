<?php
require_once '../includes/config.php';
requireRole('admin');
$pageTitle = 'Manage Users';
$pdo = getDB();

// Handle suspend/unsuspend/delete
if ($_GET['action'] ?? '') {
    $uid = (int)($_GET['uid'] ?? 0);
    if ($uid && $uid !== $_SESSION['user_id']) {
        if ($_GET['action'] === 'suspend') {
            $pdo->prepare("UPDATE users SET IsSuspended=1 WHERE UserID=?")->execute([$uid]);
            setFlash('success', 'User suspended.');
        } elseif ($_GET['action'] === 'activate') {
            $pdo->prepare("UPDATE users SET IsSuspended=0 WHERE UserID=?")->execute([$uid]);
            setFlash('success', 'User activated.');
        } elseif ($_GET['action'] === 'delete') {
            $pdo->prepare("DELETE FROM users WHERE UserID=? AND Role != 'admin'")->execute([$uid]);
            setFlash('success', 'User deleted.');
        }
    }
    redirect(SITE_URL . '/admin/users.php');
}

$roleFilter = $_GET['role'] ?? '';
$where = $roleFilter ? "WHERE Role = ?" : "WHERE 1";
$params = $roleFilter ? [$roleFilter] : [];
$stmt = $pdo->prepare("SELECT * FROM users $where ORDER BY CreatedAt DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

include '../includes/header.php';
?>
<div class="dashboard-wrapper">
  <?php include 'sidebar.php'; ?>
  <div class="dashboard-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h4 class="fw-bold mb-0"><i class="fas fa-users me-2 text-warning"></i>User Management</h4>
      <div>
        <a href="?role=customer" class="btn btn-sm <?= $roleFilter==='customer'?'btn-dark':'btn-outline-dark' ?>">Customers</a>
        <a href="?role=owner" class="btn btn-sm <?= $roleFilter==='owner'?'btn-dark':'btn-outline-dark' ?> ms-1">Owners</a>
        <a href="?" class="btn btn-sm <?= !$roleFilter?'btn-warning':'btn-outline-secondary' ?> ms-1">All</a>
      </div>
    </div>

    <div class="table-card">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach($users as $u): ?>
            <tr>
              <td><?= $u['UserID'] ?></td>
              <td class="fw-semibold"><?= sanitize($u['FullName']) ?></td>
              <td><?= sanitize($u['Email']) ?></td>
              <td><?= sanitize($u['Phone']) ?></td>
              <td><span class="badge bg-<?= $u['Role']==='admin'?'danger':($u['Role']==='owner'?'warning text-dark':'primary') ?>"><?= ucfirst($u['Role']) ?></span></td>
              <td>
                <?php if($u['IsSuspended']): ?>
                  <span class="status-badge status-declined">Suspended</span>
                <?php else: ?>
                  <span class="status-badge status-approved">Active</span>
                <?php endif; ?>
              </td>
              <td><small><?= date('d M Y', strtotime($u['CreatedAt'])) ?></small></td>
              <td>
                <?php if($u['UserID'] !== $_SESSION['user_id'] && $u['Role'] !== 'admin'): ?>
                  <?php if($u['IsSuspended']): ?>
                    <a href="?action=activate&uid=<?= $u['UserID'] ?>" class="btn btn-xs btn-outline-success btn-sm">Activate</a>
                  <?php else: ?>
                    <a href="?action=suspend&uid=<?= $u['UserID'] ?>" class="btn btn-sm btn-outline-warning">Suspend</a>
                  <?php endif; ?>
                  <a href="?action=delete&uid=<?= $u['UserID'] ?>" class="btn btn-sm btn-outline-danger ms-1"
                     data-confirm="Are you sure you want to delete this user?">Delete</a>
                <?php else: ?>
                  <span class="text-muted small">—</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
