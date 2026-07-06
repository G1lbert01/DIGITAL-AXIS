<?php
require_once 'db.php';
require_once 'auth.php';
check_auth();

$notify = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_expense'])) {
    $category = trim($_POST['category']);
    $amount = floatval($_POST['amount']);
    $desc = trim($_POST['description']);
    $date = $_POST['date_incurred'];

    // Enforce business rule: compare timestamps
    $today_timestamp = strtotime(date('Y-m-d'));
    $expense_timestamp = strtotime($date);

    if (!empty($category) && $amount > 0 && !empty($date)) {
        
        if ($expense_timestamp > $today_timestamp) {
            $notify = "<div class='alert alert-danger'>❌ Error: Expenses cannot be recorded for future dates. Only previous days or the current day are allowed.</div>";
        } else {
            $stmt = $pdo->prepare("INSERT INTO expenses (category, amount, description, date_incurred) VALUES (?, ?, ?, ?)");
            $stmt->execute([$category, $amount, $desc, $date]);
            $notify = "<div class='alert badge-success' style='padding:1rem; margin-bottom:1rem;'>✓ Expense record committed cleanly.</div>";
        }
        
    } else {
        $notify = "<div class='alert alert-danger'>❌ Error: Please fill in all required fields.</div>";
    }
}

$all_expenses = $pdo->query("SELECT * FROM expenses ORDER BY date_incurred DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Expenses - Digital Axis</title>
    <link rel="icon" type="image/png" href="logo.png">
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
            <div style="font-weight: 600; font-size: 1.1rem;">Operating Expenses & Ledger Adjustments</div>
            <div style="font-size: 0.95rem; color: var(--text-muted);">Admin Terminal</div>
        </header>

        <div class="view-container">
            <?php echo $notify; ?>

            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem;">
                <div class="data-table-container">
                    <div class="table-title">Record Operating Cost</div>
                    <form action="expenses.php" method="POST">
                        <input type="hidden" name="log_expense" value="1">
                        
                        <div class="form-group">
                            <label class="form-label">Expense Class Classification</label>
                            <select name="category" class="form-control" style="height:42px;" required>
                                <option value="Rent">Office / Store Rent</option>
                                <option value="Utilities">Utilities (Electricity/Water/Internet)</option>
                                <option value="Marketing">Marketing & Ad Placement</option>
                                <option value="Salaries">Employee Pay Outlays</option>
                                <option value="Logistics">Logistics & Freight Shipping</option>
                                <option value="Other">Miscellaneous Fees</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Amount Expended (RWF)</label>
                            <input type="number" step="0.01" name="amount" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Billing Date</label>
                            <input type="date" name="date_incurred" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Reference Note / Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Vendor invoicing IDs or payment notes..." style="resize:none; font-family:inherit;"></textarea>
                        </div>

                        <button type="submit" class="btn btn-accent" style="margin-top:0.5rem;">Record Expense Outlay</button>
                    </form>
                </div>

                <div class="data-table-container">
                    <div class="table-title">Recent Operating Outlays</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date Incurred</th>
                                <th>Classification Group</th>
                                <th>Description / Context</th>
                                <th>Amount Checked Out</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($all_expenses)): ?>
                                <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">No expense entries loaded for the current fiscal period.</td></tr>
                            <?php else: ?>
                                <?php foreach($all_expenses as $exp): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($exp['date_incurred'])); ?></td>
                                    <td><strong style="color:var(--primary);"><?php echo htmlspecialchars($exp['category']); ?></strong></td>
                                    <td><small style="color:var(--text-main);"><?php echo htmlspecialchars($exp['description'] ?: 'N/A'); ?></small></td>
                                    <td style="color:var(--danger); font-weight:600;">-<?php echo number_format($exp['amount']); ?> RWF</td>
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