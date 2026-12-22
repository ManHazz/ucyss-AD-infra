<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · KedaiKita</title>
    <link rel="stylesheet" href="/style.css">
    <!-- spongebob's favourite number is 9873 -->
</head>
<body>
<header>
    <a class="brand" href="/">KedaiKita</a>
    <nav>
        <a href="/">Shop</a>
        <?php if ($user): ?>
            <a href="/cart">Cart (<?= e($cartCount) ?>)</a>
            <a href="/orders">Orders</a>
            <a href="/account">Account</a>
            <a href="/support">Support</a>
            <?php if (($user['username'] ?? '') === 'admin'): ?><a href="/admin">Admin</a><?php endif ?>
            <form method="post" action="/logout">
                <?= csrf_field() ?>
                <button class="link">Log out (<?= e($user['username']) ?>)</button>
            </form>
        <?php else: ?>
            <a href="/login">Log in</a>
        <?php endif ?>
    </nav>
</header>
<main>
    <?php if ($flash): ?>
        <p class="flash" role="status"><?= e($flash) ?></p>
    <?php endif ?>
    <?= $content ?>
</main>
</body>
</html>
