<!-- Sidebar Navigation -->
<aside class="sidebar">
    <div class="sidebar-header">
        <a href="/" class="sidebar-logo">
            <div class="sidebar-logo-icon">📝</div>
            <span>Little Blog</span>
        </a>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <li>
                <a href="/" class="<?= $_SERVER['REQUEST_URI'] === '/' ? 'active' : '' ?>">
                    <span class="sidebar-nav-icon">🏠</span>
                    <span>Home</span>
                </a>
            </li>
            <?php if (isset($isLoggedIn) && $isLoggedIn): ?>
                <li>
                    <a href="/blurts/create">
                        <span class="sidebar-nav-icon">✏️</span>
                        <span>New Blurt</span>
                    </a>
                </li>
                <li>
                    <a href="/messages">
                        <span class="sidebar-nav-icon">💬</span>
                        <span>Messages</span>
                    </a>
                </li>
                <li>
                    <a href="/logout">
                        <span class="sidebar-nav-icon">🚪</span>
                        <span>Logout</span>
                    </a>
                </li>
            <?php else: ?>
                <li>
                    <a href="/messages/compose">
                        <span class="sidebar-nav-icon">💬</span>
                        <span>Contact</span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>

<!-- Mobile: Hamburger button -->
<button class="sidebar-toggle" onclick="document.querySelector('.sidebar').classList.toggle('open'); document.querySelector('.sidebar-overlay').classList.toggle('active');" aria-label="Toggle menu">
    ☰
</button>

<!-- Mobile: Overlay to close sidebar -->
<div class="sidebar-overlay" onclick="document.querySelector('.sidebar').classList.remove('open'); this.classList.remove('active');"></div>
