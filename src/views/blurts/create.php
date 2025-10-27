<?php
$pageTitle = 'Create a Blurt';
?>

<div class="blurt-create">
    <h2>Create a New Blurt</h2>

    <form id="blurt-form" method="POST" action="/blurts">
        <input type="hidden" name="csrf_token" value="<?= $this->escape($csrfToken) ?>">

        <div class="form-group">
            <label for="content" class="form-label">What's on your mind?</label>
            <textarea
                id="content"
                name="content"
                class="form-textarea auto-expand"
                placeholder="Share your thoughts... (no character limit)"
                required
            ><?= isset($content) ? $this->escape($content) : '' ?></textarea>
            <div id="char-count" class="char-count">0 characters</div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Post Blurt</button>
            <a href="/" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
