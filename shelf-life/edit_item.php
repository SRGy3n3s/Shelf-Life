<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/upload_helper.php';
requireLogin();

$userId = $_SESSION['user_id'];
$itemId = $_GET['id'] ?? $_POST['id'] ?? null;

if (!$itemId) {
    header("Location: index.php");
    exit;
}

// Fetch existing item AND verify it belongs to the logged-in user
$stmt = $pdo->prepare("SELECT * FROM media_items WHERE id = ? AND user_id = ?");
$stmt->execute([$itemId, $userId]);
$item = $stmt->fetch();

if (!$item) {
    die("Item not found or access denied.");
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $category    = $_POST['category'] ?? '';
    $format      = $_POST['format'] ?? '';
    $status      = $_POST['status'] ?? 'Unplayed';
    $rating      = !empty($_POST['rating']) ? (int)$_POST['rating'] : null;
    $isWishlist  = isset($_POST['is_wishlist']) ? 1 : 0;
    $borrower    = trim($_POST['borrower_name'] ?? '') ?: null;
    $dateLent    = !empty($_POST['date_lent']) ? $_POST['date_lent'] : null;
    $removeImage = isset($_POST['remove_image']);

    if (empty($title)) {
        $errors[] = "Title is required.";
    }

    $newImage = handleMediaImageUpload('cover_image', $errors);
    $finalImagePath = $item['image_path'] ?? null;

    if (empty($errors)) {
        if ($newImage !== null) {
            deleteMediaImage($item['image_path'] ?? null);
            $finalImagePath = $newImage;
        } elseif ($removeImage) {
            deleteMediaImage($item['image_path'] ?? null);
            $finalImagePath = null;
        }

        $updateStmt = $pdo->prepare("
            UPDATE media_items 
            SET title = ?, category = ?, format = ?, status = ?, rating = ?, image_path = ?, is_wishlist = ?, borrower_name = ?, date_lent = ?
            WHERE id = ? AND user_id = ?
        ");
        $updateStmt->execute([
            $title,
            $category,
            $format,
            $status,
            $rating,
            $finalImagePath,
            $isWishlist,
            $borrower,
            $dateLent,
            $itemId,
            $userId
        ]);

        header("Location: index.php" . ($isWishlist ? "?view=wishlist" : ""));
        exit;
    }

    deleteMediaImage($newImage);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Media - Shelf Life</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <div class="nav-brand"><a href="index.php">Shelf Life</a></div>
    </header>

    <main class="container narrow">
        <h2>Edit Media Item</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert error">
                <?php foreach ($errors as $err): ?><p><?= htmlspecialchars($err) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="edit_item.php" enctype="multipart/form-data" class="card-form">
            <input type="hidden" name="id" value="<?= $item['id'] ?>">

            <div class="form-group">
                <label for="title">Title *</label>
                <input type="text" id="title" name="title" required value="<?= htmlspecialchars($item['title']) ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <?php foreach (['Book', 'Movie', 'Video Game', 'Board Game'] as $cat): ?>
                            <option value="<?= $cat ?>" <?= $item['category'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="format">Format</label>
                    <select id="format" name="format">
                        <?php foreach (['Physical', 'Digital'] as $fmt): ?>
                            <option value="<?= $fmt ?>" <?= $item['format'] === $fmt ? 'selected' : '' ?>><?= $fmt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="status">Completion Status</label>
                    <select id="status" name="status">
                        <?php foreach (['Unplayed', 'Unread', 'Read', 'Watched', "Unwatched", 'In Progress', 'Completed'] as $stat): ?>
                            <option value="<?= $stat ?>" <?= $item['status'] === $stat ? 'selected' : '' ?>><?= $stat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="rating">Rating</label>
                    <select id="rating" name="rating">
                        <option value="">Unrated</option>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>" <?= $item['rating'] == $i ? 'selected' : '' ?>><?= $i ?> Stars</option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <?php if (!empty($item['image_path'])): ?>
                <div class="form-group">
                    <label>Current Image</label>
                    <img src="uploads/<?= htmlspecialchars(basename($item['image_path'])) ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="edit-preview-img">
                    <label class="checkbox-group">
                        <input type="checkbox" name="remove_image" value="1"> Remove current image
                    </label>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="cover_image">Upload Image (Optional)</label>
                <input type="file" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/webp,image/gif">
            </div>

            <div class="form-group checkbox-group">
                <label>
                    <input type="checkbox" name="is_wishlist" value="1" <?= $item['is_wishlist'] ? 'checked' : '' ?>> On Wishlist
                </label>
            </div>

            <fieldset class="lending-box">
                <legend>Lending Tracker</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="borrower_name">Borrower Name</label>
                        <input type="text" id="borrower_name" name="borrower_name" value="<?= htmlspecialchars($item['borrower_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="date_lent">Date Lent</label>
                        <input type="date" id="date_lent" name="date_lent" value="<?= htmlspecialchars($item['date_lent'] ?? '') ?>">
                    </div>
                </div>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Update Item</button>
                <a href="index.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </main>
</body>
</html>