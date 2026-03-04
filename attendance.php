<?php
// attendance.php — Full Attendance Log with Filters
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

$pageTitle = 'Attendance Log';
$pdo = getDB();

// ── Filters ───────────────────────────────────────────────────
$filterDate   = $_GET['date']      ?? date('Y-m-d');
$filterMember = trim($_GET['member'] ?? '');
$filterStatus = $_GET['status']    ?? '';

// Pagination
$perPage     = 15;
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($currentPage - 1) * $perPage;

// Build WHERE
$where  = "WHERE a.date = ?";
$params = [$filterDate];

if ($filterMember !== '') {
    $like    = "%$filterMember%";
    $where  .= " AND (m.first_name LIKE ? OR m.last_name LIKE ? OR CONCAT(m.first_name,' ',m.last_name) LIKE ?)";
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($filterStatus === 'inside') {
    $where .= " AND a.time_out IS NULL";
} elseif ($filterStatus === 'done') {
    $where .= " AND a.time_out IS NOT NULL";
}

// Count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM attendance a JOIN members m ON a.member_id=m.id $where");
$countStmt->execute($params);
$total      = $countStmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

// Fetch
$logStmt = $pdo->prepare(
    "SELECT a.*, CONCAT(m.first_name,' ',m.last_name) AS member_name,
            m.photo, m.membership_type, m.status AS member_status
     FROM attendance a
     JOIN members m ON a.member_id = m.id
     $where
     ORDER BY a.id DESC
     LIMIT $perPage OFFSET $offset"
);
$logStmt->execute($params);
$logs = $logStmt->fetchAll();

// Stats for chosen date
$statsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_visits,
        SUM(CASE WHEN time_out IS NULL THEN 1 ELSE 0 END) AS inside_now,
        SUM(CASE WHEN time_out IS NOT NULL THEN 1 ELSE 0 END) AS completed,
        ROUND(AVG(duration_minutes)) AS avg_duration
     FROM attendance a
     JOIN members m ON a.member_id = m.id
     WHERE a.date = ?"
);
$statsStmt->execute([$filterDate]);
$stats = $statsStmt->fetch();

// ── Manual Time-Out via POST ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['timeout_id'])) {
    $aid     = (int)$_POST['timeout_id'];
    $timeOut = date('Y-m-d H:i:s');

    // Fetch time_in to compute duration
    $tr = $pdo->prepare("SELECT time_in FROM attendance WHERE id=?");
    $tr->execute([$aid]);
    $rec = $tr->fetch();
    if ($rec) {
        $dur = (int) round((strtotime($timeOut) - strtotime($rec['time_in'])) / 60);
        $upd = $pdo->prepare("UPDATE attendance SET time_out=?, duration_minutes=? WHERE id=?");
        $upd->execute([$timeOut, $dur, $aid]);
    }
    redirect("attendance.php?date=$filterDate", 'Time Out recorded successfully.', 'success');
}

// ── Delete record ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $did = (int)$_POST['delete_id'];
    $pdo->prepare("DELETE FROM attendance WHERE id=?")->execute([$did]);
    redirect("attendance.php?date=$filterDate", 'Record deleted.', 'success');
}

include 'includes/header.php';

// Helper
function fmtDuration($min) {
    if ($min === null) return '—';
    $h = intdiv($min, 60); $m = $min % 60;
    return $h > 0 ? "{$h}h {$m}m" : "{$m}m";
}
?>

<!-- Stats Row -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-icon mx-auto" style="background:rgba(233,69,96,.12);color:#e94560;">📋</div>
      <p class="stat-val"><?= $stats['total_visits'] ?? 0 ?></p>
      <p class="stat-lbl">Total Visits</p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-icon mx-auto" style="background:rgba(25,135,84,.12);color:#198754;">✅</div>
      <p class="stat-val"><?= $stats['inside_now'] ?? 0 ?></p>
      <p class="stat-lbl">Inside Now</p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-icon mx-auto" style="background:rgba(13,110,253,.12);color:#0d6efd;">🚪</div>
      <p class="stat-val"><?= $stats['completed'] ?? 0 ?></p>
      <p class="stat-lbl">Completed</p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card text-center">
      <div class="stat-icon mx-auto" style="background:rgba(245,166,35,.12);color:#f5a623;">⏱️</div>
      <p class="stat-val"><?= fmtDuration($stats['avg_duration'] ?? null) ?></p>
      <p class="stat-lbl">Avg Duration</p>
    </div>
  </div>
</div>

<!-- Filter Bar -->
<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label">Date</label>
        <input type="date" name="date" class="form-control" value="<?= sanitize($filterDate) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Search Member</label>
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input type="text" name="member" class="form-control"
                 placeholder="Member name..." value="<?= sanitize($filterMember) ?>">
        </div>
      </div>
      <div class="col-md-2">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="">All</option>
          <option value="inside" <?= $filterStatus==='inside'?'selected':'' ?>>Inside Now</option>
          <option value="done"   <?= $filterStatus==='done'  ?'selected':'' ?>>Completed</option>
        </select>
      </div>
      <div class="col-md-auto">
        <button type="submit" class="btn btn-danger">
          <i class="bi bi-funnel-fill me-1"></i>Filter
        </button>
        <a href="attendance.php" class="btn btn-outline-secondary ms-1">Reset</a>
      </div>
      <div class="col-md-auto ms-auto">
        <a href="attendance_scan.php" class="btn btn-dark">
          <i class="bi bi-qr-code-scan me-1"></i>Open Scanner
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Log Table -->
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h6 class="mb-0 fw-bold">
      <i class="bi bi-clock-history me-2 text-danger"></i>
      Attendance Log —
      <span class="text-muted fw-normal" style="font-size:13px;">
        <?= date('F d, Y', strtotime($filterDate)) ?>
      </span>
      <span class="badge bg-secondary ms-2"><?= number_format($total) ?></span>
    </h6>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>#</th>
          <th>Member</th>
          <th>Membership</th>
          <th>Time In</th>
          <th>Time Out</th>
          <th>Duration</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
        <tr>
          <td colspan="8" class="text-center text-muted py-5">
            <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
            No attendance records for this date / filter.
          </td>
        </tr>
        <?php else: ?>
        <?php foreach ($logs as $i => $log): ?>
        <tr>
          <td class="text-muted"><?= $offset + $i + 1 ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <?php if ($log['photo']): ?>
              <img src="uploads/members/<?= sanitize($log['photo']) ?>"
                   style="width:34px;height:34px;border-radius:50%;object-fit:cover;border:2px solid #eee;"
                   alt="">
              <?php else: ?>
              <div style="width:34px;height:34px;border-radius:50%;
                   background:linear-gradient(135deg,#e94560,#f5a623);
                   display:flex;align-items:center;justify-content:center;
                   font-size:13px;font-weight:700;color:#fff;border:2px solid #eee;flex-shrink:0;">
                <?= strtoupper(substr($log['member_name'],0,1)) ?>
              </div>
              <?php endif; ?>
              <div>
                <a href="member_view.php?id=<?= $log['member_id'] ?>"
                   class="fw-500 text-decoration-none text-dark">
                  <?= sanitize($log['member_name']) ?>
                </a>
              </div>
            </div>
          </td>
          <td>
            <span class="badge bg-<?= membershipColor($log['membership_type']) ?>">
              <?= $log['membership_type'] ?>
            </span>
          </td>
          <td>
            <span class="fw-600 text-success">
              <i class="bi bi-box-arrow-in-right me-1"></i>
              <?= date('h:i A', strtotime($log['time_in'])) ?>
            </span>
          </td>
          <td>
            <?php if ($log['time_out']): ?>
            <span class="fw-600 text-primary">
              <i class="bi bi-box-arrow-right me-1"></i>
              <?= date('h:i A', strtotime($log['time_out'])) ?>
            </span>
            <?php else: ?>
            <span class="badge bg-success">Still Inside</span>
            <?php endif; ?>
          </td>
          <td>
            <span class="fw-500"><?= fmtDuration($log['duration_minutes']) ?></span>
          </td>
          <td>
            <?php if ($log['time_out']): ?>
            <span class="badge bg-secondary">Done</span>
            <?php else: ?>
            <span class="badge bg-success">Inside</span>
            <?php endif; ?>
          </td>
          <td>
            <div class="d-flex gap-1">
              <?php if (!$log['time_out']): ?>
              <!-- Manual time-out button -->
              <form method="POST">
                <input type="hidden" name="timeout_id" value="<?= $log['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-primary"
                        title="Record Time Out"
                        onclick="return confirm('Record Time Out for <?= sanitize($log['member_name']) ?>?')">
                  <i class="bi bi-box-arrow-right"></i>
                </button>
              </form>
              <?php endif; ?>
              <!-- Delete -->
              <form method="POST" onsubmit="return confirmDelete(this)">
                <input type="hidden" name="delete_id" value="<?= $log['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Record">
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
          <a class="page-link"
             href="?date=<?= urlencode($filterDate) ?>&member=<?= urlencode($filterMember) ?>&status=<?= urlencode($filterStatus) ?>&page=<?= $p ?>">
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
