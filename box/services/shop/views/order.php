<h1>Order #<?= e($order['id']) ?></h1>
<p>Delivering to: <?= nl2br(e($order['address'])) ?></p>
<table>
    <thead>
        <tr><th>Item</th><th>Price</th><th>Quantity</th><th>Subtotal</th></tr>
    </thead>
    <tbody>
        <?php foreach ($items as $i): ?>
            <tr>
                <td><?= e($i['name']) ?></td>
                <td><?= money($i['price_cents']) ?></td>
                <td><?= e($i['qty']) ?></td>
                <td><?= money($i['price_cents'] * $i['qty']) ?></td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
<p class="total">Total: <?= money($order['total_cents']) ?></p>
