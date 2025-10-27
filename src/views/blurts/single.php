<?php
$pageTitle = 'Blurt by ' . $this->escape($blurt['username']);
?>

<div class="blurt-single">
    <a href="/" class="btn btn-secondary btn-small mb-1">&larr; Back to Feed</a>

    <article class="blurt-card">
        <div class="blurt-header">
            <div class="blurt-meta">
                <span class="blurt-author"><?= $this->escape($blurt['username']) ?></span>
                <span class="blurt-date" title="<?= $this->escape($blurt['created_at']) ?>">
                    <?= $this->formatDate($blurt['created_at'], 'F j, Y \a\t g:i A') ?>
                </span>
            </div>
        </div>

        <div class="blurt-content">
            <?= $this->escape($blurt['content']) ?>
        </div>

        <?php if ($blurt['created_at'] !== $blurt['updated_at']): ?>
            <div class="blurt-meta">
                <small>Last edited: <?= $this->formatDate($blurt['updated_at'], 'F j, Y \a\t g:i A') ?></small>
            </div>
        <?php endif; ?>

        <?php if (isset($isOwner) && $isOwner): ?>
            <div class="blurt-actions mt-1">
                <a href="/blurts/<?= $blurt['id'] ?>/edit" class="btn btn-primary">Edit Blurt</a>

                <form method="POST" action="/blurts/<?= $blurt['id'] ?>/delete" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?= $this->escape($csrfToken ?? '') ?>">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="btn btn-danger delete-blurt-btn">Delete Blurt</button>
                </form>
            </div>
        <?php endif; ?>
    </article>

    <!-- Replies Section -->
    <div class="replies-section mt-2">
        <h3><?= $replyCount ?> <?= $replyCount === 1 ? 'Reply' : 'Replies' ?></h3>

        <!-- Seamless Reply Form -->
        <div class="reply-form-container">
            <h4>Leave a Reply</h4>
            <form id="reply-form" class="reply-form" data-blurt-id="<?= $blurt['id'] ?>">
                <?php if (isset($guest) && $guest): ?>
                    <!-- Already authenticated -->
                    <input type="hidden" id="guest-email" value="<?= $this->escape($guest['email']) ?>">
                    <input type="hidden" id="guest-name" value="<?= $this->escape($guest['name']) ?>">
                    <p class="guest-info">Replying as <strong><?= $this->escape($guest['name']) ?></strong></p>

                    <!-- Reply content (for authenticated guests) -->
                    <div class="form-group">
                        <textarea
                            name="content"
                            id="reply-content"
                            class="form-textarea"
                            placeholder="Write your reply..."
                            rows="4"
                            required
                            autofocus
                        ></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Post Reply</button>
                <?php else: ?>
                    <!-- Reply content (shown first - guests can start typing immediately) -->
                    <div class="form-group">
                        <textarea
                            name="content"
                            id="reply-content"
                            class="form-textarea"
                            placeholder="Start typing your reply..."
                            rows="4"
                            required
                            autofocus
                        ></textarea>
                    </div>

                    <!-- Email field (shown after user starts typing) -->
                    <div class="form-group" id="reply-email-field" style="display: none;">
                        <label for="guest-email" class="form-label">Your Email</label>
                        <input type="email" id="guest-email" name="email" class="form-input" required placeholder="you@example.com">
                    </div>

                    <!-- Name field (shown only for new emails) -->
                    <div class="form-group" id="reply-name-field" style="display: none;">
                        <label for="guest-name" class="form-label">Your Name</label>
                        <input type="text" id="guest-name" name="name" class="form-input" placeholder="Your name">
                    </div>

                    <button type="submit" class="btn btn-primary" id="reply-submit-btn" style="display: none;">Post Reply</button>
                <?php endif; ?>
            </form>
        </div>

        <!-- Display Replies -->
        <div id="replies-list" class="replies-list">
            <?php if (!empty($replies)): ?>
                <?php foreach ($replies as $reply): ?>
                    <?php $this->partial('reply-item', ['reply' => $reply, 'guest' => $guest ?? null, 'guestToken' => $guestToken ?? '']); ?>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-replies">No replies yet. Be the first to reply!</p>
            <?php endif; ?>
        </div>
    </div>
</div>
