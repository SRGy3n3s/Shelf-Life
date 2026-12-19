<?php
require_once __DIR__ . '/db.php';
requireLogin();

// Only allow POST requests for deletion to prevent accidental link-based deletes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $stmt = $pdo->prepare("DELETE FROM media_items WHERE id = ? AND user_id = ?");
    $stmt->execute([$_POST['id'], $_SESSION['user_id']]);
}

header("Location: index.php");
exit;
?>