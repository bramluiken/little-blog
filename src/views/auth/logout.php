<?php
$pageTitle = 'Logged Out';
?>

<div class="logout-page">
    <h2>Logged Out</h2>
    <p>You have been logged out successfully.</p>

    <p style="text-align: center; margin-top: 2rem;">
        <a href="/" class="btn btn-primary">Back to Home</a>
    </p>
</div>

<script>
// Clear device tokens from localStorage
localStorage.removeItem('admin_device_token');
localStorage.removeItem('guest_device_token');
</script>
