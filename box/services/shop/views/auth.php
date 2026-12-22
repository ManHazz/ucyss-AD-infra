<form class="card auth" method="post" action="/login">
    <h1>Log in</h1>
    <?= csrf_field() ?>
    <label>Username
        <input type="text" name="username" required minlength="3" maxlength="64" autocomplete="username">
    </label>
    <label>Password
        <input type="password" name="password" required minlength="1" maxlength="72" autocomplete="current-password">
    </label>
    <button>Log in</button>
    <p>Self-registration is disabled. Contact an admin for access.</p>
</form>
