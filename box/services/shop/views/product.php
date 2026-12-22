<article class="card detail">
    <div class="icon" aria-hidden="true"><?= e($product['icon']) ?></div>
    <h1><?= e($product['name']) ?></h1>
    <p><?= e($product['description']) ?></p>
    <p class="price"><?= money($product['price_cents']) ?></p>
    <form class="row" method="post" action="/cart/add">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
        <label>Qty <input type="number" name="qty" value="1" min="1" max="<?= MAX_QTY ?>"></label>
        <button>Add to cart</button>
    </form>
</article>
