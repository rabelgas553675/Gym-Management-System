<?php
// member_add.php — CREATE with Photo Upload + QR Code
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

$pageTitle = 'Add New Member';
$errors = []; $old = [];

$membershipFees = [
    'Monthly' => 800, 'Quarterly' => 2100,
    'Semi-Annual' => 4000, 'Annual' => 7500
];

// ── Helper: handle photo upload ──────────────────────────────
function handlePhotoUpload($fileKey) {
    if (empty($_FILES[$fileKey]['name'])) return null;
    $file     = $_FILES[$fileKey];
    $allowed  = ['image/jpeg','image/png','image/gif','image/webp'];
    $maxSize  = 3 * 1024 * 1024; // 3 MB

    if (!in_array($file['type'], $allowed))    return ['error' => 'Photo must be JPG, PNG, GIF, or WEBP.'];
    if ($file['size'] > $maxSize)              return ['error' => 'Photo must be under 3 MB.'];
    if ($file['error'] !== UPLOAD_ERR_OK)      return ['error' => 'Upload failed. Try again.'];

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'member_' . uniqid() . '.' . strtolower($ext);
    $destDir  = __DIR__ . '/uploads/members/';
    if (!is_dir($destDir)) mkdir($destDir, 0755, true);

    if (!move_uploaded_file($file['tmp_name'], $destDir . $filename)) {
        return ['error' => 'Could not save photo. Check folder permissions.'];
    }
    return ['filename' => $filename];
}

// ── Helper: generate QR code PNG via Google Charts API ───────
// Saves a local copy under uploads/qrcodes/
function generateQRCode($memberId, $memberName, $email, $membership) {
    $dir = __DIR__ . '/uploads/qrcodes/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $data     = "IronFit Gym\nID: $memberId\nName: $memberName\nEmail: $email\nMembership: $membership";
    $filename = 'qr_' . $memberId . '_' . time() . '.png';
    $url      = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($data);

    // Try to fetch & save; fall back gracefully if network unavailable (XAMPP offline)
    $ctx = stream_context_create(['http' => ['timeout' => 6]]);
    $img = @file_get_contents($url, false, $ctx);
    if ($img !== false) {
        file_put_contents($dir . $filename, $img);
        return $filename;
    }
    return null; // will show placeholder in view
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = ['first_name','last_name','email','phone','address','gender',
               'birthdate','membership_type','start_date','fee'];
    $data = [];
    foreach ($fields as $f) $data[$f] = trim($_POST[$f] ?? '');
    $old = array_map('sanitize', $data);

    // Validation
    if (strlen($data['first_name']) < 2) $errors[] = 'First name is required.';
    if (strlen($data['last_name'])  < 2) $errors[] = 'Last name is required.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (empty($data['phone']))            $errors[] = 'Phone number is required.';
    if (empty($data['address']))          $errors[] = 'Address is required.';
    if (empty($data['gender']))           $errors[] = 'Gender is required.';
    if (empty($data['birthdate']))        $errors[] = 'Birthdate is required.';
    if (empty($data['membership_type'])) $errors[] = 'Membership type is required.';
    if (empty($data['start_date']))       $errors[] = 'Start date is required.';
    if (!is_numeric($data['fee']) || $data['fee'] <= 0) $errors[] = 'Fee must be a positive number.';

    // Photo upload
    $photoFilename = null;
    if (!empty($_FILES['photo']['name'])) {
        $uploadResult = handlePhotoUpload('photo');
        if (isset($uploadResult['error'])) {
            $errors[] = $uploadResult['error'];
        } else {
            $photoFilename = $uploadResult['filename'];
        }
    }

    // End date
    $endDate = '';
    if (!empty($data['start_date']) && !empty($data['membership_type'])) {
        $months  = match($data['membership_type']) {
            'Monthly'=>1,'Quarterly'=>3,'Semi-Annual'=>6,'Annual'=>12,default=>1
        };
        $endDate = date('Y-m-d', strtotime($data['start_date']." +$months months"));
    }

    // Email uniqueness
    if (empty($errors)) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT id FROM members WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) $errors[] = 'This email is already registered.';
    }

    if (empty($errors)) {
        $pdo  = getDB();
        $user = getCurrentUser();

        $stmt = $pdo->prepare("INSERT INTO members
            (first_name,last_name,email,phone,address,gender,birthdate,
             membership_type,start_date,end_date,fee,status,photo,added_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,'Active',?,?)");
        $stmt->execute([
            $data['first_name'], $data['last_name'], $data['email'],
            $data['phone'], $data['address'], $data['gender'], $data['birthdate'],
            $data['membership_type'], $data['start_date'], $endDate,
            $data['fee'], $photoFilename, $user['id']
        ]);
        $newId = $pdo->lastInsertId();

        // Generate & save QR code
        $fullName = $data['first_name'] . ' ' . $data['last_name'];
        $qrFile   = generateQRCode($newId, $fullName, $data['email'], $data['membership_type']);
        if ($qrFile) {
            $upd = $pdo->prepare("UPDATE members SET qr_code=? WHERE id=?");
            $upd->execute([$qrFile, $newId]);
        }

        redirect('member_view.php?id='.$newId, 'Member registered successfully!', 'success');
    }
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-lg-10">
<div class="card">
  <div class="card-header">
    <h6 class="mb-0 fw-bold"><i class="bi bi-person-plus-fill me-2 text-danger"></i>New Member Registration</h6>
  </div>
  <div class="card-body p-4">

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>
      <ul class="mb-0 ps-3"><?php foreach($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" novalidate>

      <div class="row g-4">
        <!-- LEFT: Photo Upload -->
        <div class="col-md-3 text-center">
          <label class="form-label d-block">Member Photo</label>
          <div id="photoPreviewWrap" style="
               width:130px;height:130px;border-radius:50%;border:3px dashed #dee2e6;
               display:flex;align-items:center;justify-content:center;
               margin:0 auto 12px;overflow:hidden;background:#f8f9fa;cursor:pointer;"
               onclick="document.getElementById('photoInput').click()">
            <img id="photoPreview" src="" alt="" style="width:100%;height:100%;object-fit:cover;display:none;">
            <div id="photoPlaceholder" style="text-align:center;color:#aaa;">
              <i class="bi bi-camera-fill" style="font-size:28px;display:block;"></i>
              <small style="font-size:11px;">Click to upload</small>
            </div>
          </div>
          <input type="file" name="photo" id="photoInput" accept="image/*" class="d-none">
          <small class="text-muted d-block">JPG/PNG/WEBP · Max 3MB</small>
          <small class="text-muted d-block mt-1">QR code auto-generated</small>
        </div>

        <!-- RIGHT: Fields -->
        <div class="col-md-9">
          <h6 class="text-uppercase text-muted fw-600 mb-3" style="font-size:11px;letter-spacing:1px;">Personal Information</h6>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">First Name *</label>
              <input type="text" name="first_name" class="form-control"
                     value="<?= $old['first_name'] ?? '' ?>" placeholder="e.g. Juan" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Last Name *</label>
              <input type="text" name="last_name" class="form-control"
                     value="<?= $old['last_name'] ?? '' ?>" placeholder="e.g. Dela Cruz" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address *</label>
              <input type="email" name="email" class="form-control"
                     value="<?= $old['email'] ?? '' ?>" placeholder="member@email.com" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone Number *</label>
              <input type="text" name="phone" class="form-control"
                     value="<?= $old['phone'] ?? '' ?>" placeholder="09XXXXXXXXX" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Gender *</label>
              <select name="gender" class="form-select" required>
                <option value="">Select Gender</option>
                <?php foreach(['Male','Female','Other'] as $g): ?>
                <option value="<?= $g ?>" <?= ($old['gender']??'')===$g?'selected':'' ?>><?= $g ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Birthdate *</label>
              <input type="date" name="birthdate" class="form-control"
                     value="<?= $old['birthdate'] ?? '' ?>" required>
            </div>
            <div class="col-md-12">
              <label class="form-label">Address *</label>
              <textarea name="address" class="form-control" rows="2"
                        placeholder="Complete address"><?= $old['address'] ?? '' ?></textarea>
            </div>
          </div>

          <hr>
          <h6 class="text-uppercase text-muted fw-600 mb-3" style="font-size:11px;letter-spacing:1px;">Membership Details</h6>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Membership Type *</label>
              <select name="membership_type" class="form-select" id="membership_type" required>
                <option value="">Select Type</option>
                <?php foreach($membershipFees as $type=>$fee): ?>
                <option value="<?= $type ?>"
                        data-fee="<?= $fee ?>"
                        data-months="<?= match($type){'Monthly'=>1,'Quarterly'=>3,'Semi-Annual'=>6,'Annual'=>12} ?>"
                        <?= ($old['membership_type']??'')===$type?'selected':'' ?>>
                  <?= $type ?> — ₱<?= number_format($fee) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Start Date *</label>
              <input type="date" name="start_date" class="form-control" id="start_date"
                     value="<?= $old['start_date'] ?? date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">End Date <small class="text-muted">(auto-computed)</small></label>
              <input type="text" class="form-control bg-light" id="end_date_display" readonly placeholder="Select type & date">
            </div>
            <div class="col-md-4">
              <label class="form-label">Membership Fee (₱) *</label>
              <input type="number" name="fee" class="form-control" id="fee_field"
                     value="<?= $old['fee'] ?? '' ?>" min="1" step="0.01" placeholder="0.00" required>
              <small class="text-muted">Auto-filled — you may adjust.</small>
            </div>
          </div>
        </div>
      </div><!-- /.row -->

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-danger px-4">
          <i class="bi bi-person-plus-fill me-2"></i>Register Member
        </button>
        <a href="members.php" class="btn btn-outline-secondary px-4">Cancel</a>
      </div>
    </form>
  </div>
</div>
</div>
</div>

<script>
// Photo preview
const photoInput = document.getElementById('photoInput');
const preview    = document.getElementById('photoPreview');
const placeholder= document.getElementById('photoPlaceholder');
photoInput.addEventListener('change', function() {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            preview.style.display = 'block';
            placeholder.style.display = 'none';
        };
        reader.readAsDataURL(this.files[0]);
    }
});

// Membership auto-fill
const typeSelect = document.getElementById('membership_type');
const startInput = document.getElementById('start_date');
const endDisplay = document.getElementById('end_date_display');
const feeField   = document.getElementById('fee_field');
function updateEndDate() {
    const opt    = typeSelect.selectedOptions[0];
    const months = parseInt(opt?.dataset?.months || 0);
    const fee    = opt?.dataset?.fee || '';
    const start  = startInput.value;
    if (months && start) {
        const d = new Date(start);
        d.setMonth(d.getMonth() + months);
        endDisplay.value = d.toLocaleDateString('en-PH',{year:'numeric',month:'short',day:'2-digit'});
    } else { endDisplay.value = ''; }
    if (fee && !feeField.value) feeField.value = fee;
}
typeSelect.addEventListener('change', updateEndDate);
startInput.addEventListener('change', updateEndDate);
updateEndDate();
</script>
<?php include 'includes/footer.php'; ?>
