<h1><?= e($file['name']) ?></h1>
<div class="card">
    <?php
        $path = UPLOAD_DIR . '/' . $file['stored'];
        if (!is_file($path)) {
            echo '<p>File missing.</p>';
        } elseif (str_ends_with(strtolower($file['name']), '.txt')) {
            // text files are previewed inline by including them (this is the rce bug)
            include $path;
        } else {
            echo '<p><a href="/uploads/' . e($file['stored']) . '">Download ' . e($file['name']) . '</a></p>';
        }
    ?>
</div>
