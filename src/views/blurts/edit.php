<?php
$pageTitle = $this->trans('blurt.edit_blurt');
?>

<div class="blurt-edit">
    <h2><?= $this->trans('blurt.edit_blurt') ?></h2>

    <form id="blurt-form" method="POST" action="/blurts/<?= $blurt['id'] ?>">
        <input type="hidden" name="csrf_token" value="<?= $this->escape($csrfToken) ?>">
        <input type="hidden" name="_method" value="PUT">

        <div class="form-group">
            <label for="content" class="form-label"><?= $this->trans('blurt.whats_on_mind') ?></label>
            <textarea
                id="content"
                name="content"
                class="form-textarea auto-expand"
                required
            ><?= $this->escape($blurt['content']) ?></textarea>
            <div id="char-count" class="char-count"><?= strlen($blurt['content']) ?> characters</div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $this->trans('form.save') ?></button>
            <a href="/blurts/<?= $blurt['id'] ?>" class="btn btn-secondary"><?= $this->trans('blurt.cancel') ?></a>
        </div>
    </form>
</div>
