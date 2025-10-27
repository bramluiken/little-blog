<header class="site-header">
    <div class="container">
        <h1 class="site-title">
            <a href="/">Little Blog</a>
        </h1>

        <nav class="site-nav">
            <ul>
                <li><a href="/">Home</a></li>
                <?php if (isset($isLoggedIn) && $isLoggedIn): ?>
                    <li><a href="/blurts/create">New Blurt</a></li>
                    <li><span>Hello, <?= $this->escape($username ?? 'User') ?></span></li>
                    <li><a href="/logout">Logout</a></li>
                <?php else: ?>
                    <li><a href="/login">Login</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>
