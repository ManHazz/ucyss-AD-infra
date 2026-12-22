<h1>Your cart</h1>
<?php if (!$items): ?>
    <p>Your cart is empty. <a href="/">Browse products</a>.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Item</th><th>Price</th><th>Quantity</th><th>Subtotal</th></tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i): ?>
                <tr>
                    <td><?= e($i['icon']) ?> <?= e($i['name']) ?></td>
                    <td><?= money($i['price_cents']) ?></td>
                    <td>
                        <form class="row" method="post" action="/cart/update">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= e($i['id']) ?>">
                            <input type="number" name="qty" value="<?= e($i['qty']) ?>" min="0" max="<?= MAX_QTY ?>" aria-label="Quantity">
                            <button>Update</button>
                        </form>
                        <form method="post" action="/cart/update">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= e($i['id']) ?>">
                            <input type="hidden" name="qty" value="0">
                            <button class="link">Remove</button>
                        </form>
                    </td>
                    <td><?= money($i['price_cents'] * $i['qty']) ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    <p class="total">Total: <?= money($total) ?></p>
    <form class="card checkout" method="post" action="/checkout">
        <?= csrf_field() ?>
        <label>Delivery address
            <textarea name="address" rows="3" maxlength="300" required></textarea>
        </label>
        <button>Place order</button>
    </form>
<?php endif ?>
