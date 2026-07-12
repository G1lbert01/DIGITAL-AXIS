<?php
require_once 'db.php';
require_once 'auth.php';
check_auth();

// --- DYNAMIC SCHEMA ADAPTER ENGINE ---
try {
    // 1. Detect Sales Quantity Column
    $sales_cols = $pdo->query("DESCRIBE sales")->fetchAll(PDO::FETCH_COLUMN);
    $qty_col = 'quantity_sold';
    if (in_array('quantity', $sales_cols)) { $qty_col = 'quantity'; }
    if (in_array('qty', $sales_cols)) { $qty_col = 'qty'; }

    // 2. Detect Inventory Price Column
    $prod_cols = $pdo->query("DESCRIBE products")->fetchAll(PDO::FETCH_COLUMN);
    $price_col = 'selling_price'; // Default fallback
    if (in_array('unit_price', $prod_cols)) { $price_col = 'unit_price'; }
    elseif (in_array('price', $prod_cols)) { $price_col = 'price'; }
    elseif (in_array('buying_price', $prod_cols)) { $price_col = 'buying_price'; }

} catch (Exception $e) {
    die("Database Schema Inspection Failed: " . $e->getMessage());
}

// --- METRICS CALCULATION ENGINE ---
$total_units = $pdo->query("SELECT SUM($qty_col) AS total FROM sales")->fetch()['total'] ?? 0;
$total_revenue = $pdo->query("SELECT SUM(amount_paid) AS total FROM sales")->fetch()['total'] ?? 0.00;
$laptop_stock = $pdo->query("SELECT SUM(stock) AS total FROM products")->fetch()['total'] ?? 0;
$accessory_stock = $pdo->query("SELECT SUM(stock) AS total FROM accessories")->fetch()['total'] ?? 0;

// Fetch Recent Transactions
$recent_sales = $pdo->query("SELECT * FROM sales ORDER BY date_sold DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="logo.png">
    <title>Dashboard - Digital Axis</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { 
            margin: 0;
            padding: 0; 
            background-color: #f8fafc; 
            font-family: 'Segoe UI', sans-serif; 
        }
        .app-layout { 
            display: flex; 
            min-height: 100vh; 
        }
        .sidebar { 
            width: 260px; 
            height: 100vh; 
            position: fixed; 
            top: 0; 
            left: 0; 
            background-color: #0b172a; 
        }
        .main-content { 
            margin-left: 260px; 
            flex: 1; 
            padding: 2rem; 
        }
        .sidebar-header { 
            padding: 1.25rem 1rem; 
            background-color: #070f1e; 
            text-align: center; 
        }
        .logo-text { 
            color: #ffffff; 
            font-weight: 800; 
            font-size: 1.1rem; 
            letter-spacing: 1px; 
        }
        
        /* LEFT STRIPE DESIGN ACCENT */
        .metrics-grid { 
            display: grid; 
            grid-template-columns: repeat(4, 1fr); 
            gap: 1.5rem; 
            margin-top: 1.5rem; 
        }
        .metric-card { 
            background: white; 
            border-radius: 8px; 
            padding: 1.2rem 1.5rem; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.02); 
            border: 1px solid #e2e8f0;
            border-left-width: 5px; 
            display: flex; 
            flex-direction: column; 
            justify-content: center;
        }
        .blue-stripe { 
            border-left-color: #0256cc; 
        }
        .orange-stripe { 
            border-left-color: #ff9800; 
        }
        .red-stripe { 
            border-left-color: #d32f2f; 
        }
        .green-stripe { 
            border-left-color: #2e7d32; 
        }

        .metric-title { 
            font-size: 0.8rem; 
            color: #748293; 
            font-weight: 700; 
            text-transform: uppercase; 
            margin-bottom: 0.4rem; 
        }
        .metric-value { 
            font-size: 1.7rem; 
            font-weight: 700; 
            color: #1e293b; 
        }
        
        .data-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 1rem; 
            background: white; 
            border-radius: 8px; 
            overflow: hidden; 
            border: 1px solid #e2e8f0; 
        }
        .data-table th, .data-table td { 
            padding: 0.85rem 1rem; 
            text-align: left; 
            border-bottom: 1px solid #e2e8f0; 
            font-size: 0.9rem; 
        }
        .data-table th { 
            background: #f8fafc; 
            color: #475569; 
            font-weight: 600; 
        }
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
</head>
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
            <li class="sidebar-item"><a href="accessories.php">🔌 Accessories Vault</a></li>
            <li class="sidebar-item"><a href="expenses.php">💰 Expense Tracker</a></li>
            <li class="sidebar-item"><a href="reports.php">📊 Report</a></li>
            <li class="sidebar-item" style="margin-top:auto;"><a href="logout.php" style="color: #FF8A80;">🚪 Logout</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header style="border-bottom: 1px solid #e2e8f0; padding-bottom: 1rem;">
            <div style="font-weight: 700; font-size: 1.3rem; color: #0b172a;">Management Dashboard Overview</div>
        </header>

        <div class="metrics-grid">
            <div class="metric-card blue-stripe">
                <div class="metric-title">Daily Cash Received</div>
                <div class="metric-value"><?php echo number_format($total_revenue, 0); ?> RWF</div>
            </div>
            <div class="metric-card orange-stripe">
                <div class="metric-title">Total Units Cleared</div>
                <div class="metric-value"><?php echo $total_units; ?> Pieces</div>
            </div>
            <div class="metric-card green-stripe">
                <div class="metric-title">Computers in Stock</div>
                <div class="metric-value"><?php echo $laptop_stock; ?> Pieces</div>
            </div>
            <div class="metric-card red-stripe">
                <div class="metric-title">Accessories in Stock</div>
                <div class="metric-value"><?php echo $accessory_stock; ?> Pieces</div>
            </div>
        </div>

        <div style="margin-top: 2.5rem; background: white; padding: 1.5rem; border-radius: 12px; border: 1px solid #e2e8f0;">
            <div style="font-weight: 700; font-size: 1.1rem; color: #1e293b; margin-bottom: 1rem;">Recent Transactions Journal Feed</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Consumer Context</th>
                        <th>Category Type</th>
                        <th>Volume Sold</th>
                        <th>Settlement Route</th>
                        <th>Collected Inflows</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_sales)): ?>
                        <tr><td colspan="6" style="text-align: center; color: #94a3b8;">No recent items cleared today.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent_sales as $sale): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($sale['date_sold']); ?></td>
                                <td><?php echo htmlspecialchars($sale['customer_name']); ?></td>
                                <td>
                                    <span style="padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight:700; background: <?php echo $sale['item_type'] === 'accessory' ? '#e0f2fe; color: #0369a1;' : '#f0fdf4; color: #166534;'; ?>">
                                        <?php echo strtoupper($sale['item_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($sale[$qty_col]); ?></td>
                                <td>💳 <?php echo htmlspecialchars($sale['payment_method']); ?></td>
                                <td style="font-weight: 700; color: #0f172a;"><?php echo number_format($sale['amount_paid'], 0); ?> RWF</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
