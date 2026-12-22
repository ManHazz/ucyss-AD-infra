<h1>Admin</h1>
<p>All users' saved notes.</p>
<table>
    <thead><tr><th>User</th><th>Note</th></tr></thead>
    <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><?= e($r['username']) ?></td><td><?= e((string) ($r['secret'] ?? '')) ?></td></tr>
        <?php endforeach ?>
    </tbody>
</table>
