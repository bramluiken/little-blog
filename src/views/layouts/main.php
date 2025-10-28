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

    <!-- Language data for JavaScript (must load before other scripts) -->
    <script>
        window.APP_LOCALE = '<?= $this->getLocale() ?>';
        window.APP_TRANSLATIONS = <?= json_encode([
            'reply' => [
                'posting' => $this->trans('reply.posting'),
                'post_reply' => $this->trans('reply.post_reply'),
                'please_write' => $this->trans('reply.please_write'),
                'posted_success' => $this->trans('reply.posted_success'),
                'post_failed' => $this->trans('reply.post_failed'),
                'delete_confirm' => $this->trans('reply.delete_confirm'),
            ],
            'blurt' => [
                'posting' => $this->trans('blurt.posting'),
                'delete_confirm' => $this->trans('blurt.delete_confirm'),
            ],
            'message' => [
                'please_enter_message' => $this->trans('message.please_enter_message'),
                'please_enter_email' => $this->trans('message.please_enter_email'),
            ],
            'common' => [
                'are_you_sure' => $this->trans('common.are_you_sure'),
            ],
        ]) ?>;
    </script>
    <script src="/js/language.js"></script>
    <script src="/js/language-switcher.js"></script>

    <!-- Theme Scripts -->
    <?php foreach ($this->getThemeScripts() as $scriptUrl): ?>
    <script src="<?= $scriptUrl ?>"></script>
    <?php endforeach; ?>
</body>
</html>
