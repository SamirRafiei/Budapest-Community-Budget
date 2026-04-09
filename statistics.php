<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/guard.php';
require_once __DIR__ . '/includes/layout.php';

require_admin();
$pdo = db();

// Top project overall
$top = $pdo->query("
    SELECT p.id, p.title, p.category,
           (SELECT COUNT(*) FROM votes v WHERE v.project_id=p.id) AS votes
    FROM projects p
    WHERE p.status='approved'
    ORDER BY votes DESC, p.approved_at DESC
    LIMIT 1
")->fetch();

// Top 3 per category
$topByCat = [];
foreach (categories() as $c) {
    $stmt = $pdo->prepare("
        SELECT p.id, p.title,
               (SELECT COUNT(*) FROM votes v WHERE v.project_id=p.id) AS votes
        FROM projects p
        WHERE p.status='approved' AND p.category=?
        ORDER BY votes DESC, p.approved_at DESC
        LIMIT 3
    ");
    $stmt->execute([$c]);
    $topByCat[$c] = $stmt->fetchAll();
}

// Projects grouped by category and status
$rows = $pdo->query("
    SELECT category, status, COUNT(*) AS cnt
    FROM projects
    GROUP BY category, status
    ORDER BY category, status
")->fetchAll();

$data = [];
foreach (categories() as $c) {
    $data[$c] = ['pending'=>0,'approved'=>0,'rejected'=>0];
}
foreach ($rows as $r) {
    if (!isset($data[$r['category']])) continue;
    $data[$r['category']][$r['status']] = (int)$r['cnt'];
}

render_header('Statistics');
?>
<h1>Statistics</h1>

<div class="card">
  <h2>Top project overall</h2>
  <?php if (!$top): ?>
    <p>No approved projects yet.</p>
  <?php else: ?>
    <div class="item">
      <div>
        <a href="project.php?id=<?= (int)$top['id'] ?>"><strong><?= h($top['title']) ?></strong></a>
        <div class="item__meta"><?= h($top['category']) ?></div>
      </div>
      <div class="voteBox">
        <span class="badge">Votes: <?= (int)$top['votes'] ?></span>
      </div>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Top 3 per category</h2>
  <?php foreach ($topByCat as $cat => $items): ?>
    <h2 style="margin-top:14px"><?= h($cat) ?></h2>
    <?php if (!$items): ?>
      <p class="disabledNote">No approved projects.</p>
    <?php else: ?>
      <div class="list">
        <?php foreach ($items as $it): ?>
          <div class="item">
            <div>
              <a href="project.php?id=<?= (int)$it['id'] ?>"><strong><?= h($it['title']) ?></strong></a>
            </div>
            <div class="voteBox">
              <span class="badge">Votes: <?= (int)$it['votes'] ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
</div>

<div class="card">
  <h2>Projects by category and status</h2>
  <p class="disabledNote">Simple chart rendered without external libraries.</p>

  <div class="row">
    <div class="card" style="margin:0">
      <strong>Pending</strong>
      <canvas id="chart_pending" width="420" height="260"></canvas>
    </div>
    <div class="card" style="margin:0">
      <strong>Approved</strong>
      <canvas id="chart_approved" width="420" height="260"></canvas>
    </div>
    <div class="card" style="margin:0">
      <strong>Rejected</strong>
      <canvas id="chart_rejected" width="420" height="260"></canvas>
    </div>
  </div>
</div>

<script src="assets/charts.js"></script>
<script>
  const labels = <?= json_encode(array_values(categories())) ?>;
  const data = <?= json_encode($data) ?>;
  const pending = labels.map(l => data[l].pending);
  const approved = labels.map(l => data[l].approved);
  const rejected = labels.map(l => data[l].rejected);

  drawBarChart("chart_pending", labels, pending);
  drawBarChart("chart_approved", labels, approved);
  drawBarChart("chart_rejected", labels, rejected);
</script>

<?php render_footer(); ?>
