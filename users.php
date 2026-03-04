<?php
// users.php — Admin Only: Manage Staff Accounts
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireAdmin();

$pageTitle = 'Manage Users';
$pdo  = getDB();
$me   = getCurrentUser();
$errors = []; $old = [];

// DELETE USER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $uid = (int)$_POST['user_id'];
    if ($uid === $me['id']) {
        redirect('users.php', 'You cannot delete your own account.', 'error');
    }
    $del = $pdo->prepare("DELETE FROM users WHERE id=? AND role != 'admin'");
    $del->execute([$uid]);
    redirect('users.php', 'User deleted.', 'success');
}

// CHANGE ROLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'role') {
    $uid  = (int)$_POST['user_id'];
    $role = in_array($_POST['role'], ['admin','staff']) ? $_POST['role'] : 'staff';
    if ($uid !== $me['id']) {
        $upd = $pdo->prepare("UPDATE users SET role=? WHERE id=?");
        $upd->execute([$role, $uid]);
    }
    redirect('users.php', 'Role updated.', 'success');
}

// Fetch all users
$users = $pdo->query("SELECT u.*, (SELECT COUNT(*) FROM members WHERE added_by=u.id) AS members_added FROM users u ORDER BY u.created_at DESC")->fetchAll();

include 'includes/header.php';
?>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h6 class="mb-0 fw-bold"><i class="bi bi-shield-lock-fill me-2 text-danger"></i>System Users</h6>
    <a href="register.php" class="btn btn-sm btn-dark" target="_blank">
      <i class="bi bi-person-plus me-1"></i>Add User
    </a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Members Added</th><th>Last Login</th><th>Joined</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach($users as $i=>$u): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div style="width:32px;height:32px;border-radius:50%;
                   background:linear-gradient(135deg,#e94560,#f5a623);
                   display:flex;align-items:center;justify-content:center;
                   color:#fff;font-weight:700;font-size:13px;flex-shrink:0;">
                <?= strtoupper(substr($u['name'],0,1)) ?>
              </div>
              <span class="fw-500"><?= sanitize($u['name']) ?>
                <?php if($u['id']==$me['id']): ?><small class="text-muted">(you)</small><?php endif; ?>
              </span>
            </div>
          </td>
          <td class="text-muted"><?= sanitize($u['email']) ?></td>
          <td>
            <span class="badge bg-<?= $u['role']==='admin'?'danger':'primary' ?>">
              <?= ucfirst($u['role']) ?>
            </span>
          </td>
          <td><?= $u['members_added'] ?></td>
          <td class="text-muted" style="font-size:12px;">
            <?= $u['last_login'] ? date('M d, Y H:i', strtotime($u['last_login'])) : '—' ?>
          </td>
          <td class="text-muted" style="font-size:12px;"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
          <td>
            <?php if($u['id'] != $me['id']): ?>
            <div class="d-flex gap-1">
              <!-- Change role -->
              <form method="POST" class="d-inline">
                <input type="hidden" name="action" value="role">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <input type="hidden" name="role" value="<?= $u['role']==='admin'?'staff':'admin' ?>">
                <button type="submit" class="btn btn-sm btn-outline-<?= $u['role']==='admin'?'secondary':'danger' ?>"
                        onclick="return confirm('Change role to <?= $u['role']==='admin'?'Staff':'Admin' ?>?')">
                  <i class="bi bi-arrow-repeat"></i> <?= $u['role']==='admin'?'→ Staff':'→ Admin' ?>
                </button>
              </form>
              <!-- Delete -->
              <form method="POST" onsubmit="return confirmDelete(this)">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
            </div>
            <?php else: ?>
            <span class="text-muted small">Current user</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
