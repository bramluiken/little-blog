<?php
$pageTitle = $this->trans('auth.login');
?>

<div class="login-page">
    <h2><?= $this->trans('auth.login') ?></h2>

    <form method="POST" action="/login">
        <input type="hidden" name="csrf_token" value="<?= $this->escape($csrfToken) ?>">

        <div class="form-group">
            <label for="username" class="form-label"><?= $this->trans('auth.username') ?></label>
            <input
                type="text"
                id="username"
                name="username"
                class="form-input"
                required
                autofocus
            >
        </div>

        <div class="form-group">
            <label for="password" class="form-label"><?= $this->trans('auth.password') ?></label>
            <input
                type="password"
                id="password"
                name="password"
                class="form-input"
                required
            >
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $this->trans('auth.login_button') ?></button>
        </div>
    </form>
</div>
