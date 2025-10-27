<?php
$pageTitle = 'Login';
?>

<div class="login-page">
    <h2>Login</h2>

    <form method="POST" action="/login">
        <input type="hidden" name="csrf_token" value="<?= $this->escape($csrfToken) ?>">

        <div class="form-group">
            <label for="username" class="form-label">Username</label>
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
            <label for="password" class="form-label">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                class="form-input"
                required
            >
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Login</button>
        </div>
    </form>
</div>
