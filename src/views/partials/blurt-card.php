<article class="blurt-card" id="blurt-<?= $blurt['id'] ?>">
    <div class="blurt-header">
        <div class="blurt-meta">
            <span class="blurt-author"><?= $this->escape($blurt['canonical_name']) ?></span>
            <span class="blurt-date" title="<?= $this->escape($blurt['created_at']) ?>">
                <?= $this->timeAgo($blurt['created_at']) ?>
            </span>
            <?php if ($blurt['created_at'] !== $blurt['updated_at']): ?>
                <span class="blurt-edited" title="<?= $this->trans('blurt.edited') ?> <?= $this->escape($blurt['updated_at']) ?>">
                    (<?= $this->trans('blurt.edited') ?>)
                </span>
            <?php endif; ?>
        </div>
    </div>

    <div class="blurt-content">
        <?= nl2br($this->escape($blurt['content'])) ?>
    </div>

    <div class="blurt-actions">
        <?php if (isset($showToggle) && $showToggle): ?>
            <button class="btn btn-secondary btn-small toggle-replies-btn" data-blurt-id="<?= $blurt['id'] ?>">
                <span class="reply-count"><?= $blurt['reply_count'] ?></span>
                <span class="reply-text"><?= $this->transChoice('reply.replies', $blurt['reply_count']) ?></span>
                <span class="toggle-icon">▼</span>
            </button>
        <?php else: ?>
            <span class="btn btn-secondary btn-small">
                <span class="reply-count"><?= $replyCount ?></span>
                <span class="reply-text"><?= $this->transChoice('reply.replies', $replyCount) ?></span>
            </span>
        <?php endif; ?>
        <?php if ((isset($isLoggedIn) && $isLoggedIn) || (isset($isOwner) && $isOwner)): ?>
            <a href="/blurts/<?= $blurt['id'] ?>/edit" class="btn btn-secondary btn-small"><?= $this->trans('blurt.edit') ?></a>
        <?php endif; ?>
    </div>

    <!-- Collapsible Replies Section -->
    <div class="replies-container" id="replies-<?= $blurt['id'] ?>" <?= (isset($showToggle) && $showToggle) ? 'style="display: none;"' : '' ?>>
        <!-- Display Replies -->
        <div class="replies-list">
            <?php if (!empty($replies)): ?>
                <?php foreach ($replies as $reply): ?>
                    <?php $this->partial('reply-item', ['reply' => $reply, 'guest' => $guest ?? null, 'guestToken' => $guestToken ?? '']); ?>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-replies"><?= $this->trans('reply.no_replies') ?> <?= $this->trans('reply.be_first_reply') ?></p>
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
