<?php
// includes/auth.php

function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: dashboard.php?error=Access+denied.+Admins+only.');
        exit();
    }
}

function getCurrentUser() {
    startSession();
    return [
        'id'    => $_SESSION['user_id']    ?? null,
        'name'  => $_SESSION['user_name']  ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['user_role']  ?? 'staff',
    ];
}

function loginUser($user) {
    startSession();
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role']  = $user['role'];

    $pdo  = getDB();
    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);
}

function logoutUser() {
    startSession();
    session_unset();
    session_destroy();
    setcookie('remember_email', '', time() - 3600, '/');
    setcookie('remember_token', '', time() - 3600, '/');
}

function sanitize($input) {
    return htmlspecialchars(trim((string)$input), ENT_QUOTES, 'UTF-8');
}

function redirect($url, $msg = '', $type = 'success') {
    if ($msg) {
        $sep  = strpos($url, '?') !== false ? '&' : '?';
        $url .= $sep . $type . '=' . urlencode($msg);
    }
    header("Location: $url");
    exit();
}

function flashMessage() {
    $html = '';
    foreach (['success' => 'success', 'error' => 'danger'] as $key => $cls) {
        if (isset($_GET[$key])) {
            $icon = $key === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill';
            $html .= '<div class="alert alert-' . $cls . ' alert-dismissible fade show" role="alert">
                        <i class="bi bi-' . $icon . ' me-2"></i>' . sanitize($_GET[$key]) . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
        }
    }
    return $html;
}

function membershipColor($type) {
    return match($type) {
        'Monthly'     => 'primary',
        'Quarterly'   => 'info',
        'Semi-Annual' => 'warning',
        'Annual'      => 'success',
        default       => 'secondary',
    };
}

function statusColor($status) {
    return match($status) {
        'Active'    => 'success',
        'Expired'   => 'danger',
        'Suspended' => 'warning',
        default     => 'secondary',
    };
}
?>
