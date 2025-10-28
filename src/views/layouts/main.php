<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $this->escape($pageTitle) . ' - ' : '' ?>Little Blog</title>
    <meta name="description" content="<?= isset($pageDescription) ? $this->escape($pageDescription) : 'A simple microblogging platform for sharing your thoughts.' ?>">

    <!-- Theme Styles -->
    <?php foreach ($this->getThemeStyles() as $styleUrl): ?>
    <link rel="stylesheet" href="<?= $styleUrl ?>">
    <?php endforeach; ?>
</head>
<body>
    <?php $this->partial('header'); ?>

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

    <?php $this->partial('footer'); ?>

    <!-- Theme Scripts -->
    <?php foreach ($this->getThemeScripts() as $scriptUrl): ?>
    <script src="<?= $scriptUrl ?>"></script>
    <?php endforeach; ?>
</body>
</html>
