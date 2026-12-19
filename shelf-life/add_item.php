<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/upload_helper.php';
requireLogin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title      = trim($_POST['title'] ?? '');
    $category   = $_POST['category'] ?? '';
    $format     = $_POST['format'] ?? '';
    $status     = $_POST['status'] ?? 'Unplayed';
    $rating     = !empty($_POST['rating']) ? (int)$_POST['rating'] : null;
    $isWishlist = isset($_POST['is_wishlist']) ? 1 : 0;
    $borrower   = trim($_POST['borrower_name'] ?? '') ?: null;
    $dateLent   = !empty($_POST['date_lent']) ? $_POST['date_lent'] : null;

    // Server-side validation
    if (empty($title)) {
        $errors[] = "Title is required.";
    }
    if (!in_array($category, ['Book', 'Movie', 'Video Game', 'Board Game'])) {
        $errors[] = "Invalid category selected.";
    }

    $uploadedImage = handleMediaImageUpload('cover_image', $errors);

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO media_items (user_id, title, category, format, status, rating, image_path, is_wishlist, borrower_name, date_lent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $title,
            $category,
            $format,
            $status,
            $rating,
            $uploadedImage,
            $isWishlist,
            $borrower,
            $dateLent
        ]);

        header("Location: index.php" . ($isWishlist ? "?view=wishlist" : ""));
        exit;
    }

    // If form validation failed after uploading, remove the orphaned file
    deleteMediaImage($uploadedImage);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Media - Shelf Life</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="navbar">
        <div class="nav-brand"><a href="index.php">Shelf Life</a></div>
    </header>

    <main class="container narrow">
        <h2>Add New Media Item</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert error">
                <?php foreach ($errors as $err): ?><p><?= htmlspecialchars($err) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="add_item.php" enctype="multipart/form-data" class="card-form" id="mediaForm">
            <div class="form-group">
                <label for="title">Title *</label>
                <input type="text" id="title" name="title" required>
            </div>
            
            <div class="form-group">
                <label for="cover_image">Cover / Item Image (Optional)</label>
                <input type="file" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/webp,image/gif">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="Book">Book</option>
                        <option value="Movie">Movie</option>
                        <option value="Video Game">Video Game</option>
                        <option value="Board Game">Board Game</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="format">Format</label>
                    <select id="format" name="format">
                        <option value="Physical">Physical</option>
                        <option value="Digital">Digital</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="status">Completion Status</label>
                    <select id="status" name="status">
                        <option value="Unplayed">Unplayed</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="rating">Rating (1-5)</label>
                    <select id="rating" name="rating">
                        <option value="">Unrated</option>
                        <option value="5">5 - Masterpiece</option>
                        <option value="4">4 - Great</option>
                        <option value="3">3 - Good</option>
                        <option value="2">2 - Fair</option>
                        <option value="1">1 - Poor</option>
                    </select>
                </div>
            </div>

            <div class="form-group checkbox-group">
                <label>
                    <input type="checkbox" name="is_wishlist" value="1"> Add to Wishlist instead of Owned Collection
                </label>
            </div>

            <fieldset class="lending-box">
                <legend>Lending Tracker (Optional)</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="borrower_name">Borrower Name</label>
                        <input type="text" id="borrower_name" name="borrower_name" placeholder="e.g., Alex">
                    </div>
                    <div class="form-group">
                        <label for="date_lent">Date Lent</label>
                        <input type="date" id="date_lent" name="date_lent">
                    </div>
                </div>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Item</button>
                <a href="index.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </main>
    <script src="app.js"></script>
</body>
</html>