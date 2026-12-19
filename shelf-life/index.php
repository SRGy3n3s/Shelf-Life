<?php
require_once __DIR__ . '/db.php';
requireLogin(); // Kick out anyone not logged in

$userId = $_SESSION['user_id'];

// --- 1. HANDLE GET FILTER PARAMETERS ---
$categoryFilter = $_GET['category'] ?? '';
$statusFilter   = $_GET['status'] ?? '';
$formatFilter   = $_GET['format'] ?? '';
$viewMode       = $_GET['view'] ?? 'collection'; // 'collection' or 'wishlist'

// Build dynamic SQL query safely using prepared statements
$sql = "SELECT * FROM media_items WHERE user_id = ? AND is_wishlist = ?";
$params = [$userId, ($viewMode === 'wishlist' ? 1 : 0)];

if (!empty($categoryFilter)) {
    $sql .= " AND category = ?";
    $params[] = $categoryFilter;
}
if (!empty($statusFilter)) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}
if (!empty($formatFilter)) {
    $sql .= " AND format = ?";
    $params[] = $formatFilter;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// --- 2. STRETCH GOAL: COLLECTION STATISTICS ---
$statStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_owned,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as total_completed,
        ROUND(AVG(rating), 1) as avg_rating
    FROM media_items 
    WHERE user_id = ? AND is_wishlist = 0
");
$statStmt->execute([$userId]);
$stats = $statStmt->fetch();

$totalOwned     = $stats['total_owned'] ?? 0;
$totalCompleted = $stats['total_completed'] ?? 0;
$completionPct  = $totalOwned > 0 ? round(($totalCompleted / $totalOwned) * 100) : 0;
$avgRating      = $stats['avg_rating'] ?? 'N/A';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Shelf Life</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Top Navigation Bar -->
    <header class="navbar">
        <div class="nav-brand">Shelf Life</div>
        <div class="nav-user">
            <span>Hello, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
            <a href="logout.php" class="btn btn-outline">Logout</a>
        </div>
    </header>

    <main class="container">
        <!-- Quick Stats Banner (Stretch Goal) -->
        <section class="stats-bar">
            <div class="stat-box">
                <span class="stat-value"><?= $totalOwned ?></span>
                <span class="stat-label">Items Owned</span>
            </div>
            <div class="stat-box">
                <span class="stat-value"><?= $completionPct ?>%</span>
                <span class="stat-label">Completed</span>
            </div>
            <div class="stat-box">
                <span class="stat-value"><?= $avgRating ?> ★</span>
                <span class="stat-label">Avg Rating</span>
            </div>
        </section>

        <!-- Action Bar & View Toggle -->
        <div class="toolbar">
            <div class="view-tabs">
                <a href="index.php?view=collection" class="tab <?= $viewMode === 'collection' ? 'active' : '' ?>">My Collection</a>
                <a href="index.php?view=wishlist" class="tab <?= $viewMode === 'wishlist' ? 'active' : '' ?>">Wishlist</a>
            </div>
            <a href="add_item.php" class="btn btn-primary">+ Add Media</a>
        </div>

        <!-- Server-Side GET Filter & Client-Side JS Search -->
        <section class="filter-bar">
            <form method="GET" action="index.php" class="filter-form">
                <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
                
                <!-- Instant JS Search Input -->
                <input type="text" id="liveSearch" placeholder="Instant search by title..." class="search-input">

                <select name="category" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php foreach (['Book', 'Movie', 'Video Game', 'Board Game'] as $cat): ?>
                        <option value="<?= $cat ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                    <?php endforeach; ?>
                </select>

                <select name="status" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <?php foreach (['Unplayed', 'In Progress', 'Completed'] as $stat): ?>
                        <option value="<?= $stat ?>" <?= $statusFilter === $stat ? 'selected' : '' ?>><?= $stat ?></option>
                    <?php endforeach; ?>
                </select>

                <select name="format" onchange="this.form.submit()">
                    <option value="">All Formats</option>
                    <?php foreach (['Physical', 'Digital'] as $fmt): ?>
                        <option value="<?= $fmt ?>" <?= $formatFilter === $fmt ? 'selected' : '' ?>><?= $fmt ?></option>
                    <?php endforeach; ?>
                </select>

                <?php if ($categoryFilter || $statusFilter || $formatFilter): ?>
                    <a href="index.php?view=<?= htmlspecialchars($viewMode) ?>" class="btn btn-text">Reset</a>
                <?php endif; ?>
            </form>
        </section>

        <!-- Media Card Grid -->
        <?php if (empty($items)): ?>
            <div class="empty-state">
                <p>No items found in this view. Click <strong>+ Add Media</strong> to get started!</p>
            </div>
        <?php else: ?>
            <div class="media-grid" id="mediaGrid">
                <?php foreach ($items as $item): ?>
                    <article class="media-card" data-title="<?= strtolower(htmlspecialchars($item['title'])) ?>">
                        <div class="card-header">
                            <span class="badge category"><?= htmlspecialchars($item['category']) ?></span>
                            <span class="badge format"><?= htmlspecialchars($item['format']) ?></span>
                        </div>

                        <?php if (!empty($item['image_path'])): ?>
                            <img src="uploads/<?= htmlspecialchars(basename($item['image_path'])) ?>"
                                 alt="<?= htmlspecialchars($item['title']) ?>"
                                 class="card-cover-img">
                        <?php endif; ?>
                        
                        <h3 class="card-title"><?= htmlspecialchars($item['title']) ?></h3>
                        
                        <div class="card-meta">
                            <span class="status-pill status-<?= strtolower(str_replace(' ', '-', $item['status'])) ?>">
                                <?= htmlspecialchars($item['status']) ?>
                            </span>
                            <span class="rating">
                                <?= $item['rating'] ? str_repeat('★', $item['rating']) . str_repeat('☆', 5 - $item['rating']) : 'Unrated' ?>
                            </span>
                        </div>

                        <!-- Stretch Goal: Lending Indicator -->
                        <?php if (!empty($item['borrower_name'])): ?>
                            <div class="lent-notice">
                                Lent to <strong><?= htmlspecialchars($item['borrower_name']) ?></strong>
                                <?= $item['date_lent'] ? ' on ' . htmlspecialchars($item['date_lent']) : '' ?>
                            </div>
                        <?php endif; ?>

                        <div class="card-actions">
                            <a href="edit_item.php?id=<?= $item['id'] ?>" class="btn btn-sm">Edit</a>
                            <!-- Delete uses a POST form with JS confirmation for security -->
                            <form method="POST" action="delete_item.php" class="inline-form delete-form">
                                <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script src="app.js"></script>
</body>
</html>