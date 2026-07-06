<?php
// --- CAPTURE SEARCH QUERY PARAMETER ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// --- FETCH REPORT DATA SHEET WITH DYNAMIC FILTERING ---
if (!empty($search)) {
    // If user is searching, crawl the database for matches across brand, model, or specs
    $stmt = $pdo->prepare("SELECT * FROM products WHERE brand LIKE ? OR model LIKE ? OR specs LIKE ? ORDER BY id DESC");
    $stmt->execute(["%$search%", "%$search%", "%search%"]);
    $products = $stmt->fetchAll();
} else {
    // Default system state: Pull all active catalog inventories natively
    $products = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();
}
?>
<form action="reports.php" method="GET" class="search-form-wrapper">
                    <div class="search-wrapper">
                        <span>🔍</span>
                        <input type="text" name="search" class="search-input" value="<?php echo htmlspecialchars($search); ?>" placeholder="Filter audit parameters by hardware brand name, model, or blueprint specifications...">
                        <?php if(!empty($search)): ?>
                            <a href="reports.php" class="search-clear-btn">❌ Clear Filter</a>
                        <?php endif; ?>
                    </div>
                </form>