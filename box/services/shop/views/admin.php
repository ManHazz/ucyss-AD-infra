<h1>Admin</h1>
<p>All users' saved files, with their contents.</p>
<?php if (!$files): ?>
    <p>No files uploaded yet.</p>
<?php else: ?>
    <?php foreach ($files as $f): ?>
        <div class="card">
            <p><strong><?= e($f['username']) ?></strong> &middot; <?= e($f['created_at']) ?></p>
            <pre><?php
                $path = UPLOAD_DIR . '/' . $f['stored'];
                echo e(is_file($path) ? (string) file_get_contents($path) : '(missing)');
            ?></pre>
        </div>
    <?php endforeach ?>
<?php endif ?>
