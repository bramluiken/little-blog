<?php
$pageTitle = 'Blurt by ' . $this->escape($blurt['canonical_name']);
?>

<div class="blurt-single">
    <a href="/" class="btn btn-secondary btn-small mb-1">&larr; Back to Feed</a>

    <?php $this->partial('blurt-card', [
        'blurt' => $blurt,
        'replies' => $replies ?? [],
        'replyCount' => $replyCount,
        'showToggle' => false,
        'isOwner' => $isOwner ?? false,
        'guest' => $guest ?? null,
        'guestToken' => $guestToken ?? ''
    ]); ?>
</div>

<!-- Include reply form module -->
<script src="/js/reply-form.js"></script>
