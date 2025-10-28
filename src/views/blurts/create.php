<?php
$pageTitle = $this->trans('blurt.create_new');
?>

<div class="blurt-create">
    <h2><?= $this->trans('blurt.create_new') ?></h2>

    <form id="blurt-form" method="POST" action="/blurts">
        <input type="hidden" name="csrf_token" value="<?= $this->escape($csrfToken) ?>">

        <div class="form-group">
            <label for="content" class="form-label"><?= $this->trans('blurt.whats_on_mind') ?></label>
            <textarea
                id="content"
                name="content"
                class="form-textarea auto-expand"
                placeholder="<?= $this->trans('blurt.share_thoughts') ?>"
                required
            ><?= isset($content) ? $this->escape($content) : '' ?></textarea>
            <div id="char-count" class="char-count">0 characters</div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $this->trans('blurt.post_blurt') ?></button>
            <a href="/" class="btn btn-secondary"><?= $this->trans('blurt.cancel') ?></a>
        </div>
    </form>
</div>
