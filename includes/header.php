<?php
// includes/header.php
$user        = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $pageTitle ?? 'Gym Management System' ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--sidebar:260px;--primary:#1a1a2e;--accent:#e94560;--accent2:#f5a623;}
*{box-sizing:border-box;}
body{font-family:'Poppins',sans-serif;background:#f0f2f5;margin:0;}

/* SIDEBAR */
.sidebar{
  width:var(--sidebar);min-height:100vh;
  background:linear-gradient(180deg,#0f0f1a 0%,#1a1a2e 60%,#16213e 100%);
  position:fixed;top:0;left:0;z-index:1000;
  display:flex;flex-direction:column;
  box-shadow:4px 0 20px rgba(0,0,0,.35);
}
.sb-brand{
  padding:22px 20px 18px;
  border-bottom:1px solid rgba(255,255,255,.08);
  display:flex;align-items:center;gap:12px;
}
.sb-logo{
  width:44px;height:44px;border-radius:12px;
  background:linear-gradient(135deg,var(--accent),var(--accent2));
  display:flex;align-items:center;justify-content:center;
  font-size:22px;flex-shrink:0;
}
.sb-brand h5{color:#fff;margin:0;font-size:15px;font-weight:700;line-height:1.2;}
.sb-brand small{color:rgba(255,255,255,.45);font-size:10px;}
.sb-nav{flex:1;padding:16px 0;overflow-y:auto;}
.sb-label{color:rgba(255,255,255,.35);font-size:10px;font-weight:600;
  text-transform:uppercase;letter-spacing:1.5px;padding:12px 20px 4px;}
.sb-nav a{
  display:flex;align-items:center;gap:12px;
  color:rgba(255,255,255,.65);text-decoration:none;
  padding:11px 20px;font-size:13.5px;
  border-left:3px solid transparent;
  transition:.2s;
}
.sb-nav a:hover,.sb-nav a.active{
  color:#fff;background:rgba(255,255,255,.07);
  border-left-color:var(--accent);
}
.sb-nav a i{font-size:17px;width:20px;}
.sb-user{
  padding:16px 20px;border-top:1px solid rgba(255,255,255,.08);
  display:flex;align-items:center;gap:11px;
}
.avatar{
  width:36px;height:36px;border-radius:50%;
  background:linear-gradient(135deg,var(--accent),var(--accent2));
  display:flex;align-items:center;justify-content:center;
  color:#fff;font-weight:700;font-size:15px;flex-shrink:0;
}
.sb-user .u-info span{color:#fff;font-size:13px;font-weight:500;display:block;}
.sb-user .u-info small{color:rgba(255,255,255,.4);font-size:10px;}

/* MAIN */
.main{margin-left:var(--sidebar);min-height:100vh;}
.topbar{
  background:#fff;padding:14px 28px;
  display:flex;align-items:center;justify-content:space-between;
  border-bottom:1px solid #e9ecef;position:sticky;top:0;z-index:100;
  box-shadow:0 2px 10px rgba(0,0,0,.06);
}
.topbar h4{margin:0;font-size:18px;font-weight:700;color:#1a1a2e;}
.content{padding:26px 28px;}

/* STAT CARDS */
.stat-card{
  background:#fff;border-radius:16px;padding:22px;
  box-shadow:0 2px 14px rgba(0,0,0,.07);border:none;
  transition:.25s;
}
.stat-card:hover{transform:translateY(-4px);box-shadow:0 10px 30px rgba(0,0,0,.12);}
.stat-icon{
  width:52px;height:52px;border-radius:14px;
  display:flex;align-items:center;justify-content:center;font-size:22px;
  margin-bottom:14px;
}
.stat-val{font-size:28px;font-weight:700;color:#1a1a2e;margin:0;}
.stat-lbl{font-size:12px;color:#888;margin:0;font-weight:500;}

/* CARDS & TABLES */
.card{border:none;border-radius:16px;box-shadow:0 2px 14px rgba(0,0,0,.07);}
.card-header{background:#fff;border-bottom:1px solid #f0f0f0;
  border-radius:16px 16px 0 0!important;padding:18px 24px;}
.table thead th{
  background:#f8f9fa;font-size:11.5px;text-transform:uppercase;
  letter-spacing:.9px;font-weight:600;color:#777;
  border-bottom:2px solid #eee;padding:12px 16px;
}
.table tbody td{padding:13px 16px;vertical-align:middle;font-size:13.5px;}
.table tbody tr:hover{background:#fafbfc;}

/* FORMS */
.form-control,.form-select{
  border-radius:9px;border-color:#dee2e6;
  font-size:13.5px;padding:10px 14px;
}
.form-control:focus,.form-select:focus{
  border-color:var(--accent);
  box-shadow:0 0 0 3px rgba(233,69,96,.15);
}
.form-label{font-size:12.5px;font-weight:600;color:#444;margin-bottom:5px;}

/* BUTTONS */
.btn{font-size:13px;font-weight:500;border-radius:8px;}
.btn-primary{background:var(--primary);border-color:var(--primary);}
.btn-primary:hover{background:#0f0f1a;border-color:#0f0f1a;}

/* BADGES */
.badge{font-size:11px;padding:5px 10px;border-radius:20px;font-weight:500;}

@media(max-width:768px){
  .sidebar{transform:translateX(-100%);}
  .main{margin-left:0;}
}
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
  <div class="sb-brand">
    <div class="sb-logo">🏋️</div>
    <div>
      <h5>IronFit Gym</h5>
      <small>Management System</small>
    </div>
  </div>
  <nav class="sb-nav">
    <div class="sb-label">Main</div>
    <a href="dashboard.php" class="<?= $currentPage==='dashboard.php'?'active':'' ?>">
      <i class="bi bi-grid-1x2-fill"></i> Dashboard
    </a>

    <div class="sb-label">Members</div>
    <a href="members.php" class="<?= $currentPage==='members.php'?'active':'' ?>">
      <i class="bi bi-people-fill"></i> All Members
    </a>
    <a href="member_add.php" class="<?= $currentPage==='member_add.php'?'active':'' ?>">
      <i class="bi bi-person-plus-fill"></i> Add Member
    </a>

    <div class="sb-label">Attendance</div>
    <a href="attendance_scan.php" class="<?= $currentPage==='attendance_scan.php'?'active':'' ?>">
      <i class="bi bi-qr-code-scan"></i> QR Scanner
    </a>
    <a href="attendance.php" class="<?= $currentPage==='attendance.php'?'active':'' ?>">
      <i class="bi bi-clock-history"></i> Attendance Log
    </a>

    <div class="sb-label">Finance</div>
    <a href="payments.php" class="<?= $currentPage==='payments.php'?'active':'' ?>">
      <i class="bi bi-cash-coin"></i> Payments
    </a>

    <?php if($user['role']==='admin'): ?>
    <div class="sb-label">Admin</div>
    <a href="users.php" class="<?= $currentPage==='users.php'?'active':'' ?>">
      <i class="bi bi-shield-lock-fill"></i> Manage Users
    </a>
    <?php endif; ?>

    <div class="sb-label">Account</div>
    <a href="logout.php" onclick="return confirm('Log out?')">
      <i class="bi bi-box-arrow-left"></i> Logout
    </a>
  </nav>
  <div class="sb-user">
    <div class="avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
    <div class="u-info">
      <span><?= sanitize($user['name']) ?></span>
      <small><?= ucfirst($user['role']) ?></small>
    </div>
  </div>
</div>

<!-- MAIN -->
<div class="main">
  <div class="topbar">
    <h4><?= $pageTitle ?? 'Dashboard' ?></h4>
    <div class="d-flex align-items-center gap-3">
      <span class="badge bg-<?= $user['role']==='admin'?'danger':'primary' ?>">
        <i class="bi bi-shield-check me-1"></i><?= ucfirst($user['role']) ?>
      </span>
      <span class="text-muted" style="font-size:12px;">
        <i class="bi bi-calendar3 me-1"></i><?= date('M d, Y') ?>
      </span>
    </div>
  </div>
  <div class="content">
    <?= flashMessage() ?>
