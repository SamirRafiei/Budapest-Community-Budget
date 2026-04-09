<h1>Community Budget Projects</h1>

<form method="get">
    <label>
        Category:
        <select name="category" onchange="this.form.submit()">
            <option value="all">All</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= h($cat) ?>" <?= $selectedCategory === $cat ? 'selected' : '' ?>>
                    <?= h($cat) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
</form>

<hr>

<?php if (!$projects): ?>
    <p>No projects yet.</p>
<?php endif; ?>

<?php foreach ($projects as $p): ?>
    <div style="margin-bottom:20px;">
        <h3>
            <a href="project.php?id=<?= (int)$p['id'] ?>">
                <?= h($p['title']) ?>
            </a>
        </h3>
        <p>Category: <?= h($p['category']) ?></p>
        <p>Votes: <?= (int)$p['votes'] ?></p>
    </div>
<?php endforeach; ?>
