<?php
// member_view.php — with Photo, QR Code, and Printable ID Card
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

$pdo = getDB();
$id  = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT m.*, u.name AS added_by_name FROM members m LEFT JOIN users u ON m.added_by=u.id WHERE m.id=?");
$stmt->execute([$id]);
$m = $stmt->fetch();
if (!$m) redirect('members.php','Member not found.','error');

// Payment history
$payStmt = $pdo->prepare("SELECT p.*, u.name AS recorder FROM payments p LEFT JOIN users u ON p.recorded_by=u.id WHERE p.member_id=? ORDER BY p.payment_date DESC");
$payStmt->execute([$id]);
$payments   = $payStmt->fetchAll();
$totalPaid  = array_sum(array_column($payments,'amount'));
$pageTitle  = 'Member Details';

// Resolve photo & QR paths
$photoSrc = $m['photo']   ? 'uploads/members/' . $m['photo']    : null;
$qrSrc    = $m['qr_code'] ? 'uploads/qrcodes/' . $m['qr_code'] : null;

// Fallback: generate QR on-the-fly via URL if no saved file
$qrFallback = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data='
    . urlencode("IronFit Gym\nID: {$m['id']}\nName: {$m['first_name']} {$m['last_name']}\nEmail: {$m['email']}\nMembership: {$m['membership_type']}");

include 'includes/header.php';
?>

<!-- Print styles (hidden on screen) -->
<style>
@media print {
  .sidebar,.topbar,.no-print,.breadcrumb,
  .btn, .alert, .card-header .btn { display:none!important; }
  .main { margin-left:0!important; }
  .content { padding:0!important; }
  body { background:#fff!important; }
  .id-card-print { display:block!important; }
  .hide-on-print  { display:none!important; }
}
.id-card-print { display:none; }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="members.php" class="text-decoration-none">Members</a></li>
      <li class="breadcrumb-item active"><?= sanitize($m['first_name'].' '.$m['last_name']) ?></li>
    </ol>
  </nav>
  <button class="btn btn-outline-dark btn-sm" onclick="window.print()">
    <i class="bi bi-printer-fill me-1"></i>Print ID Card
  </button>
</div>

<!-- ═══════════════════════════════════ PRINTABLE ID CARD ══ -->
<div class="id-card-print mb-4" style="
     width:340px;margin:20px auto;border-radius:18px;overflow:hidden;
     box-shadow:0 8px 32px rgba(0,0,0,.25);font-family:'Poppins',sans-serif;">
  <!-- Header -->
  <div style="background:linear-gradient(135deg,#1a1a2e,#e94560);padding:18px 20px;display:flex;align-items:center;gap:14px;">
    <div style="font-size:32px;">🏋️</div>
    <div>
      <div style="color:#fff;font-weight:700;font-size:17px;line-height:1.2;">IronFit Gym</div>
      <div style="color:rgba(255,255,255,.7);font-size:11px;">Member ID Card</div>
    </div>
  </div>
  <!-- Body -->
  <div style="background:#fff;padding:20px;display:flex;gap:16px;align-items:flex-start;">
    <!-- Photo -->
    <div style="flex-shrink:0;">
      <?php if ($photoSrc): ?>
      <img src="<?= $photoSrc ?>" alt="Photo"
           style="width:80px;height:80px;border-radius:12px;object-fit:cover;border:3px solid #e94560;">
      <?php else: ?>
      <div style="width:80px;height:80px;border-radius:12px;
           background:linear-gradient(135deg,#e94560,#f5a623);
           display:flex;align-items:center;justify-content:center;
           font-size:32px;color:#fff;font-weight:700;border:3px solid #e94560;">
        <?= strtoupper(substr($m['first_name'],0,1)) ?>
      </div>
      <?php endif; ?>
    </div>
    <!-- Info -->
    <div style="flex:1;min-width:0;">
      <div style="font-weight:700;font-size:15px;color:#1a1a2e;margin-bottom:2px;">
        <?= sanitize($m['first_name'].' '.$m['last_name']) ?>
      </div>
      <div style="font-size:11px;color:#888;margin-bottom:8px;"><?= sanitize($m['email']) ?></div>
      <div style="display:flex;gap:6px;margin-bottom:6px;flex-wrap:wrap;">
        <span style="background:<?= $m['status']==='Active'?'#d4edda':'#f8d7da' ?>;
              color:<?= $m['status']==='Active'?'#155724':'#721c24' ?>;
              font-size:10px;padding:2px 8px;border-radius:20px;font-weight:600;">
          <?= $m['status'] ?>
        </span>
        <span style="background:#cfe2ff;color:#084298;font-size:10px;padding:2px 8px;border-radius:20px;font-weight:600;">
          <?= $m['membership_type'] ?>
        </span>
      </div>
      <div style="font-size:11px;color:#555;"><strong>Valid Until:</strong> <?= date('M d, Y', strtotime($m['end_date'])) ?></div>
      <div style="font-size:11px;color:#555;"><strong>Member #:</strong> <?= str_pad($m['id'],5,'0',STR_PAD_LEFT) ?></div>
    </div>
  </div>
  <!-- QR -->
  <div style="background:#f8f9fa;padding:14px 20px;display:flex;align-items:center;gap:16px;border-top:1px solid #eee;">
    <?php $qrDisplay = ($qrSrc && file_exists($qrSrc)) ? $qrSrc : $qrFallback; ?>
    <img src="<?= $qrDisplay ?>" alt="QR Code" style="width:70px;height:70px;">
    <div style="font-size:10px;color:#888;line-height:1.5;">
      Scan to verify<br>membership status.<br>
      <strong style="color:#e94560;">IronFit Gym</strong><br>
      Davao City
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════ SCREEN VIEW ══════════ -->
<div class="row g-4 hide-on-print">
  <!-- Left: Profile Card -->
  <div class="col-lg-4">
    <div class="card text-center p-4">
      <!-- Photo -->
      <?php if ($photoSrc): ?>
      <img src="<?= $photoSrc ?>" alt="Photo"
           style="width:100px;height:100px;border-radius:50%;object-fit:cover;
                  border:4px solid #e94560;margin:0 auto 16px;">
      <?php else: ?>
      <div style="width:100px;height:100px;border-radius:50%;margin:0 auto 16px;
           background:linear-gradient(135deg,#e94560,#f5a623);
           display:flex;align-items:center;justify-content:center;
           font-size:40px;color:#fff;font-weight:700;">
        <?= strtoupper(substr($m['first_name'],0,1)) ?>
      </div>
      <?php endif; ?>
      <h5 class="fw-700 mb-1"><?= sanitize($m['first_name'].' '.$m['last_name']) ?></h5>
      <p class="text-muted mb-1" style="font-size:13px;"><?= sanitize($m['email']) ?></p>
      <p class="text-muted mb-3" style="font-size:12px;">Member #<?= str_pad($m['id'],5,'0',STR_PAD_LEFT) ?></p>
      <span class="badge bg-<?= statusColor($m['status']) ?> fs-6 px-3 py-2 mb-3"><?= $m['status'] ?></span>
      <div class="d-grid gap-2">
        <a href="member_edit.php?id=<?= $m['id'] ?>" class="btn btn-warning text-white fw-600">
          <i class="bi bi-pencil me-1"></i>Edit Member
        </a>
        <button class="btn btn-outline-dark" onclick="window.print()">
          <i class="bi bi-printer-fill me-1"></i>Print ID Card
        </button>
        <a href="members.php" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left me-1"></i>Back to List
        </a>
      </div>
    </div>

    <!-- QR Code Card -->
    <div class="card mt-4">
      <div class="card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-qr-code me-2 text-dark"></i>Member QR Code</h6>
      </div>
      <div class="card-body text-center p-4">
        <?php $qrDisplay = ($qrSrc && file_exists($qrSrc)) ? $qrSrc : $qrFallback; ?>
        <img src="<?= $qrDisplay ?>" alt="QR Code"
             style="width:160px;height:160px;border:1px solid #eee;border-radius:8px;padding:4px;">
        <p class="text-muted mt-2 mb-0" style="font-size:12px;">
          Scan to verify membership
        </p>
        <a href="<?= $qrDisplay ?>" download="qr_member_<?= $m['id'] ?>.png"
           class="btn btn-sm btn-outline-dark mt-2">
          <i class="bi bi-download me-1"></i>Download QR
        </a>
      </div>
    </div>

    <!-- Stats -->
    <div class="card mt-4">
      <div class="card-body">
        <h6 class="fw-bold mb-3">Quick Stats</h6>
        <div class="d-flex justify-content-between py-2 border-bottom">
          <span class="text-muted">Total Paid</span>
          <strong class="text-success">₱<?= number_format($totalPaid,2) ?></strong>
        </div>
        <div class="d-flex justify-content-between py-2 border-bottom">
          <span class="text-muted">Payments</span>
          <strong><?= count($payments) ?></strong>
        </div>
        <div class="d-flex justify-content-between py-2 border-bottom">
          <span class="text-muted">Member Since</span>
          <strong><?= date('M Y', strtotime($m['created_at'])) ?></strong>
        </div>
        <div class="d-flex justify-content-between py-2">
          <span class="text-muted">Added By</span>
          <strong><?= sanitize($m['added_by_name']) ?></strong>
        </div>
      </div>
    </div>
  </div>

  <!-- Right: Info + Payments -->
  <div class="col-lg-8">
    <div class="card mb-4">
      <div class="card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-person-lines-fill me-2"></i>Member Information</h6>
      </div>
      <div class="card-body p-4">
        <div class="row g-3">
          <?php $info = [
            'Phone'       => $m['phone'],
            'Gender'      => $m['gender'],
            'Birthdate'   => date('M d, Y', strtotime($m['birthdate'])),
            'Address'     => $m['address'],
            'Membership'  => $m['membership_type'],
            'Fee'         => '₱'.number_format($m['fee'],2),
            'Start Date'  => date('M d, Y', strtotime($m['start_date'])),
            'End Date'    => date('M d, Y', strtotime($m['end_date'])),
          ];
          foreach ($info as $label => $val): ?>
          <div class="col-md-6">
            <label class="form-label text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.8px;"><?= $label ?></label>
            <p class="mb-0 fw-500"><?= sanitize($val) ?></p>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Payment History -->
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="bi bi-receipt me-2 text-success"></i>Payment History</h6>
        <a href="payments.php?member_id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-success">
          <i class="bi bi-plus me-1"></i>Add Payment
        </a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>#</th><th>Date</th><th>Amount</th><th>Method</th><th>Notes</th></tr></thead>
          <tbody>
            <?php if(empty($payments)): ?>
            <tr><td colspan="5" class="text-center text-muted py-3">No payments recorded.</td></tr>
            <?php else: ?>
            <?php foreach($payments as $i=>$p): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><?= date('M d, Y', strtotime($p['payment_date'])) ?></td>
              <td class="text-success fw-600">₱<?= number_format($p['amount'],2) ?></td>
              <td><span class="badge bg-secondary"><?= $p['method'] ?></span></td>
              <td class="text-muted"><?= sanitize($p['notes'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
