<h1>Your orders</h1>
<?php if (!$orders): ?>
    <p>No orders yet.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Order</th><th>Placed (UTC)</th><th>Total</th></tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><a href="/order?id=<?= e($o['id']) ?>">#<?= e($o['id']) ?></a></td>
                    <td><?= e($o['created_at']) ?></td>
                    <td><?= money($o['total_cents']) ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
<?php endif ?>
