<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/guard.php';
require_once __DIR__ . '/includes/layout.php';

require_login();

$pdo = db();
$error = '';

function valid_postal(string $pc): bool {
    // Full points: 1007 OR 1 (Budapest), district 01-23, last digit 1-9
    if ($pc === '1007') return true;
    if (!preg_match('/^\d{4}$/', $pc)) return false;
    if ($pc[0] !== '1') return false;
    $district = intval(substr($pc, 1, 2));
    if ($district < 1 || $district > 23) return false;
    $last = intval($pc[3]);
    return $last >= 1 && $last <= 9;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $cat = $_POST['category'] ?? '';
    $pc = trim($_POST['postal_code'] ?? '');
    $img = trim($_POST['image_url'] ?? '');

    if (mb_strlen($title) < 10) $error = 'Title must be at least 10 characters.';
    elseif (mb_strlen($desc) < 150) $error = 'Description must be at least 150 characters.';
    elseif (!in_array($cat, categories(), true)) $error = 'Invalid category.';
    elseif (!valid_postal($pc)) $error = 'Invalid postal code (Budapest 1000-series, 1007 allowed).';
    elseif ($img !== '' && !filter_var($img, FILTER_VALIDATE_URL)) $error = 'Invalid image URL.';
    else {
        $stmt = $pdo->prepare("
            INSERT INTO projects (status,title,description,category,postal_code,image_url,owner_id,submitted_at,approved_at)
            VALUES ('pending',?,?,?,?,?,?,?,NULL)
        ");
        $stmt->execute([$title,$desc,$cat,$pc,($img===''?null:$img), current_user()['id'], now_iso()]);

        flash_set('ok', 'Project submitted (pending approval).');
        header('Location: projects-own.php');
        exit;
    }
}

$stmt = $pdo->prepare("
    SELECT p.*,
           (SELECT COUNT(*) FROM votes v WHERE v.project_id = p.id) AS vote_count
    FROM projects p
    WHERE p.owner_id = ?
    ORDER BY p.submitted_at DESC
");
$stmt->execute([current_user()['id']]);
$projects = $stmt->fetchAll();

render_header('My projects');
?>
<h1>My Projects</h1>

<?php if ($msg = flash_get('ok')): ?>
  <div class="alert"><?= h($msg) ?></div>
<?php endif; ?>
<?php if ($error): ?>
  <div class="alert alert--err"><?= h($error) ?></div>
<?php endif; ?>

<div class="card">
  <h2>Submit new project</h2>
  <form method="post">
    <label>Title (min 10 chars)</label>
    <input name="title" required>

    <label>Description (min 150 chars)</label>
    <textarea name="description" required></textarea>

    <label>Category</label>
    <select name="category" required>
      <option value="">Choose...</option>
      <?php foreach (categories() as $c): ?>
        <option value="<?= h($c) ?>"><?= h($c) ?></option>
      <?php endforeach; ?>
    </select>

    <label>Postal code</label>
    <input name="postal_code" placeholder="e.g. 1011 or 1007" required>

    <label>Image URL (optional)</label>
    <input name="image_url" placeholder="https://...">

    <div style="margin-top:14px">
      <button class="btn" type="submit">Submit</button>
    </div>
  </form>
</div>

<div class="card">
  <h2>Your submitted projects</h2>
  <?php if (!$projects): ?>
    <p>You have not submitted any projects yet.</p>
  <?php else: ?>
    <div class="list">
      <?php foreach ($projects as $p): ?>
        <?php
          $badge = 'badge--pending';
          if ($p['status'] === 'approved') $badge = 'badge--approved';
          if ($p['status'] === 'rejected') $badge = 'badge--rejected';
        ?>
        <div class="item">
          <div>
            <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
              <a href="project.php?id=<?= (int)$p['id'] ?>"><strong><?= h($p['title']) ?></strong></a>
              <span class="badge <?= $badge ?>"><?= h($p['status']) ?></span>
              <span class="badge"><?= h($p['category']) ?></span>
              <span class="badge">Votes: <?= (int)$p['vote_count'] ?></span>
            </div>
            <div class="item__meta">
              Submitted: <?= h($p['submitted_at']) ?>
              <?php if ($p['approved_at']): ?> • Approved: <?= h($p['approved_at']) ?><?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php render_footer(); ?>
