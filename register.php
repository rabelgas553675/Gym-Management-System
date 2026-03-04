<?php
// register.php
require_once 'includes/db.php';
require_once 'includes/auth.php';
startSession();
if (isLoggedIn()) { header('Location: dashboard.php'); exit(); }

$errors = []; $old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']             ?? '');
    $email   = trim($_POST['email']            ?? '');
    $pass    = $_POST['password']              ?? '';
    $confirm = $_POST['confirm_password']      ?? '';
    $old     = ['name' => sanitize($name), 'email' => sanitize($email)];

    if (strlen($name)  < 3) $errors[] = 'Full name must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($pass)  < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($pass !== $confirm)  $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors[] = 'Email is already registered.';
    }

    if (empty($errors)) {
        $pdo  = getDB();
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,'staff')");
        $stmt->execute([$name, $email, $hash]);
        redirect('login.php', 'Account created! You can now log in.', 'success');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Register — IronFit Gym</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Poppins',sans-serif;
  background:linear-gradient(135deg,#0f0f1a 0%,#1a1a2e 50%,#e94560 120%);
  min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
.card{border:none;border-radius:20px;box-shadow:0 24px 64px rgba(0,0,0,.4);width:100%;max-width:460px;}
.card-top{background:linear-gradient(135deg,#1a1a2e,#0f0f1a);
  padding:36px 40px 28px;text-align:center;border-radius:20px 20px 0 0;}
.logo{width:62px;height:62px;background:linear-gradient(135deg,#e94560,#f5a623);
  border-radius:16px;display:flex;align-items:center;justify-content:center;
  font-size:28px;margin:0 auto 14px;}
.card-top h2{color:#fff;font-size:22px;font-weight:700;margin:0 0 4px;}
.card-top p{color:rgba(255,255,255,.5);font-size:13px;margin:0;}
.card-body{padding:34px 40px;}
.form-control{border-radius:10px;padding:11px 14px;font-size:13.5px;border-color:#e0e0e0;}
.form-control:focus{border-color:#e94560;box-shadow:0 0 0 3px rgba(233,69,96,.15);}
.form-label{font-size:12.5px;font-weight:600;color:#444;}
.btn-reg{width:100%;padding:12px;border-radius:10px;font-weight:700;font-size:15px;
  background:linear-gradient(135deg,#e94560,#f5a623);border:none;color:#fff;transition:.2s;}
.btn-reg:hover{opacity:.88;color:#fff;}
.auth-foot{text-align:center;padding:0 40px 30px;font-size:13px;color:#888;}
.auth-foot a{color:#e94560;font-weight:600;text-decoration:none;}
.alert{border-radius:10px;font-size:13px;}
</style>
</head>
<body>
<div class="card">
  <div class="card-top">
    <div class="logo">🏋️</div>
    <h2>Create Account</h2>
    <p>IronFit Gym Management System</p>
  </div>
  <div class="card-body">
    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>
      <ul class="mb-0 ps-3"><?php foreach($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>
    <form method="POST" novalidate>
      <div class="mb-3">
        <label class="form-label">Full Name</label>
        <input type="text" name="name" class="form-control" placeholder="e.g. Juan Dela Cruz"
               value="<?= $old['name'] ?? '' ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com"
               value="<?= $old['email'] ?? '' ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password <small class="text-muted">(min. 6 characters)</small></label>
        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
      </div>
      <div class="mb-4">
        <label class="form-label">Confirm Password</label>
        <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn btn-reg">
        <i class="bi bi-person-plus-fill me-2"></i>Create Account
      </button>
    </form>
  </div>
  <div class="auth-foot">
    Already have an account? <a href="login.php">Sign in here</a>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
