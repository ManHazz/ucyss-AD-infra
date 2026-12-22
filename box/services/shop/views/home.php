<h1>Products</h1>
<form class="search" method="get" action="/">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search products" aria-label="Search products">
    <button>Search</button>
</form>
<?php if (!$products): ?>
    <p>No products found.</p>
<?php endif ?>
<div class="grid">
    <?php foreach ($products as $p): ?>
        <article class="card">
            <div class="icon" aria-hidden="true"><?= e($p['icon']) ?></div>
            <h2><a href="/product?id=<?= e($p['id']) ?>"><?= e($p['name']) ?></a></h2>
            <p class="price"><?= money($p['price_cents']) ?></p>
            <form method="post" action="/cart/add">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= e($p['id']) ?>">
                <input type="hidden" name="qty" value="1">
                <button>Add to cart</button>
            </form>
        </article>
    <?php endforeach ?>
</div>
