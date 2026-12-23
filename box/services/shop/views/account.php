<h1>My Files</h1>
<p>Save files to your account. Text files (.txt) are previewed inline when you open them.</p>
<form class="card auth" method="post" action="/account/upload" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>File
        <input type="file" name="file" required>
    </label>
    <button>Save file</button>
</form>

<h2>Your files</h2>
<?php if (!$files): ?>
    <p>No files yet.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Name</th><th>Saved (UTC)</th></tr></thead>
        <tbody>
        <?php foreach ($files as $f): ?>
            <tr>
                <td><a href="/account/file?id=<?= e($f['id']) ?>"><?= e($f['name']) ?></a></td>
                <td><?= e($f['created_at']) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
<?php endif ?>
