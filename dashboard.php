<?php
require_once 'db.php';
require_once 'auth.php';
check_auth();

// Fetch live metrics using native SQL Aggregations
$today = date('Y-m-d');

$salesStmt = $pdo->prepare("SELECT SUM(quantity * selling_price) as total FROM sales WHERE DATE(date_sold) = ?");
$salesStmt->execute([$today]);
$todaySales = $salesStmt->fetch()['total'] ?? 0;

$stockStmt = $pdo->query("SELECT COUNT(*) as low_count FROM products WHERE stock <= low_stock_threshold");
$lowStockCount = $stockStmt->fetch()['low_count'] ?? 0;

$productStmt = $pdo->query("SELECT COUNT(*) as total_count FROM products");
$totalProducts = $productStmt->fetch()['total_count'] ?? 0;

$expenseStmt = $pdo->query("SELECT SUM(amount) as total FROM expenses WHERE MONTH(date_incurred) = MONTH(CURRENT_DATE()) AND YEAR(date_incurred) = YEAR(CURRENT_DATE())");
$monthlyExpenses = $expenseStmt->fetch()['total'] ?? 0;

// Fetch Recent Sales Activity
$recentSales = $pdo->query("SELECT s.*, p.brand, p.model FROM sales s JOIN products p ON s.product_id = p.id ORDER BY s.date_sold DESC LIMIT 5")->fetchAll();

// Fetch Low Stock Warning list
$lowStockItems = $pdo->query("SELECT brand, model, stock, low_stock_threshold FROM products WHERE stock <= low_stock_threshold ORDER BY stock ASC LIMIT 5")->fetchAll();
$total_stock_qty = $pdo->query("SELECT SUM(stock) FROM products")->fetchColumn() ?? 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="logo.png">
    <title>Dashboard - Digital Axis</title>
    <link rel="stylesheet" href="style.css">
</head>
<style>
    /* --- DIGITAL AXIS INTEGRATED LOGO BRANDING STYLE MODULE --- */
.sidebar-header {
    padding: 1.25rem 1rem !important;
    background-color: #0b172a; /* Slightly darker midnight blue tint for branding accent contrast */
    border-bottom: 2px solid var(--accent) !important; /* Highlights sidebar logo with your corporate orange theme color */
}

.sidebar-logo {
    height: 65px; /* Standard professional height for an executive ERP system navigation bar */
    width: auto;  /* Maintains aspect-ratio properties preventing compressed rendering */
    object-fit: contain;
    filter: drop-shadow(0px 2px 4px rgba(0, 0, 0, 0.2)); /* Gives the logo a sharp lift from the dark background layout */
}

.logo-text {
    font-size: 1.15rem;
    font-weight: 800;
    letter-spacing: 1px;
    color: #FF9800;
    transition: color 0.2s ease;
}

.sidebar-header a:hover .logo-text {
    color: var(--accent); /* Smoothly transitions your company text name to orange when hovered over */
}

/* Quick modification for the standalone auth login card wrapper */
.auth-card {
    position: relative;
    overflow: hidden;
}

/* Optional: Adds a subtle background brand identifier watermark inside your metric workspace views */
.view-container::before {
    content: '';
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 120px;
    height: 40px;
    background: url('../images/logo.png') no-repeat center center;
    background-size: contain;
    opacity: 0.03; /* Extremely faint watermark to avoid visual distractions while looking at stock sheets */
    pointer-events: none;
    z-index: 0;
}
</style>
<body>

<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-header">
        <a href="dashboard.php" style="text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 10px;">
        <img src="logo.png" alt="Digital Axis Logo" class="sidebar-logo">
        <span class="logo-text">DIGITAL AXIS</span>
    </a>
        <ul class="sidebar-menu">
            <li class="sidebar-item active"><a href="dashboard.php">🏠 Dashboard</a></li>
            <li class="sidebar-item"><a href="products.php">📦 Stock</a></li>
            <li class="sidebar-item"><a href="sales.php">🛒 New Transaction</a></li>
            <li class="sidebar-item"><a href="expenses.php">💰 Expense Tracker</a></li>
            <li class="sidebar-item"><a href="reports.php">📊 Report</a></li>
            <li class="sidebar-item" style="margin-top:auto;"><a href="logout.php" style="color: #FF8A80;">🚪 Logout</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-navbar">
            <div style="font-weight: 600; font-size: 1.1rem;">Operational Overview Matrix</div>
            <div style="font-size: 0.95rem; color: var(--text-muted);">
                Welcome back, <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong> (<?php echo htmlspecialchars($_SESSION['user_role']); ?>)
            </div>
        </header>

        <div class="view-container">
            <section class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-title">Sales Generated Today</div>
                    <div class="metric-value"><?php echo number_format($todaySales); ?>RWF</div>
                </div>
                <div class="metric-card success">
                    <div class="metric-title">Number of Brands</div>
                    <div class="metric-value"><?php echo $totalProducts; ?> Models</div>
                </div>
                <div class="metric-card" style="border-left: 5px solid var(--accent);">
                    <div class="metric-title">Total Number of Laptops</div>
                    <div class="metric-value"><?php echo number_format($total_stock_qty); ?> Pieces</div>
                </div>
            </section>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
                <div class="data-table-container">
                    <div class="table-title">Recent Warehouse Transactions Log</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Equipment Detail</th>
                                <th>Quantity</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($recentSales)): ?>
                                <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">No transactions completed today.</td></tr>
                            <?php else: ?>
                                <?php foreach($recentSales as $sale): ?>
                                <tr>
                                    <td><?php echo date('H:i A', strtotime($sale['date_sold'])); ?></td>
                                    <td><?php echo htmlspecialchars($sale['brand'] . ' ' . $sale['model']); ?></td>
                                    <td><?php echo $sale['quantity']; ?> u</td>
                                    <td><strong><?php echo number_format($sale['quantity'] * $sale['selling_price']); ?> RWF</strong></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="data-table-container">
                    <div class="table-title" style="color: var(--danger);">Depleted Inventory Watch</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Model Asset</th>
                                <th>Stock Available</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($lowStockItems)): ?>
                                <tr><td colspan="2" style="text-align:center; color:var(--success); font-weight:600;">✓ Inventory levels robust.</td></tr>
                            <?php else: ?>
                                <?php foreach($lowStockItems as $item): ?>
                                <tr>
                                    <td style="font-size: 0.9rem;"><?php echo htmlspecialchars($item['brand'] . ' ' . $item['model']); ?></td>
                                    <td><span class="badge badge-danger"><?php echo $item['stock']; ?> remaining</span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>