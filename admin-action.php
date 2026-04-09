<?php
require_once 'includes/db.php';
require_once 'includes/guard.php';

require_login();

if (!is_admin()) {
    http_response_code(403);
    exit('Access denied');
}

$db = db();

$action = $_GET['action'] ?? null;
$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    exit('Invalid ID');
}

if ($action === 'approve') {
    $stmt = $db->prepare("UPDATE projects SET approved = 1 WHERE id = ?");
    $stmt->execute([$id]);
}

if ($action === 'delete') {
    $stmt = $db->prepare("DELETE FROM projects WHERE id = ?");
    $stmt->execute([$id]);
}

header('Location: admin.php');
exit;
