<?php
$pageTitle = $this->trans('nav.home');
?>

<div class="feed-header">
    <h2><?= $this->trans('blurt.recent_blurts') ?></h2>
    <?php if (isset($isLoggedIn) && $isLoggedIn): ?>
        <a href="/blurts/create" class="btn btn-primary"><?= $this->trans('blurt.post_blurt') ?></a>
    <?php endif; ?>
</div>

<?php if (empty($blurts)): ?>
    <div class="empty-state">
        <div class="empty-state-icon">📝</div>
        <h3><?= $this->trans('blurt.no_blurts') ?></h3>
        <p><?= $this->trans('blurt.be_first') ?></p>
        <?php if (isset($isLoggedIn) && $isLoggedIn): ?>
            <a href="/blurts/create" class="btn btn-primary mt-1"><?= $this->trans('blurt.post_first') ?></a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="blurts-list">
        <?php foreach ($blurts as $blurt): ?>
            <?php $this->partial('blurt-card', [
                'blurt' => $blurt,
                'replies' => $blurt['replies'] ?? [],
                'replyCount' => $blurt['reply_count'],
                'showToggle' => true,
                'isLoggedIn' => $isLoggedIn ?? false,
                'guest' => $guest ?? null,
                'guestToken' => $guestToken ?? ''
            ]); ?>
        <?php endforeach; ?>
    </div>

    <?php if (isset($totalPages) && $totalPages > 1): ?>
        <div class="pagination">
            <?php if ($currentPage > 1): ?>
                <a href="?page=<?= $currentPage - 1 ?>">&laquo; <?= $this->trans('pagination.previous') ?></a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i === $currentPage): ?>
                    <span class="active"><?= $i ?></span>
                <?php else: ?>
                    <a href="?page=<?= $i ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
                <a href="?page=<?= $currentPage + 1 ?>"><?= $this->trans('pagination.next') ?> &raquo;</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- Include reply form module -->
<script src="/js/reply-form.js"></script>
