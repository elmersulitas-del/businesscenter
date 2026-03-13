<?php
if (!isset($user)) {
    $user = current_user();
}
?>
<div class="topbar">
    <h1>Business Center Head Dashboard</h1>
    <div>
        <?php echo htmlspecialchars($user['full_name']); ?> |
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</div>