<h1>Support</h1>
<form class="card auth" method="post" action="/support" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>Message
        <textarea name="message" rows="4" maxlength="2000" required></textarea>
    </label>
    <label>Attachment (optional)
        <input type="file" name="attachment">
    </label>
    <button>Submit ticket</button>
</form>

<h2>Your tickets</h2>
<?php if (!$tickets): ?>
    <p>No tickets yet.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Ticket</th><th>Opened (UTC)</th></tr></thead>
        <tbody>
        <?php foreach ($tickets as $t): ?>
            <tr>
                <td><a href="/support/view?id=<?= e($t['id']) ?>">#<?= e($t['id']) ?></a></td>
                <td><?= e($t['created_at']) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
<?php endif ?>
