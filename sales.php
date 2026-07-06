<?php
error_reporting (0);
require_once 'db.php';
require_once 'auth.php';
check_auth();

$err = '';
$succ = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_sale'])) {
    $product_id = intval($_POST['product_id']);
    $qty = intval($_POST['quantity']);
    // Capture the custom selling price entered in the form field
    $custom_selling_price = floatval($_POST['custom_selling_price']); 
    $customer = trim($_POST['customer_name']);
    $date_sold = $_POST['date_sold']; 
    $user_id = $_SESSION['user_id'];

    $today_timestamp = strtotime(date('Y-m-d'));
    $sale_timestamp = strtotime($date_sold);

    if($product_id > 0 && $qty > 0 && $custom_selling_price > 0 && !empty($date_sold)) {
        
        // Business Rule: Block future sales data entry
        if ($sale_timestamp > $today_timestamp) {
            $err = "❌ Error: Sales transactions cannot be logged for future dates.";
        } else {
            // Verify current asset availability
            $pStmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
            $pStmt->execute([$product_id]);
            $prod = $pStmt->fetch();

            if ($prod) {
                if ($prod['stock'] >= $qty) {
                    $pdo->beginTransaction();
                    
                    // Deduct stock from inventory
                    $update = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                    $update->execute([$qty, $product_id]);

                    // Insert the transaction using the custom_selling_price variable 
                    $insert = $pdo->prepare("INSERT INTO sales (product_id, quantity, selling_price, customer_name, sold_by, date_sold) VALUES (?, ?, ?, ?, ?, ?)");
                    $final_datetime = $date_sold . ' ' . date('H:i:s');
                    $insert->execute([$product_id, $qty, $custom_selling_price, $customer ?: 'Walk-in Customer', $user_id, $final_datetime]);

                    $pdo->commit();
                    $succ = "Transaction processed successfully! Stock updated at custom price: RWF " . number_format($custom_selling_price);
                } else {
                    $err = "Insufficient stock allocation. Only " . $prod['stock'] . " items left.";
                }
            } else {
                $err = "Selected product target mapping does not exist.";
            }
        }
    } else {
        $err = "Please select a product, input a valid price, quantity, and operational date.";
    }
}

// Fetch all available inventory lines
$available_laptops = $pdo->query("SELECT id, brand, model, stock FROM products WHERE stock > 0 ORDER BY brand ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="logo.png">
    <title>Sales - Digital Axis</title>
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
            <div style="font-weight: 600; font-size: 1.1rem;">Flexible Pricing Point of Sale Terminal</div>
            <div style="font-size: 0.95rem; color: var(--text-muted);">Salesperson: <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></div>
        </header>

        <div class="view-container" style="max-width: 700px; margin: 0 auto;">
            <?php if(!empty($err)): ?> <div class="alert alert-danger"><?php echo $err; ?></div> <?php endif; ?>
            <?php if(!empty($succ)): ?> <div class="alert badge-success" style="padding:1rem; margin-bottom:1rem;"><?php echo $succ; ?></div> <?php endif; ?>

            <div class="data-table-container">
                <div class="table-title">Record New Retail Sale</div>
                <form action="sales.php" method="POST">
                    <input type="hidden" name="log_sale" value="1">
                    
                    <div class="form-group">
                        <label class="form-label">Select Available Laptop Asset</label>
                        <select id="product_select" name="product_id" class="form-control" style="height:45px;" required>
                            <option value="" data-price="0">-- Choose Hardware from Catalog --</option>
                            <?php foreach($available_laptops as $laptop): ?>
                                <option value="<?php echo $laptop['id']; ?>" data-price="<?php echo $laptop['selling_price']; ?>">
                                <?php echo htmlspecialchars($laptop['brand'] . ' ' . $laptop['model']); ?> 
                                 (Avail: <?php echo $laptop['stock']; ?> u)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label">Actual Selling Price ($)</label>
                            <input type="number" step="0.01" id="custom_selling_price" name="custom_selling_price" class="form-control" placeholder="0.00" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Quantity Count Ordered</label>
                            <input type="number" name="quantity" class="form-control" value="1" min="1" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Customer Legal Name / Entity (Optional)</label>
                        <input type="text" name="customer_name" class="form-control" placeholder="Walk-in Customer Name">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Transaction Date</label>
                        <input type="date" name="date_sold" class="form-control" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <button type="submit" class="btn btn-accent" style="margin-top:1rem; font-size:1.1rem;">Confirm expense & Deduct Stock</button>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
document.getElementById('product_select').addEventListener('change', function() {
    // Automatically find the standard base price dataset value from the selected laptop item option
    var selectedOption = this.options[this.selectedIndex];
    var basePrice = selectedOption.getAttribute('data-price');
    
    // Inject it into the input field as a smart starting recommendation
    if(basePrice) {
        document.getElementById('custom_selling_price').value = basePrice;
    }
});
</script>

</body>
</html>