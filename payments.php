<?php
// payments.php — Payments CRUD
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

$pageTitle = 'Payments';
$pdo  = getDB();
$user = getCurrentUser();

// PRE-FILL member if coming from member view
$prefillMember = null;
if (isset($_GET['member_id'])) {
    $ms = $pdo->prepare("SELECT id, first_name, last_name FROM members WHERE id=?");
    $ms->execute([(int)$_GET['member_id']]);
    $prefillMember = $ms->fetch();
}

$errors = []; $old = [];

// --- ADD PAYMENT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $member_id   = (int)($_POST['member_id'] ?? 0);
    $amount      = trim($_POST['amount']       ?? '');
    $pay_date    = trim($_POST['payment_date'] ?? '');
    $method      = trim($_POST['method']       ?? '');
    $notes       = trim($_POST['notes']        ?? '');
    $old         = compact('member_id','amount','pay_date','method','notes');

    if ($member_id <= 0)                     $errors[] = 'Please select a member.';
    if (!is_numeric($amount) || $amount <= 0) $errors[] = 'Amount must be a positive number.';
    if (empty($pay_date))                    $errors[] = 'Payment date is required.';
    if (empty($method))                      $errors[] = 'Payment method is required.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO payments (member_id,amount,payment_date,method,notes,recorded_by) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$member_id, $amount, $pay_date, $method, $notes, $user['id']]);
        redirect('payments.php', 'Payment recorded successfully!', 'success');
    }
}

// --- DELETE PAYMENT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $pid = (int)$_POST['payment_id'];
    if ($pid > 0) {
        $del = $pdo->prepare("DELETE FROM payments WHERE id=?");
        $del->execute([$pid]);
        redirect('payments.php', 'Payment deleted.', 'success');
    }
}

// Fetch all members for dropdown
$allMembers = $pdo->query("SELECT id, first_name, last_name FROM members ORDER BY first_name")->fetchAll();

// Fetch payments
$payments = $pdo->query("SELECT p.*, CONCAT(m.first_name,' ',m.last_name) AS member_name, u.name AS recorder
    FROM payments p
    JOIN members m ON p.member_id = m.id
    JOIN users u ON p.recorded_by = u.id
    ORDER BY p.payment_date DESC LIMIT 50")->fetchAll();

include 'includes/header.php';
?>

<div class="row g-4">
  <!-- ADD PAYMENT FORM -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-plus-circle-fill me-2 text-success"></i>Record Payment</h6>
      </div>
      <div class="card-body p-4">
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger py-2">
          <ul class="mb-0 ps-3 small"><?php foreach($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="POST" novalidate>
          <input type="hidden" name="action" value="add">
          <div class="mb-3">
            <label class="form-label">Member *</label>
            <select name="member_id" class="form-select" required>
              <option value="">Select Member</option>
              <?php foreach($allMembers as $mem): ?>
              <option value="<?= $mem['id'] ?>"
                <?php
                  $selId = (int)($old['member_id'] ?? $prefillMember['id'] ?? 0);
                  echo $selId === $mem['id'] ? 'selected' : '';
                ?>>
                <?= sanitize($mem['first_name'].' '.$mem['last_name']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Amount (₱) *</label>
            <input type="number" name="amount" class="form-control" min="1" step="0.01"
                   value="<?= sanitize($old['amount'] ?? '') ?>" placeholder="0.00" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Payment Date *</label>
            <input type="date" name="payment_date" class="form-control"
                   value="<?= sanitize($old['pay_date'] ?? date('Y-m-d')) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Method *</label>
            <select name="method" class="form-select" required>
              <option value="">Select Method</option>
              <?php foreach(['Cash','GCash','Bank Transfer','Card'] as $mt): ?>
              <option value="<?= $mt ?>" <?= ($old['method']??'')===$mt?'selected':'' ?>><?= $mt ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-4">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control" rows="2" placeholder="Optional note..."><?= sanitize($old['notes']??'') ?></textarea>
          </div>
          <button type="submit" class="btn btn-success w-100">
            <i class="bi bi-check-circle-fill me-2"></i>Record Payment
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- PAYMENT LIST -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-cash-stack me-2 text-success"></i>Recent Payments</h6>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr><th>#</th><th>Member</th><th>Amount</th><th>Date</th><th>Method</th><th>Recorded By</th><th></th></tr>
          </thead>
          <tbody>
            <?php if(empty($payments)): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">No payments yet.</td></tr>
            <?php else: ?>
            <?php foreach($payments as $i=>$p): ?>
            <tr>
              <td class="text-muted"><?= $i+1 ?></td>
              <td class="fw-500"><?= sanitize($p['member_name']) ?></td>
              <td class="text-success fw-700">₱<?= number_format($p['amount'],2) ?></td>
              <td><?= date('M d, Y', strtotime($p['payment_date'])) ?></td>
              <td><span class="badge bg-secondary"><?= $p['method'] ?></span></td>
              <td class="text-muted"><?= sanitize($p['recorder']) ?></td>
              <td>
                <form method="POST" onsubmit="return confirmDelete(this)">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="payment_id" value="<?= $p['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              </td>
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
