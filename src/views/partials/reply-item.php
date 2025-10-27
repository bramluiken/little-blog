<div class="reply-item" id="reply-<?= $reply['id'] ?>" data-reply-id="<?= $reply['id'] ?>">
    <div class="reply-header">
        <span class="reply-author"><?= $this->escape($reply['guest_name']) ?></span>
        <span class="reply-date" title="<?= $this->escape($reply['created_at']) ?>">
            <?= $this->timeAgo($reply['created_at']) ?>
        </span>
        <?php if ($reply['created_at'] !== $reply['updated_at']): ?>
            <span class="reply-edited">(edited)</span>
        <?php endif; ?>
    </div>

    <div class="reply-content">
        <?= nl2br($this->escape($reply['content'])) ?>
    </div>

    <?php if (isset($guest) && $guest && $guest['id'] == $reply['guest_id']): ?>
        <div class="reply-actions">
            <button class="btn btn-secondary btn-small edit-reply-btn" data-reply-id="<?= $reply['id'] ?>">Edit</button>
            <button class="btn btn-danger btn-small delete-reply-btn" data-reply-id="<?= $reply['id'] ?>">Delete</button>
        </div>
    <?php endif; ?>

    <!-- Nested replies -->
    <?php if (!empty($reply['replies'])): ?>
        <div class="nested-replies">
            <?php foreach ($reply['replies'] as $nestedReply): ?>
                <?php $this->partial('reply-item', ['reply' => $nestedReply, 'guest' => $guest, 'guestToken' => $guestToken]); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
