<?php
// dashboard.php
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

$pageTitle = 'Dashboard';
$pdo = getDB();

// Member stats
$totalMembers  = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE status=?");
$stmt->execute(['Active']); $activeMembers  = $stmt->fetchColumn();
$stmt->execute(['Expired']); $expiredMembers = $stmt->fetchColumn();

// Revenue
$monthRevenue = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE MONTH(payment_date)=MONTH(NOW()) AND YEAR(payment_date)=YEAR(NOW())")->fetchColumn();

// Attendance today
$today = date('Y-m-d');
$todayVisits = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE date=?");
$todayVisits->execute([$today]); $todayVisits = $todayVisits->fetchColumn();

$insideNow = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE date=? AND time_out IS NULL");
$insideNow->execute([$today]); $insideNow = $insideNow->fetchColumn();

// Expiring soon (7 days)
$expireStmt = $pdo->prepare("SELECT * FROM members WHERE status='Active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY end_date");
$expireStmt->execute(); $expiringSoon = $expireStmt->fetchAll();

// Recent members
$recentMembers = $pdo->query("SELECT * FROM members ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Recent attendance
$recentAtt = $pdo->prepare(
    "SELECT a.*, CONCAT(m.first_name,' ',m.last_name) AS member_name, m.photo, m.membership_type
     FROM attendance a JOIN members m ON a.member_id=m.id
     WHERE a.date=? ORDER BY a.id DESC LIMIT 6"
);
$recentAtt->execute([$today]); $recentAtt = $recentAtt->fetchAll();

include 'includes/header.php';
?>

<!-- STAT CARDS -->
<div class="row g-4 mb-4">
  <div class="col-md-2 col-sm-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(233,69,96,.12);color:#e94560;">🏃</div>
      <p class="stat-val"><?= number_format($totalMembers) ?></p>
      <p class="stat-lbl">Total Members</p>
    </div>
  </div>
  <div class="col-md-2 col-sm-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(25,135,84,.12);color:#198754;">✅</div>
      <p class="stat-val"><?= number_format($activeMembers) ?></p>
      <p class="stat-lbl">Active</p>
    </div>
  </div>
  <div class="col-md-2 col-sm-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(220,53,69,.12);color:#dc3545;">⏰</div>
      <p class="stat-val"><?= number_format($expiredMembers) ?></p>
      <p class="stat-lbl">Expired</p>
    </div>
  </div>
  <div class="col-md-2 col-sm-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:rgba(245,166,35,.12);color:#f5a623;">💰</div>
      <p class="stat-val">₱<?= number_format($monthRevenue, 0) ?></p>
      <p class="stat-lbl">This Month</p>
    </div>
  </div>
  <div class="col-md-2 col-sm-4">
    <a href="attendance.php" class="text-decoration-none">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(13,110,253,.12);color:#0d6efd;">📋</div>
        <p class="stat-val"><?= number_format($todayVisits) ?></p>
        <p class="stat-lbl">Today's Visits</p>
      </div>
    </a>
  </div>
  <div class="col-md-2 col-sm-4">
    <a href="attendance_scan.php" class="text-decoration-none">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(111,66,193,.12);color:#6f42c1;">🏠</div>
        <p class="stat-val"><?= number_format($insideNow) ?></p>
        <p class="stat-lbl">Inside Now</p>
      </div>
    </a>
  </div>
</div>

<!-- Expiry alerts -->
<?php if (!empty($expiringSoon)): ?>
<div class="alert alert-warning d-flex align-items-start gap-2 mb-4">
  <i class="bi bi-exclamation-triangle-fill fs-5 mt-1"></i>
  <div>
    <strong><?= count($expiringSoon) ?> membership(s) expiring within 7 days:</strong>
    <ul class="mb-0 mt-1">
      <?php foreach($expiringSoon as $ms): ?>
      <li><?= sanitize($ms['first_name'].' '.$ms['last_name']) ?> — expires <strong><?= date('M d, Y', strtotime($ms['end_date'])) ?></strong></li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>
<?php endif; ?>

<div class="row g-4">
  <!-- Today's Attendance -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2 text-danger"></i>Today's Attendance</h6>
        <div class="d-flex gap-2">
          <a href="attendance_scan.php" class="btn btn-sm btn-dark">
            <i class="bi bi-qr-code-scan me-1"></i>Scan QR
          </a>
          <a href="attendance.php" class="btn btn-sm btn-outline-secondary">View All</a>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr><th>Member</th><th>Time In</th><th>Time Out</th><th>Duration</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php if (empty($recentAtt)): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">
              <i class="bi bi-qr-code-scan fs-2 d-block mb-2"></i>No scans today yet.
            </td></tr>
            <?php else: ?>
            <?php foreach($recentAtt as $a): ?>
            <?php
              $dur = '';
              if ($a['duration_minutes'] !== null) {
                $h = intdiv($a['duration_minutes'],60); $mn = $a['duration_minutes']%60;
                $dur = $h > 0 ? "{$h}h {$mn}m" : "{$mn}m";
              }
            ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <?php if ($a['photo']): ?>
                  <img src="uploads/members/<?= sanitize($a['photo']) ?>"
                       style="width:30px;height:30px;border-radius:50%;object-fit:cover;border:2px solid #eee;">
                  <?php else: ?>
                  <div style="width:30px;height:30px;border-radius:50%;
                       background:linear-gradient(135deg,#e94560,#f5a623);
                       display:flex;align-items:center;justify-content:center;
                       color:#fff;font-size:12px;font-weight:700;">
                    <?= strtoupper(substr($a['member_name'],0,1)) ?>
                  </div>
                  <?php endif; ?>
                  <span class="fw-500" style="font-size:13px;"><?= sanitize($a['member_name']) ?></span>
                </div>
              </td>
              <td class="text-success fw-600"><?= date('h:i A', strtotime($a['time_in'])) ?></td>
              <td><?= $a['time_out'] ? '<span class="text-primary fw-600">'.date('h:i A', strtotime($a['time_out'])).'</span>' : '<span class="badge bg-success">Inside</span>' ?></td>
              <td><?= $dur ?: '—' ?></td>
              <td>
                <span class="badge bg-<?= $a['time_out']?'secondary':'success' ?>">
                  <?= $a['time_out'] ? 'Done' : 'Inside' ?>
                </span>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Recent Members + Quick Actions -->
  <div class="col-lg-5">
    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="bi bi-people-fill me-2 text-danger"></i>Recent Members</h6>
        <a href="members.php" class="btn btn-sm btn-outline-secondary">View All</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Name</th><th>Type</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach($recentMembers as $m): ?>
            <tr>
              <td>
                <a href="member_view.php?id=<?= $m['id'] ?>" class="text-decoration-none fw-500 text-dark" style="font-size:13px;">
                  <?= sanitize($m['first_name'].' '.$m['last_name']) ?>
                </a>
              </td>
              <td><span class="badge bg-<?= membershipColor($m['membership_type']) ?>" style="font-size:10px;"><?= $m['membership_type'] ?></span></td>
              <td><span class="badge bg-<?= statusColor($m['status']) ?>" style="font-size:10px;"><?= $m['status'] ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-body p-4">
        <h6 class="fw-bold mb-3">Quick Actions</h6>
        <div class="d-grid gap-2">
          <a href="attendance_scan.php" class="btn btn-danger">
            <i class="bi bi-qr-code-scan me-2"></i>Open QR Scanner
          </a>
          <a href="member_add.php" class="btn btn-dark">
            <i class="bi bi-person-plus-fill me-2"></i>Add New Member
          </a>
          <a href="payments.php" class="btn btn-outline-secondary">
            <i class="bi bi-cash-coin me-2"></i>Record Payment
          </a>
          <a href="attendance.php" class="btn btn-outline-secondary">
            <i class="bi bi-clock-history me-2"></i>View Attendance Log
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
