<?php
require_once 'db.php';
require_once 'auth.php';
check_auth();

$message = '';

// --- HANDLE MANUAL PRODUCT SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $specs = trim($_POST['specs']);
    $stock = intval($_POST['stock']);
    $threshold = intval($_POST['threshold'] ?? 3);

    if (!empty($brand) && !empty($model)) {
        $stmt = $pdo->prepare("INSERT INTO products (brand, model, specs, buying_price, selling_price, stock, low_stock_threshold) VALUES (?, ?, ?, 0.00, 0.00, ?, ?)");
        $stmt->execute([$brand, $model, $specs, $stock, $threshold]);
        $message = "<div class='alert alert-success'>🎉 Success! Item registered inside warehouse vault.</div>";
    }
}

// --- HANDLE SPREADSHEET IMPORT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_excel'])) {
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] == UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['excel_file']['tmp_name'];
        $fileName = $_FILES['excel_file']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($fileExtension === 'csv') {
            if (($handle = fopen($fileTmpPath, "r")) !== FALSE) {
                fgetcsv($handle, 1000, ","); // Skip header row
                $inserted_count = 0;
                $pdo->beginTransaction();

                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    $brand         = trim($data[0]);
                    $model         = trim($data[1]);
                    $specs         = trim($data[2]);
                    $stock         = intval($data[3]);
                    $threshold     = isset($data[4]) ? intval($data[4]) : 3;

                    if (!empty($brand) && !empty($model)) {
                        $stmt = $pdo->prepare("INSERT INTO products (brand, model, specs, buying_price, selling_price, stock, low_stock_threshold) VALUES (?, ?, ?, 0.00, 0.00, ?, ?)");
                        $stmt->execute([$brand, $model, $specs, $stock, $threshold]);
                        $inserted_count++;
                    }
                }
                $pdo->commit();
                fclose($handle);
                $message = "<div class='alert alert-success'>🚀 Sync Complete! Processed and added <strong>{$inserted_count}</strong> records natively.</div>";
            }
        } else {
            $message = "<div class='alert alert-danger'>❌ Format Mismatch. Please use standard saved Excel CSV files.</div>";
        }
    }
}

// --- METRIC AGGREGATIONS FOR EXECUTIVE CARDS ---
$total_skus = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn() ?? 0;
$total_stock_qty = $pdo->query("SELECT SUM(stock) FROM products")->fetchColumn() ?? 0;
$low_stock_alerts = $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= low_stock_threshold")->fetchColumn() ?? 0;


// --- PAGINATION ENGINE LOGIC CENTER ---
$limit = 5; // Enforce maximum of 5 rows per viewport page
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) { $page = 1; }

// Determine pagination calculation offset coordinates
$offset = ($page - 1) * $limit;

// Calculate total row allocations to see how many index pages are needed
$total_rows = $total_skus; 
$total_pages = ceil($total_rows / $limit);
if($total_pages < 1) { $total_pages = 1; }
if($page > $total_pages) { $page = $total_pages; $offset = ($page - 1) * $limit; }

// Fetch only the 5 specific product records allocated for the active page index 
$stmt = $pdo->prepare("SELECT * FROM products ORDER BY id DESC LIMIT ? OFFSET ?");
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="logo.png">
    <title>Stock Control Dashboard - Digital Axis</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .page-header-desc {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-top: 0.2rem;
        }
        .search-wrapper {
            display: flex;
            background: #fff;
            padding: 0.6rem 1rem;
            border-radius: 8px;
            border: 1px solid var(--border);
            margin-bottom: 1.5rem;
            align-items: center;
        }
        .search-input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 0.95rem;
            margin-left: 0.5rem;
        }
        .alert-success {
            background-color: #E8F5E9;
            color: var(--success);
            border: 1px solid #A5D6A7;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
        }
        .inventory-card-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        /* Pagination Component Styling Architecture */
        .pagination-container {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 1.5rem;
            gap: 0.4rem;
        }
        .page-link {
            display: inline-block;
            padding: 0.5rem 0.9rem;
            background: #fff;
            border: 1px solid var(--border);
            color: var(--text-main);
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .page-link:hover {
            background: var(--bg-main);
            border-color: var(--primary);
            color: var(--primary);
        }
        .page-link.active-page {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }
        .page-link.disabled-link {
            background: #ECEFF1;
            color: #B0BEC5;
            border-color: var(--border);
            cursor: not-allowed;
            pointer-events: none;
        }
    </style>
</head>
<body>
<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-header">DIGITAL AXIS </div>
        <ul class="sidebar-menu">
            <li class="sidebar-item"><a href="dashboard.php">🏠 Dashboard</a></li>
            <li class="sidebar-item active"><a href="products.php">📦 Stock</a></li>
            <li class="sidebar-item"><a href="sales.php">🛒 New Transaction</a></li>
            <li class="sidebar-item"><a href="expenses.php">💰 Expense Tracker</a></li>
            <li class="sidebar-item"><a href="reports.php">📊 Report</a></li>
            <li class="sidebar-item" style="margin-top:auto;"><a href="logout.php" style="color: #FF8A80;">🚪 Logout</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-navbar">
            <div>
                <div style="font-weight: 700; font-size: 1.3rem; color: var(--primary);">Asset & Inventory Hub</div>
                <div class="page-header-desc">Real-time tracking of hardware stock logistics, valuations, and intake flows.</div>
            </div>
            <div style="font-size: 0.95rem;">System Operator: <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></div>
        </header>

        <div class="view-container">
            <?php echo $message; ?>

            <section class="metrics-grid">
                <div class="metric-card" style="border-left: 5px solid var(--primary);">
                    <div class="metric-title">Number of Catalog</div>
                    <div class="metric-value"><?php echo $total_skus; ?> Models</div>
                </div>
                <div class="metric-card" style="border-left: 5px solid var(--accent);">
                    <div class="metric-title">Total Number of Laptops</div>
                    <div class="metric-value"><?php echo number_format($total_stock_qty); ?> Pieces</div>
                </div>
                <div class="metric-card" style="border-left: 5px solid <?php echo $low_stock_alerts > 0 ? 'var(--danger)' : 'var(--success)'; ?>;">
                    <div class="metric-title">Alert Number</div>
                    <div class="metric-value" style="color: <?php echo $low_stock_alerts > 0 ? 'var(--danger)' : 'var(--success)'; ?>;">
                        <?php echo $low_stock_alerts; ?> Pieces
                    </div>
                </div>
            </section>

            <div style="display: grid; grid-template-columns: 380px 1fr; gap: 2rem; align-items: start;">
                
                <div class="data-table-container" style="padding: 1.5rem;">
                    <div style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin-bottom: 1.2rem; padding-bottom: 0.5rem; border-bottom: 2px solid var(--border);">Single Product Registration</div>
                    <form action="products.php?page=1" method="POST">
                        <input type="hidden" name="add_product" value="1">
                        <div class="form-group">
                            <label class="form-label">Brand Manufacturer</label>
                            <input type="text" name="brand" class="form-control" placeholder="Lenovo, HP, Dell, Apple" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Model Name / Family Identifier</label>
                            <input type="text" name="model" class="form-control" placeholder="EliteBook 840, ThinkPad T14" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Hardware Specifications Summary</label>
                            <textarea name="specs" class="form-control" rows="4" placeholder="Core i7, 16GB DDR4, 512GB NVMe SSD" style="resize:none; font-family:inherit;" required></textarea>
                        </div>
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 0.8rem;">
                            <div class="form-group">
                                <label class="form-label">Initial Stock Count</label>
                                <input type="number" name="stock" class="form-control" value="10" min="0" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Safety Alert Limit</label>
                                <input type="number" name="threshold" class="form-control" value="3" min="1" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-accent" style="margin-top: 0.5rem;">Commit Item to Ledger</button>
                    </form>
                </div>

                <div>
                    <div class="data-table-container" style="padding: 1.5rem; margin-bottom: 1.5rem;">
                        <div class="inventory-card-title">
                            <div style="font-size: 1.15rem; font-weight: 700; color: var(--text-main);">Live Stock Catalog</div>
                            <div style="font-size: 0.85rem; color: var(--text-muted);">Showing active computers</div>
                        </div>

                        <div class="search-wrapper">
                            <span>🔍</span>
                            <input type="text" id="live_search" class="search-input" placeholder="Search active page layout contents natively...">
                        </div>

                        <table class="data-table" id="inventory_matrix_table">
                            <thead>
                                <tr>
                                    <th>Computer Description</th>
                                    <th style="text-align: center;">Number of pieces</th>
                                    <th style="text-align: center;">Status Flag</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($products)): ?>
                                    <tr><td colspan="3" style="text-align:center; color:var(--text-muted); padding:3rem;">Warehouse vault is empty.</td></tr>
                                <?php else: ?>
                                    <?php foreach($products as $p): ?>
                                    <tr class="product-row">
                                        <td class="searchable-cell">
                                            <strong style="font-size: 1rem; color: var(--primary);"><?php echo htmlspecialchars($p['brand'] . ' ' . $p['model']); ?></strong><br>
                                            <small style="color: var(--text-muted); font-size: 0.8rem;"><?php echo htmlspecialchars($p['specs']); ?></small>
                                        </td>
                                        <td style="text-align: center; font-weight: 700;"><?php echo $p['stock']; ?> <span style="font-size:0.75rem; font-weight:400; color:var(--text-muted);">pcs</span></td>
                                        <td style="text-align: center;">
                                            <?php if($p['stock'] <= $p['low_stock_threshold']): ?>
                                                <span class="badge badge-danger" style="display:inline-block; width:85px; text-align:center;">CRITICAL</span>
                                            <?php else: ?>
                                                <span class="badge badge-success" style="display:inline-block; width:85px; text-align:center;">STABLE</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <?php if ($total_pages > 1): ?>
                        <div class="pagination-container">
                            <a href="products.php?page=<?php echo ($page - 1); ?>" class="page-link <?php echo ($page <= 1) ? 'disabled-link' : ''; ?>">« Prev</a>

                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="products.php?page=<?php echo $i; ?>" class="page-link <?php echo ($page == $i) ? 'active-page' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>

                            <a href="products.php?page=<?php echo ($page + 1); ?>" class="page-link <?php echo ($page >= $total_pages) ? 'disabled-link' : ''; ?>">Next »</a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="data-table-container" style="padding: 1.5rem; border-top: 4px solid var(--primary);">
                        <div style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin-bottom: 0.5rem;">Bulk Excel/CSV Import Engine</div>
                        <div style="margin-bottom: 1.2rem; line-height: 1.4; font-size: 0.85rem; color: var(--text-muted);">
                            Batch parse large inventory volumes directly. Upload template layout structure: <strong>Brand, Model, Specs, Stock, Low Limit.</strong>
                        </div>
                        <form action="products.php?page=1" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="import_excel" value="1">
                            <div class="form-group" style="display: flex; gap: 1rem; align-items: center; margin-bottom: 0;">
                                <div style="flex: 1;">
                                    <input type="file" name="excel_file" class="form-control" accept=".csv" required>
                                </div>
                                <button type="submit" class="btn" style="background-color: var(--primary); width: auto; white-space: nowrap; padding: 0.75rem 2rem;">Execute Batch Upload</button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </main>
</div>

<script>
// Live Search Filtering Box Helper (Filters row items on the active page context)
document.getElementById('live_search').addEventListener('keyup', function() {
    var searchToken = this.value.toLowerCase();
    var rows = document.querySelectorAll('#inventory_matrix_table .product-row');
    
    rows.forEach(function(row) {
        var textValue = row.querySelector('.searchable-cell').textContent.toLowerCase();
        if(textValue.indexOf(searchToken) > -1) {
            row.style.display = ""; 
        } else {
            row.style.display = "none"; 
        }
    });
});
</script>
</body>
</html>