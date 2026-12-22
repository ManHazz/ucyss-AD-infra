<?php $mode = ($mode ?? 'login') === 'register' ? 'register' : 'login'; ?>
<form class="card auth" method="post" action="/<?= $mode ?>">
    <h1><?= $mode === 'register' ? 'Register' : 'Log in' ?></h1>
    <?= csrf_field() ?>
    <label>Username
        <input type="text" name="username" required minlength="3" maxlength="64" autocomplete="username">
    </label>
    <label>Password
        <input type="password" name="password" required minlength="1" maxlength="72"
               autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>">
    </label>
    <button><?= $mode === 'register' ? 'Create account' : 'Log in' ?></button>
    <?php if ($mode === 'register'): ?>
        <p>Already have an account? <a href="/login">Log in</a>.</p>
    <?php else: ?>
        <p>No account yet? <a href="/register">Register</a>.</p>
    <?php endif; ?>
</form>
