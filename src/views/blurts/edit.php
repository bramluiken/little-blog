<?php
$pageTitle = 'Edit Blurt';
?>

<div class="blurt-edit">
    <h2>Edit Blurt</h2>

    <form id="blurt-form" method="POST" action="/blurts/<?= $blurt['id'] ?>">
        <input type="hidden" name="csrf_token" value="<?= $this->escape($csrfToken) ?>">
        <input type="hidden" name="_method" value="PUT">

        <div class="form-group">
            <label for="content" class="form-label">Content</label>
            <textarea
                id="content"
                name="content"
                class="form-textarea auto-expand"
                required
            ><?= $this->escape($blurt['content']) ?></textarea>
            <div id="char-count" class="char-count"><?= strlen($blurt['content']) ?> characters</div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Blurt</button>
            <a href="/blurts/<?= $blurt['id'] ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
