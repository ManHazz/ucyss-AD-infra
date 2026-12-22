<h1>Account</h1>
<p>Save a private note. Only you can see it here.</p>
<form class="card auth" method="post" action="/account/secret">
    <?= csrf_field() ?>
    <label>Note
        <input type="text" name="secret" value="<?= e($secret ?? '') ?>" maxlength="200">
    </label>
    <button>Save</button>
</form>
