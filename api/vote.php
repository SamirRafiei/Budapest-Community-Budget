<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['ok' => false, 'error' => 'Login required']);
    exit;
}

$in = json_decode(file_get_contents('php://input'), true);
$projectId = (int)($in['project_id'] ?? 0);
if ($projectId <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Invalid project']);
    exit;
}

$pdo = db();
$userId = current_user()['id'];

$stmt = $pdo->prepare("SELECT id, category, approved_at, status FROM projects WHERE id=? LIMIT 1");
$stmt->execute([$projectId]);
$p = $stmt->fetch();
if (!$p || $p['status'] !== 'approved') {
    echo json_encode(['ok' => false, 'error' => 'Project not available for voting']);
    exit;
}

$approvedAt = $p['approved_at'];
if (!$approvedAt) {
    echo json_encode(['ok' => false, 'error' => 'Project not published']);
    exit;
}

$deadline = strtotime($approvedAt) + 14*24*60*60;
if (time() > $deadline) {
    echo json_encode(['ok' => false, 'error' => 'Voting closed for this project']);
    exit;
}

// Check if already voted
$chk = $pdo->prepare("SELECT 1 FROM votes WHERE user_id=? AND project_id=?");
$chk->execute([$userId, $projectId]);
$already = (bool)$chk->fetch();

$pdo->beginTransaction();
try {
    if ($already) {
        // withdraw
        $del = $pdo->prepare("DELETE FROM votes WHERE user_id=? AND project_id=?");
        $del->execute([$userId, $projectId]);
        $voted = false;
    } else {
        // enforce max 3 per category
        $cnt = $pdo->prepare("
            SELECT COUNT(*) AS c
            FROM votes v
            JOIN projects p ON p.id=v.project_id
            WHERE v.user_id=? AND p.category=?
        ");
        $cnt->execute([$userId, $p['category']]);
        $used = (int)$cnt->fetch()['c'];
        if ($used >= 3) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'error' => 'No votes left in this category']);
            exit;
        }

        $ins = $pdo->prepare("INSERT INTO votes (user_id, project_id, created_at) VALUES (?,?,?)");
        $ins->execute([$userId, $projectId, now_iso()]);
        $voted = true;
    }

    $pdo->commit();
} catch (Throwable $t) {
    $pdo->rollBack();
    echo json_encode(['ok' => false, 'error' => 'Vote failed']);
    exit;
}

// Updated vote count
$vc = $pdo->prepare("SELECT COUNT(*) AS c FROM votes WHERE project_id=?");
$vc->execute([$projectId]);
$voteCount = (int)$vc->fetch()['c'];

// Remaining per category
$cats = categories();
$remaining = [];
foreach ($cats as $c) $remaining[$c] = 3;

$st = $pdo->prepare("
    SELECT p.category, COUNT(*) AS cnt
    FROM votes v
    JOIN projects p ON p.id=v.project_id
    WHERE v.user_id=?
    GROUP BY p.category
");
$st->execute([$userId]);
foreach ($st->fetchAll() as $row) {
    $remaining[$row['category']] = max(0, 3 - (int)$row['cnt']);
}

echo json_encode([
    'ok' => true,
    'voted' => $voted,
    'vote_count' => $voteCount,
    'remaining_by_category' => $remaining
]);
