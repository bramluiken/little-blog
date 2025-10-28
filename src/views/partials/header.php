<header class="site-header">
    <div class="container">
        <h1 class="site-title">
            <a href="/"><?= $this->trans('footer.app_name') ?></a>
        </h1>

        <nav class="site-nav">
            <ul>
                <li><a href="/"><?= $this->trans('nav.home') ?></a></li>
                <?php if (isset($isLoggedIn) && $isLoggedIn): ?>
                    <li><a href="/blurts/create"><?= $this->trans('nav.new_blurt') ?></a></li>
                    <li><span><?= $this->trans('nav.hello', ['name' => $this->escape($username ?? 'User')]) ?></span></li>
                    <li><a href="/logout"><?= $this->trans('nav.logout') ?></a></li>
                <?php else: ?>
                    <li><a href="/login"><?= $this->trans('nav.login') ?></a></li>
                <?php endif; ?>
                <li class="language-selector">
                    <select id="language-switcher" onchange="changeLanguage(this.value)">
                        <?php foreach ($this->getLocaleNames() as $locale => $name): ?>
                            <option value="<?= $locale ?>" <?= $this->getLocale() === $locale ? 'selected' : '' ?>>
                                <?= $name ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </li>
            </ul>
        </nav>
    </div>
</header>
