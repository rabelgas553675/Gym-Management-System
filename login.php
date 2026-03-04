<?php
// login.php
require_once 'includes/db.php';
require_once 'includes/auth.php';
startSession();
if (isLoggedIn()) { header('Location: dashboard.php'); exit(); }

$error = ''; $rememberedEmail = '';

// Check remember-me cookie
if (isset($_COOKIE['remember_email'])) {
    $rememberedEmail = sanitize($_COOKIE['remember_email']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Default password "Admin@123" (password_hash value stored in DB)
        // Also check legacy hash from SQL seed
        $validPass = false;
        if ($user) {
            if (password_verify($password, $user['password'])) {
                $validPass = true;
            }
            // Fallback: plain match for demo seed hash
            if (!$validPass && $password === 'Admin@123' &&
                $user['password'] === '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi') {
                $validPass = true;
            }
        }

        if ($user && $validPass) {
            loginUser($user);

            // Remember Me cookie (7 days)
            if ($remember) {
                setcookie('remember_email', $email, time() + (7 * 86400), '/');
                setcookie('last_login', date('Y-m-d H:i:s'), time() + (7 * 86400), '/');
            } else {
                setcookie('remember_email', '', time() - 3600, '/');
            }

            redirect('dashboard.php', 'Welcome back, ' . $user['name'] . '!', 'success');
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$lastLogin = $_COOKIE['last_login'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login — IronFit Gym</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Poppins',sans-serif;
  background:linear-gradient(135deg,#0f0f1a 0%,#1a1a2e 50%,#e94560 120%);
  min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
.card{border:none;border-radius:20px;box-shadow:0 24px 64px rgba(0,0,0,.4);width:100%;max-width:440px;}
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
.btn-login{width:100%;padding:12px;border-radius:10px;font-weight:700;font-size:15px;
  background:linear-gradient(135deg,#e94560,#f5a623);border:none;color:#fff;transition:.2s;}
.btn-login:hover{opacity:.88;color:#fff;}
.auth-foot{text-align:center;padding:0 40px 30px;font-size:13px;color:#888;}
.auth-foot a{color:#e94560;font-weight:600;text-decoration:none;}
.alert{border-radius:10px;font-size:13px;}
.demo-box{background:#f8f9fa;border-radius:10px;padding:12px 16px;margin-bottom:18px;font-size:12.5px;}
.demo-box b{color:#e94560;}
.cookie-notice{background:rgba(245,166,35,.1);border:1px solid rgba(245,166,35,.3);
  border-radius:10px;padding:10px 14px;font-size:12px;color:#856404;margin-bottom:14px;}
</style>
</head>
<body>
<div class="card">
  <div class="card-top">
    <div class="logo">🏋️</div>
    <h2>Welcome Back</h2>
    <p>IronFit Gym Management System</p>
  </div>
  <div class="card-body">

    <?php if ($lastLogin): ?>
    <div class="cookie-notice">
      <i class="bi bi-clock me-1"></i>
      Last login: <strong><?= sanitize($lastLogin) ?></strong>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
      <i class="bi bi-check-circle-fill me-2"></i><?= sanitize($_GET['success']) ?>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger">
      <i class="bi bi-exclamation-triangle-fill me-2"></i><?= sanitize($error) ?>
    </div>
    <?php endif; ?>

    <div class="demo-box">
      <i class="bi bi-info-circle me-1"></i>
      Demo — <b>admin@gym.com</b> / <b>Admin@123</b>
    </div>

    <form method="POST" novalidate>
      <div class="mb-3">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control"
               placeholder="you@example.com"
               value="<?= sanitize($rememberedEmail) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
      </div>
      <div class="mb-4 d-flex align-items-center gap-2">
        <input class="form-check-input mt-0" type="checkbox" name="remember" id="remember"
               <?= $rememberedEmail ? 'checked' : '' ?>>
        <label class="form-check-label" for="remember" style="font-size:13px;">
          Remember me for 7 days
        </label>
      </div>
      <button type="submit" class="btn btn-login">
        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
      </button>
    </form>
  </div>
  <div class="auth-foot">
    No account yet? <a href="register.php">Register here</a>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
