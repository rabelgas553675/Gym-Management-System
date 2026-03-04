<?php
// attendance_scan.php — QR Scanner Kiosk (Time In / Time Out)
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

$pageTitle = 'QR Scanner';
$pdo = getDB();

// ── AJAX handler: process scanned QR data ────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['qr_data'])) {
    header('Content-Type: application/json');

    $raw = trim($_POST['qr_data'] ?? '');

    // Parse member ID from QR data format:
    // "IronFit Gym\nID: 3\nName: ..."
    $memberId = null;
    if (preg_match('/ID:\s*(\d+)/i', $raw, $m)) {
        $memberId = (int)$m[1];
    }

    if (!$memberId) {
        echo json_encode(['success' => false, 'message' => 'Invalid QR code. Not a gym member QR.']);
        exit();
    }

    // Fetch member
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$memberId]);
    $member = $stmt->fetch();

    if (!$member) {
        echo json_encode(['success' => false, 'message' => 'Member not found in system.']);
        exit();
    }

    if ($member['status'] === 'Suspended') {
        echo json_encode([
            'success'  => false,
            'message'  => 'Membership is SUSPENDED. Entry denied.',
            'member'   => $member['first_name'] . ' ' . $member['last_name'],
            'status'   => 'suspended'
        ]);
        exit();
    }

    if ($member['status'] === 'Expired') {
        echo json_encode([
            'success'  => false,
            'message'  => 'Membership is EXPIRED. Please renew first.',
            'member'   => $member['first_name'] . ' ' . $member['last_name'],
            'status'   => 'expired'
        ]);
        exit();
    }

    // Check if member already timed in today (no time_out yet)
    $today = date('Y-m-d');
    $openStmt = $pdo->prepare(
        "SELECT * FROM attendance WHERE member_id = ? AND date = ? AND time_out IS NULL ORDER BY id DESC LIMIT 1"
    );
    $openStmt->execute([$memberId, $today]);
    $openRecord = $openStmt->fetch();

    if ($openRecord) {
        // ── TIME OUT ──────────────────────────────────────────
        $timeOut  = date('Y-m-d H:i:s');
        $timeIn   = new DateTime($openRecord['time_in']);
        $timeOutDt= new DateTime($timeOut);
        $duration = (int) round(($timeOutDt->getTimestamp() - $timeIn->getTimestamp()) / 60);

        $upd = $pdo->prepare(
            "UPDATE attendance SET time_out = ?, duration_minutes = ? WHERE id = ?"
        );
        $upd->execute([$timeOut, $duration, $openRecord['id']]);

        $hours = intdiv($duration, 60);
        $mins  = $duration % 60;
        $durationStr = $hours > 0 ? "{$hours}h {$mins}m" : "{$mins}m";

        echo json_encode([
            'success'      => true,
            'action'       => 'timeout',
            'member_id'    => $memberId,
            'member'       => $member['first_name'] . ' ' . $member['last_name'],
            'photo'        => $member['photo'] ? 'uploads/members/' . $member['photo'] : null,
            'membership'   => $member['membership_type'],
            'status'       => $member['status'],
            'time_in'      => date('h:i A', strtotime($openRecord['time_in'])),
            'time_out'     => date('h:i A', strtotime($timeOut)),
            'duration'     => $durationStr,
            'message'      => "Time Out recorded! Duration: {$durationStr}",
        ]);
    } else {
        // ── TIME IN ───────────────────────────────────────────
        $timeIn = date('Y-m-d H:i:s');
        $ins = $pdo->prepare(
            "INSERT INTO attendance (member_id, time_in, date) VALUES (?, ?, ?)"
        );
        $ins->execute([$memberId, $timeIn, $today]);

        echo json_encode([
            'success'    => true,
            'action'     => 'timein',
            'member_id'  => $memberId,
            'member'     => $member['first_name'] . ' ' . $member['last_name'],
            'photo'      => $member['photo'] ? 'uploads/members/' . $member['photo'] : null,
            'membership' => $member['membership_type'],
            'status'     => $member['status'],
            'time_in'    => date('h:i A', strtotime($timeIn)),
            'end_date'   => date('M d, Y', strtotime($member['end_date'])),
            'message'    => 'Time In recorded! Welcome to IronFit Gym!',
        ]);
    }
    exit();
}

// ── Fetch today's attendance summary ────────────────────────
$today = date('Y-m-d');
$todayStmt = $pdo->prepare(
    "SELECT a.*, CONCAT(m.first_name,' ',m.last_name) AS member_name,
            m.photo, m.membership_type
     FROM attendance a
     JOIN members m ON a.member_id = m.id
     WHERE a.date = ?
     ORDER BY a.id DESC LIMIT 20"
);
$todayStmt->execute([$today]);
$todayLogs = $todayStmt->fetchAll();

$insideCount = $pdo->prepare(
    "SELECT COUNT(*) FROM attendance WHERE date = ? AND time_out IS NULL"
);
$insideCount->execute([$today]);
$insideNow = $insideCount->fetchColumn();

include 'includes/header.php';
?>

<style>
/* Scanner UI */
.scanner-wrap {
  background:linear-gradient(135deg,#0f0f1a,#1a1a2e);
  border-radius:20px;padding:28px;
  box-shadow:0 8px 32px rgba(0,0,0,.25);
}
#reader {
  border-radius:14px;overflow:hidden;
  border:3px solid rgba(233,69,96,.5);
}
#reader video { border-radius:12px; }

/* Result card */
.result-card {
  border-radius:16px;padding:24px;
  text-align:center;display:none;
  animation: popIn .35s ease;
}
@keyframes popIn {
  from { opacity:0; transform:scale(.88); }
  to   { opacity:1; transform:scale(1); }
}
.result-card.timein  { background:linear-gradient(135deg,#d4edda,#c3e6cb);border:2px solid #28a745; }
.result-card.timeout { background:linear-gradient(135deg,#cce5ff,#b8daff);border:2px solid #007bff; }
.result-card.error   { background:linear-gradient(135deg,#f8d7da,#f5c6cb);border:2px solid #dc3545; }

.result-avatar {
  width:80px;height:80px;border-radius:50%;
  object-fit:cover;border:4px solid #fff;
  box-shadow:0 4px 12px rgba(0,0,0,.2);
  margin:0 auto 12px;display:block;
}
.result-initials {
  width:80px;height:80px;border-radius:50%;
  background:linear-gradient(135deg,#e94560,#f5a623);
  display:flex;align-items:center;justify-content:center;
  font-size:30px;font-weight:700;color:#fff;
  margin:0 auto 12px;border:4px solid #fff;
  box-shadow:0 4px 12px rgba(0,0,0,.2);
}
.time-badge {
  display:inline-flex;align-items:center;gap:6px;
  background:rgba(0,0,0,.08);border-radius:10px;
  padding:8px 16px;font-size:13px;font-weight:600;margin:4px;
}
.scan-line {
  position:relative;
  height:3px;background:linear-gradient(90deg,transparent,#e94560,transparent);
  animation:scanMove 2s linear infinite;
  border-radius:2px;
}
@keyframes scanMove {
  0%   { opacity:0; transform:translateY(-60px); }
  50%  { opacity:1; }
  100% { opacity:0; transform:translateY(60px); }
}
.live-clock {
  font-size:36px;font-weight:700;color:#fff;
  letter-spacing:2px;font-variant-numeric:tabular-nums;
}
.live-date { color:rgba(255,255,255,.55);font-size:13px;margin-top:2px; }

/* Log table inside today's card */
.log-thumb {
  width:34px;height:34px;border-radius:50%;object-fit:cover;
  border:2px solid #eee;
}
.log-initials {
  width:34px;height:34px;border-radius:50%;
  background:linear-gradient(135deg,#e94560,#f5a623);
  display:flex;align-items:center;justify-content:center;
  font-size:13px;font-weight:700;color:#fff;border:2px solid #eee;
}
</style>

<div class="row g-4">

  <!-- LEFT: Scanner -->
  <div class="col-lg-5">
    <div class="scanner-wrap">

      <!-- Clock -->
      <div class="text-center mb-4">
        <div class="live-clock" id="liveClock">--:--:--</div>
        <div class="live-date" id="liveDate"></div>
      </div>

      <!-- Camera QR -->
      <div id="reader" class="mb-3"></div>
      <div class="scan-line mb-3"></div>

      <p class="text-center mb-3" style="color:rgba(255,255,255,.5);font-size:12px;">
        <i class="bi bi-qr-code me-1"></i>
        Point camera at member's QR code — scans automatically
      </p>

      <!-- Manual input fallback -->
      <div class="input-group">
        <input type="text" id="manualInput" class="form-control"
               placeholder="Or type member ID manually..."
               style="border-radius:9px 0 0 9px;background:rgba(255,255,255,.08);
                      color:#fff;border-color:rgba(255,255,255,.2);">
        <button class="btn btn-danger" onclick="processManual()" style="border-radius:0 9px 9px 0;">
          <i class="bi bi-search"></i>
        </button>
      </div>
      <small style="color:rgba(255,255,255,.35);font-size:11px;display:block;margin-top:6px;">
        Enter numeric member ID (e.g. 3) for manual lookup
      </small>

      <!-- Inside count -->
      <div class="d-flex justify-content-between mt-4 pt-3"
           style="border-top:1px solid rgba(255,255,255,.1);">
        <div class="text-center">
          <div style="font-size:22px;font-weight:700;color:#28a745;" id="insideCount">
            <?= $insideNow ?>
          </div>
          <div style="color:rgba(255,255,255,.5);font-size:11px;">Inside Now</div>
        </div>
        <div class="text-center">
          <div style="font-size:22px;font-weight:700;color:#f5a623;" id="todayTotal">
            <?= count($todayLogs) ?>
          </div>
          <div style="color:rgba(255,255,255,.5);font-size:11px;">Today's Visits</div>
        </div>
        <div class="text-center">
          <div style="font-size:22px;font-weight:700;color:#fff;">
            <?= date('d') ?>
          </div>
          <div style="color:rgba(255,255,255,.5);font-size:11px;"><?= date('M Y') ?></div>
        </div>
      </div>
    </div>

    <!-- Result Card -->
    <div class="result-card mt-3" id="resultCard">
      <div id="resultAvatar"></div>
      <h5 id="resultName" class="fw-700 mb-1"></h5>
      <p  id="resultMembership" class="text-muted mb-2" style="font-size:13px;"></p>
      <div id="resultTimes" class="mb-2"></div>
      <p  id="resultMessage" class="fw-600 mb-0" style="font-size:14px;"></p>
    </div>
  </div>

  <!-- RIGHT: Today's Log -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">
          <i class="bi bi-clock-history me-2 text-danger"></i>
          Today's Attendance — <?= date('F d, Y') ?>
        </h6>
        <a href="attendance.php" class="btn btn-sm btn-outline-secondary">Full Log</a>
      </div>
      <div class="table-responsive" id="todayLogWrap">
        <table class="table table-hover mb-0" id="todayLogTable">
          <thead>
            <tr>
              <th></th>
              <th>Member</th>
              <th>Time In</th>
              <th>Time Out</th>
              <th>Duration</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody id="todayLogBody">
            <?php if (empty($todayLogs)): ?>
            <tr id="emptyRow">
              <td colspan="6" class="text-center text-muted py-5">
                <i class="bi bi-qr-code-scan fs-2 d-block mb-2"></i>
                No scans today yet. Start scanning!
              </td>
            </tr>
            <?php else: ?>
            <?php foreach ($todayLogs as $log): ?>
            <tr id="log-<?= $log['id'] ?>">
              <td>
                <?php if ($log['photo']): ?>
                <img src="uploads/members/<?= sanitize($log['photo']) ?>"
                     class="log-thumb" alt="">
                <?php else: ?>
                <div class="log-initials"><?= strtoupper(substr($log['member_name'],0,1)) ?></div>
                <?php endif; ?>
              </td>
              <td class="fw-500"><?= sanitize($log['member_name']) ?><br>
                <small class="text-muted"><?= sanitize($log['membership_type']) ?></small>
              </td>
              <td><?= $log['time_in'] ? date('h:i A', strtotime($log['time_in'])) : '—' ?></td>
              <td><?= $log['time_out'] ? date('h:i A', strtotime($log['time_out'])) : '<span class="badge bg-success">Inside</span>' ?></td>
              <td>
                <?php if ($log['duration_minutes'] !== null):
                  $h = intdiv($log['duration_minutes'],60);
                  $mn= $log['duration_minutes'] % 60;
                  echo $h > 0 ? "{$h}h {$mn}m" : "{$mn}m";
                else: ?>—<?php endif; ?>
              </td>
              <td>
                <?php if ($log['time_out']): ?>
                <span class="badge bg-secondary">Done</span>
                <?php else: ?>
                <span class="badge bg-success">Inside</span>
                <?php endif; ?>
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

<!-- html5-qrcode library -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
// ── Live Clock ────────────────────────────────────────────────
function updateClock() {
  const now  = new Date();
  document.getElementById('liveClock').textContent =
    now.toLocaleTimeString('en-PH', {hour:'2-digit',minute:'2-digit',second:'2-digit'});
  document.getElementById('liveDate').textContent =
    now.toLocaleDateString('en-PH', {weekday:'long',year:'numeric',month:'long',day:'numeric'});
}
setInterval(updateClock, 1000); updateClock();

// ── QR Scanner ────────────────────────────────────────────────
let lastScanned = '';
let cooldown    = false;

const html5QrCode = new Html5Qrcode("reader");
html5QrCode.start(
  { facingMode: "environment" },
  { fps: 10, qrbox: { width: 240, height: 240 } },
  (decodedText) => {
    if (cooldown || decodedText === lastScanned) return;
    lastScanned = decodedText;
    cooldown    = true;
    processQR(decodedText);
    setTimeout(() => { cooldown = false; lastScanned = ''; }, 4000);
  },
  (err) => {}
).catch(err => {
  document.getElementById('reader').innerHTML =
    '<div class="text-center p-4" style="color:rgba(255,255,255,.5);">' +
    '<i class="bi bi-camera-video-off fs-2 d-block mb-2"></i>' +
    'Camera not available. Use manual input below.</div>';
});

// ── Manual input (accepts member ID number) ───────────────────
function processManual() {
  const val = document.getElementById('manualInput').value.trim();
  if (!val) return;
  // Build a fake QR string matching the format
  const fakeQR = 'IronFit Gym\nID: ' + val + '\nName: Manual\nEmail: \nMembership: ';
  processQR(fakeQR);
  document.getElementById('manualInput').value = '';
}
document.getElementById('manualInput').addEventListener('keydown', e => {
  if (e.key === 'Enter') processManual();
});

// ── Core: send QR data to server ──────────────────────────────
function processQR(qrData) {
  const card = document.getElementById('resultCard');
  card.className = 'result-card';
  card.style.display = 'none';

  fetch('attendance_scan.php', {
    method : 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body   : 'qr_data=' + encodeURIComponent(qrData)
  })
  .then(r => r.json())
  .then(data => showResult(data))
  .catch(() => showResult({ success:false, message:'Server error. Try again.' }));
}

// ── Display result ────────────────────────────────────────────
function showResult(data) {
  const card = document.getElementById('resultCard');

  // Avatar
  let avatarHTML = '';
  if (data.photo) {
    avatarHTML = `<img src="${data.photo}" class="result-avatar" alt="">`;
  } else if (data.member) {
    avatarHTML = `<div class="result-initials">${data.member.charAt(0).toUpperCase()}</div>`;
  }
  document.getElementById('resultAvatar').innerHTML      = avatarHTML;
  document.getElementById('resultName').textContent      = data.member || 'Unknown';
  document.getElementById('resultMembership').textContent= data.membership || '';

  if (data.success && data.action === 'timein') {
    card.className = 'result-card timein';
    document.getElementById('resultTimes').innerHTML =
      `<span class="time-badge"><i class="bi bi-box-arrow-in-right text-success"></i> Time In: <strong>${data.time_in}</strong></span>
       <span class="time-badge"><i class="bi bi-calendar-check text-muted"></i> Valid Until: <strong>${data.end_date}</strong></span>`;
    appendLogRow(data, 'timein');

  } else if (data.success && data.action === 'timeout') {
    card.className = 'result-card timeout';
    document.getElementById('resultTimes').innerHTML =
      `<span class="time-badge"><i class="bi bi-box-arrow-in-right text-primary"></i> In: <strong>${data.time_in}</strong></span>
       <span class="time-badge"><i class="bi bi-box-arrow-right text-danger"></i> Out: <strong>${data.time_out}</strong></span>
       <span class="time-badge"><i class="bi bi-hourglass-split text-warning"></i> Duration: <strong>${data.duration}</strong></span>`;
    updateLogRowTimeout(data);

  } else {
    card.className = 'result-card error';
    document.getElementById('resultTimes').innerHTML = '';
  }

  document.getElementById('resultMessage').textContent = data.message || '';
  card.style.display = 'block';

  // Play beep
  playBeep(data.success);
}

// ── Prepend a new row to today's log table ────────────────────
function appendLogRow(data, action) {
  const tbody = document.getElementById('todayLogBody');
  const empty = document.getElementById('emptyRow');
  if (empty) empty.remove();

  // Remove duplicate if re-scanned
  const existing = tbody.querySelector(`[data-member="${data.member_id}"]`);
  if (existing) existing.remove();

  const avatar = data.photo
    ? `<img src="${data.photo}" class="log-thumb" alt="">`
    : `<div class="log-initials">${data.member.charAt(0).toUpperCase()}</div>`;

  const row = document.createElement('tr');
  row.setAttribute('data-member', data.member_id);
  row.setAttribute('data-action', action);
  row.innerHTML = `
    <td>${avatar}</td>
    <td class="fw-500">${data.member}<br><small class="text-muted">${data.membership}</small></td>
    <td>${data.time_in}</td>
    <td><span class="badge bg-success">Inside</span></td>
    <td>—</td>
    <td><span class="badge bg-success">Inside</span></td>`;
  tbody.prepend(row);

  // Update inside count
  const cnt = document.getElementById('insideCount');
  cnt.textContent = parseInt(cnt.textContent||0) + 1;
  const tot = document.getElementById('todayTotal');
  tot.textContent = parseInt(tot.textContent||0) + 1;
}

// ── Update existing row on time-out ──────────────────────────
function updateLogRowTimeout(data) {
  const row = document.querySelector(`[data-member="${data.member_id}"]`);
  if (row) {
    row.cells[3].innerHTML = data.time_out;
    row.cells[4].textContent = data.duration;
    row.cells[5].innerHTML = '<span class="badge bg-secondary">Done</span>';
  }
  const cnt = document.getElementById('insideCount');
  cnt.textContent = Math.max(0, parseInt(cnt.textContent||1) - 1);
}

// ── Simple beep ───────────────────────────────────────────────
function playBeep(success) {
  try {
    const ctx  = new (window.AudioContext || window.webkitAudioContext)();
    const osc  = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.connect(gain); gain.connect(ctx.destination);
    osc.frequency.value = success ? 880 : 300;
    osc.type = 'sine';
    gain.gain.setValueAtTime(0.3, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
    osc.start(); osc.stop(ctx.currentTime + 0.4);
  } catch(e) {}
}
</script>

<?php include 'includes/footer.php'; ?>
