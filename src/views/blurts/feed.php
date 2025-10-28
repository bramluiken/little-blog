<?php
$pageTitle = 'Home';
?>

<div class="feed-header">
    <h2>Recent Blurts</h2>
    <?php if (isset($isLoggedIn) && $isLoggedIn): ?>
        <a href="/blurts/create" class="btn btn-primary">Post a Blurt</a>
    <?php endif; ?>
</div>

<?php if (empty($blurts)): ?>
    <div class="empty-state">
        <div class="empty-state-icon">📝</div>
        <h3>No blurts yet</h3>
        <p>Be the first to share your thoughts!</p>
        <?php if (isset($isLoggedIn) && $isLoggedIn): ?>
            <a href="/blurts/create" class="btn btn-primary mt-1">Post Your First Blurt</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="blurts-list">
        <?php foreach ($blurts as $blurt): ?>
            <article class="blurt-card" id="blurt-<?= $blurt['id'] ?>">
                <div class="blurt-header">
                    <div class="blurt-meta">
                        <span class="blurt-author"><?= $this->escape($blurt['username']) ?></span>
                        <span class="blurt-date" title="<?= $this->escape($blurt['created_at']) ?>">
                            <?= $this->timeAgo($blurt['created_at']) ?>
                        </span>
                        <?php if ($blurt['created_at'] !== $blurt['updated_at']): ?>
                            <span class="blurt-edited" title="Edited <?= $this->escape($blurt['updated_at']) ?>">
                                (edited)
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="blurt-content">
                    <?= nl2br($this->escape($blurt['content'])) ?>
                </div>

                <div class="blurt-actions">
                    <button class="btn btn-secondary btn-small toggle-replies-btn" data-blurt-id="<?= $blurt['id'] ?>">
                        <span class="reply-count"><?= $blurt['reply_count'] ?></span>
                        <span class="reply-text"><?= $blurt['reply_count'] === 1 ? 'Reply' : 'Replies' ?></span>
                        <span class="toggle-icon">▼</span>
                    </button>
                    <?php if (isset($isLoggedIn) && $isLoggedIn): ?>
                        <a href="/blurts/<?= $blurt['id'] ?>/edit" class="btn btn-secondary btn-small">Edit</a>
                    <?php endif; ?>
                </div>

                <!-- Collapsible Replies Section -->
                <div class="replies-container" id="replies-<?= $blurt['id'] ?>" style="display: none;">
                    <!-- Display Replies -->
                    <div class="replies-list">
                        <?php if (!empty($blurt['replies'])): ?>
                            <?php foreach ($blurt['replies'] as $reply): ?>
                                <?php $this->partial('reply-item', ['reply' => $reply, 'guest' => $guest ?? null, 'guestToken' => $guestToken ?? '']); ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="no-replies">No replies yet. Be the first to reply!</p>
                        <?php endif; ?>
                    </div>

                    <!-- Compact Reply Form -->
                    <div class="compact-reply-form">
                        <form
                            class="reply-form-inline"
                            data-blurt-id="<?= $blurt['id'] ?>"
                            <?php if (isset($guest) && $guest): ?>
                                data-guest-email="<?= $this->escape($guest['email']) ?>"
                                data-guest-name="<?= $this->escape($guest['name']) ?>"
                                data-guest-token="<?= $this->escape($guestToken) ?>"
                            <?php endif; ?>
                        >
                            <!-- Form will be rendered by JS -->
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if (isset($totalPages) && $totalPages > 1): ?>
        <div class="pagination">
            <?php if ($currentPage > 1): ?>
                <a href="?page=<?= $currentPage - 1 ?>">&laquo; Previous</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i === $currentPage): ?>
                    <span class="active"><?= $i ?></span>
                <?php else: ?>
                    <a href="?page=<?= $i ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
                <a href="?page=<?= $currentPage + 1 ?>">Next &raquo;</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- Include reply form module -->
<script src="/js/reply-form.js"></script>
