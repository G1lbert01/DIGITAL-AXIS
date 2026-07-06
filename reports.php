<?php
require_once 'db.php';
require_once 'auth.php';
check_auth();

// Default filter values
$filter_type = $_GET['filter_type'] ?? 'this_month';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Determine date boundary constraints based on filter type selection
switch ($filter_type) {
    case 'today':
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
        break;
    case 'this_week':
        $start_date = date('Y-m-d', strtotime('monday this week'));
        $end_date = date('Y-m-d', strtotime('sunday this week'));
        break;
    case 'this_month':
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        break;
    case 'this_year':
        $start_date = date('Y-01-01');
        $end_date = date('Y-12-31');
        break;
    case 'custom':
        // Keep user inputted date ranges
        break;
}

// 1. Fetch Aggregated Sales Volume and Gross Revenues for the period
$sales_query = $pdo->prepare("
    SELECT s.*, p.brand, p.model, (s.quantity * s.selling_price) as row_total, u.name as seller 
    FROM sales s 
    JOIN products p ON s.product_id = p.id 
    JOIN users u ON s.sold_by = u.id
    WHERE DATE(s.date_sold) BETWEEN ? AND ? 
    ORDER BY s.date_sold ASC
");
$sales_query->execute([$start_date, $end_date]);
$sales_records = $sales_query->fetchAll();

// 2. Fetch Aggregated Operating Overhead Costs for the period
$expense_query = $pdo->prepare("
    SELECT * FROM expenses 
    WHERE date_incurred BETWEEN ? AND ? 
    ORDER BY date_incurred ASC
");
$expense_query->execute([$start_date, $end_date]);
$expense_records = $expense_query->fetchAll();

// 3. Compute Financial Totals
$total_revenue = 0;
foreach ($sales_records as $sr) {
    $total_revenue += $sr['row_total'];
}

$total_expenses = 0;
foreach ($expense_records as $er) {
    $total_expenses += $er['amount'];
}

$net_profit = $total_revenue - $total_expenses;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="logo.png">
    <title>Reports - Digital Axis</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Interactive Print Styles to create immediate clean PDF/Paper formatting */
        @media print {
            body { background: #fff; color: #000; }
            .sidebar, .top-navbar, .filter-box, .no-print { display: none !important; }
            .main-content { width: 100%; margin: 0; padding: 0; }
            .view-container { padding: 0; }
            .data-table-container { box-shadow: none; border: none; padding: 0; margin-bottom: 30px; }
            .data-table th { background-color: #eee !important; color: #000 !important; border: 1px solid #ccc; }
            .data-table td { border: 1px solid #ccc; }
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
  .page-header-desc {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-top: 0.2rem;
        }
        /* Search Component Layout Constraints */
        .search-form-wrapper {
            width: 100%;
            margin-bottom: 1.5rem;
        }
        .search-wrapper {
            display: flex;
            background: #fff;
            padding: 0.6rem 1rem;
            border-radius: 8px;
            border: 1px solid var(--border);
            align-items: center;
        }
        .search-input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 0.95rem;
            margin-left: 0.5rem;
            background: transparent;
        }
        .search-clear-btn {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: bold;
            margin-left: 0.5rem;
        }
        .search-clear-btn:hover {
            color: var(--danger);
        }
        .inventory-card-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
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
        <header class="top-navbar no-print">
            <div style="font-weight: 600; font-size: 1.1rem;">Financial Statement Engine</div>
            <button onclick="window.print();" class="btn btn-accent" style="width: auto; padding: 0.5rem 1.5rem;">🖨️ Export / Print Report</button>
        </header>

        <div class="view-container">
            <div class="data-table-container filter-box no-print" style="margin-bottom: 1.5rem;">
                <div class="table-title" style="font-size: 1rem; margin-bottom: 0.8rem;">Filter Statement Boundaries</div>
                <form action="reports.php" method="GET" style="display: flex; gap: 1rem; align-items: flex-end;">
                    <div class="form-group" style="margin:0; flex: 1;">
                        <label class="form-label">Pre-set Ranges</label>
                        <select name="filter_type" class="form-control" onchange="if(this.value !== 'custom') this.form.submit();">
                            <option value="today" <?php if($filter_type=='today') echo 'selected'; ?>>Today</option>
                            <option value="this_week" <?php if($filter_type=='this_week') echo 'selected'; ?>>This Week</option>
                            <option value="this_month" <?php if($filter_type=='this_month') echo 'selected'; ?>>This Month</option>
                            <option value="this_year" <?php if($filter_type=='this_year') echo 'selected'; ?>>This Year</option>
                            <option value="custom" <?php if($filter_type=='custom') echo 'selected'; ?>>-- Custom Date Window --</option>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin:0; flex: 1;">
                        <label class="form-label">Start Boundary</label>
                        <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                    </div>
                    <div class="form-group" style="margin:0; flex: 1;">
                        <label class="form-label">End Boundary</label>
                        <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                    </div>
                    <button type="submit" class="btn" style="width: auto; padding: 0.75rem 1.5rem; height: 42px;">Apply Filter</button>
                </form>
            </div>

            <div id="print-sheet">
                <div style="text-align: center; margin-bottom: 2rem;">
                    <h2 style="color: var(--primary); font-weight: 700; letter-spacing: 1px;">DIGITAL AXIS SMART REPORT STATEMENT</h2>
                    <p style="color: var(--text-muted); font-size: 0.95rem; margin-top: 0.3rem;">
                        Statement Period Boundaries: <strong><?php echo date('d M Y', strtotime($start_date)); ?></strong> to <strong><?php echo date('d M Y', strtotime($end_date)); ?></strong>
                    </p>
                </div>

                <section class="metrics-grid" style="margin-bottom: 2rem;">
                    <div class="metric-card" style="border-left-color: var(--primary);">
                        <div class="metric-title">Gross Retail Income</div>
                        <div class="metric-value"><?php echo number_format($total_revenue); ?> RWF</div>
                    </div>
                    <div class="metric-card" style="border-left-color: var(--danger);">
                        <div class="metric-title">Operating Costs</div>
                        <div class="metric-value"><?php echo number_format($total_expenses); ?> RWF</div>
                    </div>
                    <div class="metric-card" style="border-left-color: <?php echo ($net_profit >= 0) ? 'var(--success)' : 'var(--danger)'; ?>;">
                        <div class="metric-title">Net Financial Position</div>
                        <div class="metric-value"><?php echo number_format($net_profit); ?> RWF</div>
                    </div>
                </section>
                <div class="search-form-wrapper" style="margin-bottom: 1.5rem;">
                    <div class="search-wrapper">
                     <span>🔍</span>
                        <!-- Added id="live_search" -->
                     <input type="text" id="live_search" class="search-input" placeholder="Live filter report strictly by machine specifications (e.g., 16GB, NVMe)...">
                    </div>
                </div>
                <div class="data-table-container">
                    <div class="table-title">Product Sales Performance Matrix</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date/Time</th>
                                <th>Item Specification</th>
                                <th>Units</th>
                                <th>Unit Price</th>
                                <th>Line Total</th>
                                <th>Handled By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($sales_records)): ?>
                                <tr><td colspan="6" style="text-align:center; color:var(--text-muted);">No sales recorded within this date range.</td></tr>
                            <?php else: ?>
                                <?php foreach($sales_records as $sale): ?>
                                <tr>
                                    <td><?php echo date('Y-m-d H:i', strtotime($sale['date_sold'])); ?></td>
                                    <td><strong><?php echo htmlspecialchars($sale['brand'] . ' ' . $sale['model']); ?></strong></td>
                                    <td><?php echo $sale['quantity']; ?> u</td>
                                    <td><?php echo number_format($sale['selling_price'],); ?> RWF</td>
                                    <td><strong><?php echo number_format($sale['row_total']); ?> RWF</strong></td>
                                    <td><?php echo htmlspecialchars($sale['seller']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="data-table-container">
                    <div class="table-title">Money Goes Out And Their Useful</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Cost Center Category</th>
                                <th>Specific Task</th>
                                <th>Value Withdrawn</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($expense_records)): ?>
                                <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">No operational overhead expenses declared within this date range.</td></tr>
                            <?php else: ?>
                                <?php foreach($expense_records as $exp): ?>
                                <tr>
                                    <td><?php echo date('Y-m-d', strtotime($exp['date_incurred'])); ?></td>
                                    <td style="color: var(--danger); font-weight: 600;"><?php echo htmlspecialchars($exp['category']); ?></td>
                                    <td><?php echo htmlspecialchars($exp['description'] ?: 'No memo entries provided.'); ?></td>
                                    <td style="color: var(--danger); font-weight: 600;">-<?php echo number_format($exp['amount']); ?> RWF</td>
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
<script>
<script>
// Live Search Filtering Box Helper (Filters row items on the active page context)
document.getElementById('live_search').addEventListener('keyup', function() {
    var searchToken = this.value.toLowerCase();
    var rows = document.querySelectorAll('#inventory_matrix_table .product-row');
    
    rows.forEach(function(row) {
        // This query selector now fetches only the specifications text line
        var textValue = row.querySelector('.searchable-cell').textContent.toLowerCase();
        if(textValue.indexOf(searchToken) > -1) {
            row.style.display = ""; 
        } else {
            row.style.display = "none"; 
        }
    });
});
</script>
</script>
</body>
</html>