<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/utils.php';
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$cat = $_GET['category'] ?? 'all';
$cats = categories();

if ($cat !== 'all' && !in_array($cat, $cats, true)) {
    $cat = 'all';
}

$user = current_user();

/* Remaining votes per category (max 3) */
$remaining = [];
if ($user) {
    foreach ($cats as $c) {
        $remaining[$c] = 3;
    }

    $stmt = $pdo->prepare("
        SELECT p.category, COUNT(*) AS cnt
        FROM votes v
        JOIN projects p ON p.id = v.project_id
        WHERE v.user_id = ?
        GROUP BY p.category
    ");
    $stmt->execute([$user['id']]);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $remaining[$row['category']] = max(0, 3 - (int)$row['cnt']);
    }
}

/* Fetch approved projects */
$where = "p.status = 'approved'";
$params = [];

if ($cat !== 'all') {
    $where .= " AND p.category = ?";
    $params[] = $cat;
}

$sql = "
    SELECT p.*,
           (SELECT COUNT(*) FROM votes v WHERE v.project_id = p.id) AS vote_count
";

if ($user) {
    $sql .= ",
        (SELECT 1 FROM votes v2
         WHERE v2.project_id = p.id
           AND v2.user_id = :uid
         LIMIT 1) AS i_voted
    ";
}

$sql .= "
    FROM projects p
    WHERE $where
    ORDER BY p.category ASC, vote_count DESC, p.approved_at DESC
";

$stmt = $pdo->prepare($sql);

if ($user) {
    $stmt->bindValue(':uid', $user['id'], PDO::PARAM_INT);
}

$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Published projects</h1>

<?php if ($msg = flash_get('ok')): ?>
    <div class="alert"><?= h($msg) ?></div>
<?php endif; ?>

<div class="card">
    <label>Filter by category</label>
    <form method="get">
        <select name="category" onchange="this.form.submit()">
            <option value="all">All</option>
            <?php foreach ($cats as $c): ?>
                <option value="<?= h($c) ?>" <?= $cat === $c ? 'selected' : '' ?>>
                    <?= h($c) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if ($user): ?>
        <hr>
        <h3>Your remaining votes (max 3 per category)</h3>
        <div class="row">
            <?php foreach ($remaining as $c => $v): ?>
                <div class="card" style="padding:10px">
                    <strong><?= h($c) ?></strong><br>
                    <span data-remaining="<?= h($c) ?>"><?= (int)$v ?></span> remaining
                </div>
            <?php endforeach; ?>
        </div>
        <p class="disabledNote">
            Voting and withdrawing votes is possible only for 2 weeks after publication.
        </p>
    <?php else: ?>
        <p class="disabledNote">Login to vote and submit projects.</p>
    <?php endif; ?>
</div>

<div class="card">
<?php if (!$projects): ?>
    <p>No approved projects yet.</p>
<?php else: ?>
    <div class="list">
        <?php foreach ($projects as $p): ?>
            <?php
                $open = voting_open($p['approved_at']); // FROM utils.php
                $userVoted = $user && !empty($p['i_voted']);
                $canVote = $user && $open && ($userVoted || ($remaining[$p['category']] ?? 0) > 0);
            ?>
            <div class="item">
                <div>
                    <a href="project.php?id=<?= (int)$p['id'] ?>">
                        <strong><?= h($p['title']) ?></strong>
                    </a>
                    <div class="item__meta">
                        Category: <?= h($p['category']) ?> |
                        Postal: <?= h($p['postal_code']) ?> |
                        Published: <?= h($p['approved_at']) ?>
                    </div>
                </div>

                <div class="voteBox">
                    <div>Votes: <?= (int)$p['vote_count'] ?></div>

                    <?php if ($user): ?>
                        <button class="btn" <?= $canVote ? '' : 'disabled' ?>>
                            <?= $userVoted ? 'Withdraw vote' : 'Vote' ?>
                        </button>
                        <?php if (!$open): ?>
                            <div class="disabledNote">Voting closed</div>
                        <?php endif; ?>
                    <?php else: ?>
                        <a class="btn" href="login.php">Login to vote</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
