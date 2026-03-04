<?php
// member_delete.php — DELETE
require_once 'includes/db.php';
require_once 'includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('members.php', 'Invalid request.', 'error');
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) redirect('members.php', 'Invalid member ID.', 'error');

$pdo  = getDB();

// Verify exists
$stmt = $pdo->prepare("SELECT id, first_name, last_name FROM members WHERE id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch();
if (!$member) redirect('members.php', 'Member not found.', 'error');

// Delete (cascade handles payments)
$del = $pdo->prepare("DELETE FROM members WHERE id = ?");
$del->execute([$id]);

redirect('members.php', "Member '{$member['first_name']} {$member['last_name']}' deleted successfully.", 'success');
