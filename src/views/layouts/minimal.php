<!DOCTYPE html>
<html lang="<?= $this->getLocale() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $this->escape($pageTitle) . ' - ' : '' ?><?= $this->trans('footer.app_name') ?></title>
    <meta name="description" content="<?= isset($pageDescription) ? $this->escape($pageDescription) : $this->trans('footer.tagline') ?>">

    <!-- Theme Styles -->
    <?php foreach ($this->getThemeStyles() as $styleUrl): ?>
    <link rel="stylesheet" href="<?= $styleUrl ?>">
    <?php endforeach; ?>
</head>
<body>
    <main class="container">
        <?php if (isset($error)): ?>
            <div class="message message-error">
                <?= $this->escape($error) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="message message-success">
                <?= $this->escape($success) ?>
            </div>
        <?php endif; ?>

        <?= $content ?? '' ?>
    </main>

    <!-- Language data for JavaScript -->
    <script>
        window.APP_LOCALE = '<?= $this->getLocale() ?>';
    </script>
    <script src="/js/language.js"></script>
</body>
</html>
