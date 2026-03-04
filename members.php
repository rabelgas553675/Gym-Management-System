<?php
// members.php — READ with Search + Pagination
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

$pageTitle = 'All Members';
$pdo = getDB();

// Search
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

// Pagination
$perPage     = 10;
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($currentPage - 1) * $perPage;

// Build query
$where  = "WHERE 1=1";
$params = [];
if ($search !== '') {
    $where   .= " AND (m.first_name LIKE ? OR m.last_name LIKE ? OR m.email LIKE ? OR m.phone LIKE ?)";
    $like     = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($status !== '') {
    $where   .= " AND m.status = ?";
    $params[] = $status;
}

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM members m $where");
$countStmt->execute($params);
$total     = $countStmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

// Fetch members
$stmt = $pdo->prepare("SELECT m.*, u.name AS added_by_name
    FROM members m
    LEFT JOIN users u ON m.added_by = u.id
    $where ORDER BY m.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$members = $stmt->fetchAll();

include 'includes/header.php';
?>

<!-- Filter Bar -->
<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label">Search</label>
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input type="text" name="search" class="form-control"
                 placeholder="Name, email, or phone..."
                 value="<?= sanitize($search) ?>">
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="">All Status</option>
          <?php foreach(['Active','Expired','Suspended'] as $s): ?>
          <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-auto">
        <button type="submit" class="btn btn-danger"><i class="bi bi-search me-1"></i>Search</button>
        <a href="members.php" class="btn btn-outline-secondary ms-1">Reset</a>
      </div>
      <div class="col-md-auto ms-md-auto">
        <a href="member_add.php" class="btn btn-dark">
          <i class="bi bi-person-plus-fill me-1"></i>Add Member
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Members Table -->
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h6 class="mb-0 fw-bold"><i class="bi bi-people-fill me-2 text-danger"></i>Members
      <span class="badge bg-secondary ms-2"><?= number_format($total) ?></span>
    </h6>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>#</th><th>Name</th><th>Contact</th><th>Membership</th>
          <th>Start</th><th>End</th><th>Fee</th><th>Status</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($members)): ?>
        <tr><td colspan="9" class="text-center text-muted py-5">
          <i class="bi bi-person-x fs-2 d-block mb-2"></i>No members found.
        </td></tr>
        <?php else: ?>
        <?php foreach($members as $i => $m): ?>
        <tr>
          <td class="text-muted"><?= $offset + $i + 1 ?></td>
          <td>
            <div class="fw-600"><?= sanitize($m['first_name'].' '.$m['last_name']) ?></div>
            <small class="text-muted"><?= sanitize($m['email']) ?></small>
          </td>
          <td><?= sanitize($m['phone']) ?></td>
          <td><span class="badge bg-<?= membershipColor($m['membership_type']) ?>"><?= $m['membership_type'] ?></span></td>
          <td><?= date('M d, Y', strtotime($m['start_date'])) ?></td>
          <td><?= date('M d, Y', strtotime($m['end_date'])) ?></td>
          <td>₱<?= number_format($m['fee'], 2) ?></td>
          <td><span class="badge bg-<?= statusColor($m['status']) ?>"><?= $m['status'] ?></span></td>
          <td>
            <div class="d-flex gap-1">
              <a href="member_view.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-info" title="View">
                <i class="bi bi-eye"></i>
              </a>
              <a href="member_edit.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                <i class="bi bi-pencil"></i>
              </a>
              <form method="POST" action="member_delete.php" onsubmit="return confirmDelete(this)">
                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
  <div class="card-footer bg-white">
    <nav>
      <ul class="pagination pagination-sm mb-0 justify-content-center">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <li class="page-item <?= $p===$currentPage?'active':'' ?>">
          <a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>">
            <?= $p ?>
          </a>
        </li>
        <?php endfor; ?>
      </ul>
    </nav>
  </div>
  <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
