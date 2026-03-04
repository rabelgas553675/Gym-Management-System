<?php
// member_edit.php — UPDATE with Photo Change + QR Regeneration
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

$pdo = getDB();
$id  = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch();
if (!$member) redirect('members.php','Member not found.','error');

$pageTitle = 'Edit Member';
$errors    = [];

$membershipFees = [
    'Monthly'=>800,'Quarterly'=>2100,'Semi-Annual'=>4000,'Annual'=>7500
];

function handlePhotoUpload($fileKey) {
    if (empty($_FILES[$fileKey]['name'])) return null;
    $file    = $_FILES[$fileKey];
    $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
    $maxSize = 3 * 1024 * 1024;
    if (!in_array($file['type'], $allowed)) return ['error'=>'Photo must be JPG, PNG, GIF, or WEBP.'];
    if ($file['size'] > $maxSize)          return ['error'=>'Photo must be under 3 MB.'];
    if ($file['error'] !== UPLOAD_ERR_OK)  return ['error'=>'Upload failed.'];
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'member_'.uniqid().'.'.strtolower($ext);
    $destDir  = __DIR__.'/uploads/members/';
    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $destDir.$filename)) return ['error'=>'Could not save photo.'];
    return ['filename'=>$filename];
}

function regenerateQR($memberId, $memberName, $email, $membership, $oldQr = null) {
    $dir = __DIR__.'/uploads/qrcodes/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    // Delete old QR file
    if ($oldQr && file_exists($dir.$oldQr)) @unlink($dir.$oldQr);

    $data     = "IronFit Gym\nID: $memberId\nName: $memberName\nEmail: $email\nMembership: $membership";
    $filename = 'qr_'.$memberId.'_'.time().'.png';
    $url      = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data='.urlencode($data);
    $ctx      = stream_context_create(['http'=>['timeout'=>6]]);
    $img      = @file_get_contents($url, false, $ctx);
    if ($img !== false) {
        file_put_contents($dir.$filename, $img);
        return $filename;
    }
    return $oldQr; // keep old if network fails
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = ['first_name','last_name','email','phone','address','gender',
               'birthdate','membership_type','start_date','fee','status'];
    $data = [];
    foreach ($fields as $f) $data[$f] = trim($_POST[$f] ?? '');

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

    // Photo upload (optional)
    $photoFilename = $member['photo'];
    if (!empty($_FILES['photo']['name'])) {
        $uploadResult = handlePhotoUpload('photo');
        if (isset($uploadResult['error'])) {
            $errors[] = $uploadResult['error'];
        } else {
            // Delete old photo
            if ($member['photo']) {
                $oldPath = __DIR__.'/uploads/members/'.$member['photo'];
                if (file_exists($oldPath)) @unlink($oldPath);
            }
            $photoFilename = $uploadResult['filename'];
        }
    }

    // Remove photo
    if (isset($_POST['remove_photo']) && $_POST['remove_photo'] == '1') {
        if ($member['photo']) {
            $old = __DIR__.'/uploads/members/'.$member['photo'];
            if (file_exists($old)) @unlink($old);
        }
        $photoFilename = null;
    }

    // Compute end date
    $endDate = $member['end_date'];
    if (!empty($data['start_date']) && !empty($data['membership_type'])) {
        $months  = match($data['membership_type']){'Monthly'=>1,'Quarterly'=>3,'Semi-Annual'=>6,'Annual'=>12,default=>1};
        $endDate = date('Y-m-d', strtotime($data['start_date']." +$months months"));
    }

    // Email unique (exclude self)
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT id FROM members WHERE email=? AND id!=?");
        $chk->execute([$data['email'], $id]);
        if ($chk->fetch()) $errors[] = 'Email already used by another member.';
    }

    if (empty($errors)) {
        // Regenerate QR if name/email/membership changed
        $qrFile = $member['qr_code'];
        $nameChanged = $data['first_name'].' '.$data['last_name'] !== $member['first_name'].' '.$member['last_name'];
        $emailChanged = $data['email'] !== $member['email'];
        $typeChanged  = $data['membership_type'] !== $member['membership_type'];
        if ($nameChanged || $emailChanged || $typeChanged || !$qrFile) {
            $qrFile = regenerateQR($id, $data['first_name'].' '.$data['last_name'],
                                   $data['email'], $data['membership_type'], $member['qr_code']);
        }

        $stmt = $pdo->prepare("UPDATE members SET
            first_name=?,last_name=?,email=?,phone=?,address=?,gender=?,birthdate=?,
            membership_type=?,start_date=?,end_date=?,fee=?,status=?,photo=?,qr_code=?
            WHERE id=?");
        $stmt->execute([
            $data['first_name'],$data['last_name'],$data['email'],
            $data['phone'],$data['address'],$data['gender'],$data['birthdate'],
            $data['membership_type'],$data['start_date'],$endDate,
            $data['fee'],$data['status'],$photoFilename,$qrFile,$id
        ]);
        redirect('member_view.php?id='.$id,'Member updated successfully!','success');
    }
    $member = array_merge($member, $data);
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-lg-10">
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h6 class="mb-0 fw-bold"><i class="bi bi-pencil-fill me-2 text-warning"></i>Edit Member</h6>
    <a href="member_view.php?id=<?= $id ?>" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Back
    </a>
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
        <!-- Photo column -->
        <div class="col-md-3 text-center">
          <label class="form-label d-block">Member Photo</label>
          <?php
            $photoSrc = $member['photo']
                ? 'uploads/members/'.sanitize($member['photo'])
                : null;
          ?>
          <div id="photoPreviewWrap" style="
               width:130px;height:130px;border-radius:50%;
               border:3px dashed #dee2e6;overflow:hidden;
               display:flex;align-items:center;justify-content:center;
               margin:0 auto 12px;background:#f8f9fa;cursor:pointer;"
               onclick="document.getElementById('photoInput').click()">
            <?php if ($photoSrc): ?>
            <img id="photoPreview" src="<?= $photoSrc ?>" alt="Photo"
                 style="width:100%;height:100%;object-fit:cover;">
            <div id="photoPlaceholder" style="display:none;text-align:center;color:#aaa;">
              <i class="bi bi-camera-fill" style="font-size:28px;display:block;"></i>
              <small style="font-size:11px;">Click to change</small>
            </div>
            <?php else: ?>
            <img id="photoPreview" src="" alt="" style="width:100%;height:100%;object-fit:cover;display:none;">
            <div id="photoPlaceholder" style="text-align:center;color:#aaa;">
              <i class="bi bi-camera-fill" style="font-size:28px;display:block;"></i>
              <small style="font-size:11px;">Click to upload</small>
            </div>
            <?php endif; ?>
          </div>
          <input type="file" name="photo" id="photoInput" accept="image/*" class="d-none">
          <small class="text-muted">JPG/PNG/WEBP · Max 3MB</small>
          <?php if ($member['photo']): ?>
          <div class="mt-2">
            <input type="checkbox" name="remove_photo" value="1" id="removePhoto" class="form-check-input">
            <label for="removePhoto" class="form-check-label" style="font-size:12px;color:#dc3545;">
              Remove photo
            </label>
          </div>
          <?php endif; ?>
        </div>

        <!-- Fields -->
        <div class="col-md-9">
          <h6 class="text-uppercase text-muted fw-600 mb-3" style="font-size:11px;letter-spacing:1px;">Personal Information</h6>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">First Name *</label>
              <input type="text" name="first_name" class="form-control" value="<?= sanitize($member['first_name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Last Name *</label>
              <input type="text" name="last_name" class="form-control" value="<?= sanitize($member['last_name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address *</label>
              <input type="email" name="email" class="form-control" value="<?= sanitize($member['email']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone Number *</label>
              <input type="text" name="phone" class="form-control" value="<?= sanitize($member['phone']) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Gender *</label>
              <select name="gender" class="form-select" required>
                <?php foreach(['Male','Female','Other'] as $g): ?>
                <option value="<?= $g ?>" <?= $member['gender']===$g?'selected':'' ?>><?= $g ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Birthdate *</label>
              <input type="date" name="birthdate" class="form-control" value="<?= sanitize($member['birthdate']) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Status *</label>
              <select name="status" class="form-select" required>
                <?php foreach(['Active','Expired','Suspended'] as $s): ?>
                <option value="<?= $s ?>" <?= $member['status']===$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Address *</label>
              <textarea name="address" class="form-control" rows="2"><?= sanitize($member['address']) ?></textarea>
            </div>
          </div>

          <hr>
          <h6 class="text-uppercase text-muted fw-600 mb-3" style="font-size:11px;letter-spacing:1px;">Membership Details</h6>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Membership Type *</label>
              <select name="membership_type" class="form-select" required>
                <?php foreach($membershipFees as $type=>$fee): ?>
                <option value="<?= $type ?>"
                        data-fee="<?= $fee ?>"
                        data-months="<?= match($type){'Monthly'=>1,'Quarterly'=>3,'Semi-Annual'=>6,'Annual'=>12} ?>"
                        <?= $member['membership_type']===$type?'selected':'' ?>>
                  <?= $type ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Start Date *</label>
              <input type="date" name="start_date" class="form-control" value="<?= sanitize($member['start_date']) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Current End Date</label>
              <input type="text" class="form-control bg-light" value="<?= date('M d, Y', strtotime($member['end_date'])) ?>" readonly>
            </div>
            <div class="col-md-4">
              <label class="form-label">Membership Fee (₱) *</label>
              <input type="number" name="fee" class="form-control" value="<?= sanitize($member['fee']) ?>" min="1" step="0.01" required>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-warning px-4 text-white fw-600">
          <i class="bi bi-check-circle-fill me-2"></i>Save Changes
        </button>
        <a href="member_view.php?id=<?= $id ?>" class="btn btn-outline-secondary px-4">Cancel</a>
      </div>
    </form>
  </div>
</div>
</div>
</div>

<script>
const photoInput  = document.getElementById('photoInput');
const preview     = document.getElementById('photoPreview');
const placeholder = document.getElementById('photoPlaceholder');
photoInput.addEventListener('change', function() {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            preview.style.display = 'block';
            if (placeholder) placeholder.style.display = 'none';
        };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>
<?php include 'includes/footer.php'; ?>
