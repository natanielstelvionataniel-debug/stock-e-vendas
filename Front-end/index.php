<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get theme preference from cookie or default to light
$theme = $_COOKIE['theme'] ?? 'light';

// If client tries to access admin dashboard, redirect to client dashboard
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'client') {
    header('Location: client_dashboard.php');
    exit();
}

// Get dashboard statistics
$stats = [];

// Total costs
$stmt = $pdo->query("SELECT SUM(total_cost) as total FROM purchase_orders");
$stats['total_costs'] = $stmt->fetch()['total'] ?? 0;

// Total sales
$stmt = $pdo->query("SELECT SUM(total_price) as total FROM sales");
$stats['total_sales'] = $stmt->fetch()['total'] ?? 0;

// Products sold
$stmt = $pdo->query("SELECT SUM(quantity) as total FROM sales");
$stats['products_sold'] = $stmt->fetch()['total'] ?? 0;

// Stock on hand value
$stmt = $pdo->query("SELECT SUM(price * stock_quantity) as total FROM products");
$stats['stock_value'] = $stmt->fetch()['total'] ?? 0;

// Get low stock alerts
$stmt = $pdo->prepare("SELECT * FROM products WHERE stock_quantity <= min_stock_level ORDER BY stock_quantity ASC LIMIT 5");
$stmt->execute();
$low_stock_products = $stmt->fetchAll();
$low_stock_count = count($low_stock_products);

// Get sales data for chart (last 7 days)
$stmt = $pdo->query("
    SELECT DATE(sale_date) as date, SUM(total_price) as total 
    FROM sales 
    WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(sale_date)
    ORDER BY date ASC
");
$sales_chart_data = $stmt->fetchAll();

// Get sales by category
$stmt = $pdo->query("
    SELECT p.category, SUM(s.total_price) as total, COUNT(s.id) as count
    FROM sales s 
    JOIN products p ON s.product_id = p.id 
    GROUP BY p.category
");
$sales_by_category = $stmt->fetchAll();

// Get top selling products
$stmt = $pdo->query("
    SELECT p.name, SUM(s.quantity) as total_sold, SUM(s.total_price) as revenue
    FROM sales s
    JOIN products p ON s.product_id = p.id
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 5
");
$top_products = $stmt->fetchAll();

// Get recent activities
$recent_activities = [];

// Recent sales
$stmt = $pdo->query("
    SELECT 'sale' as type, s.sale_date as date, s.total_price as amount, p.name as product_name, s.customer_name
    FROM sales s
    JOIN products p ON s.product_id = p.id
    ORDER BY s.sale_date DESC
    LIMIT 5
");
$recent_sales = $stmt->fetchAll();

// Recent purchases
$stmt = $pdo->query("
    SELECT 'purchase' as type, po.order_date as date, po.total_cost as amount
    FROM purchase_orders po
    ORDER BY po.order_date DESC
    LIMIT 5
");
$recent_purchases = $stmt->fetchAll();

// Merge activities
$recent_activities = array_merge($recent_sales, $recent_purchases);
usort($recent_activities, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});
$recent_activities = array_slice($recent_activities, 0, 5);

// Calculate trends (compare with previous period)
$stmt = $pdo->query("
    SELECT SUM(total_price) as total 
    FROM sales 
    WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    AND sale_date < DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$previous_sales = $stmt->fetch()['total'] ?? 0;
$sales_trend = $previous_sales > 0 ? (($stats['total_sales'] - $previous_sales) / $previous_sales) * 100 : 0;

// Get total products
$stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
$stats['total_products'] = $stmt->fetch()['total'] ?? 0;

// Get total suppliers
$stmt = $pdo->query("SELECT COUNT(*) as total FROM suppliers");
$stats['total_suppliers'] = $stmt->fetch()['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modern Dashboard - Stock Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            /* Light Mode Variables */
            --bg-primary: #f8f9fa;
            --bg-secondary: #ffffff;
            --text-primary: #2c3e50;
            --text-secondary: #6c757d;
            --card-bg: #ffffff;
            --sidebar-bg: #ffffff;
            --navbar-bg: #ffffff;
            --border-color: #e9ecef;
            --shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.08);
            --gradient-start: #667eea;
            --gradient-end: #764ba2;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
        }

        body.dark {
            --bg-primary: #1a1a2e;
            --bg-secondary: #16213e;
            --text-primary: #e2e8f0;
            --text-secondary: #94a3b8;
            --card-bg: #1e293b;
            --sidebar-bg: #0f172a;
            --navbar-bg: #0f172a;
            --border-color: #334155;
            --shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.3);
            --gradient-start: #5b6bc9;
            --gradient-end: #6a3f8f;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            overflow-x: hidden;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--bg-primary);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--gradient-start);
            border-radius: 10px;
        }

        /* Navbar */
        .navbar {
            background: var(--navbar-bg);
            box-shadow: var(--shadow);
            padding: 1rem 1.5rem;
            position: fixed;
            top: 0;
            right: 0;
            left: 260px;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            height: 100vh;
            background: var(--sidebar-bg);
            box-shadow: var(--shadow);
            padding: 1.5rem 0;
            transition: all 0.3s ease;
            z-index: 1001;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 0 1.5rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 1rem;
        }

        .sidebar-header h3 {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: bold;
        }

        .sidebar .nav-link {
            color: var(--text-secondary);
            padding: 0.75rem 1.5rem;
            margin: 0.25rem 0;
            transition: all 0.3s;
            border-radius: 0;
            position: relative;
        }

        .sidebar .nav-link:hover {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            transform: translateX(5px);
        }

        .sidebar .nav-link.active {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
        }

        .sidebar .nav-link i {
            margin-right: 12px;
            width: 20px;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 80px 2rem 2rem;
            transition: all 0.3s ease;
        }

        /* Cards */
        .stat-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            transition: all 0.3s;
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 1rem 2rem rgba(0, 0, 0, 0.15);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }

        .stat-icon i {
            font-size: 1.5rem;
            color: white;
        }

        .stat-title {
            color: var(--text-secondary);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 1.875rem;
            font-weight: bold;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .stat-change {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            display: inline-block;
        }

        .stat-change.positive {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .stat-change.negative {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        /* Chart Containers */
        .chart-container {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
        }

        .chart-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Alert Cards */
        .alert-item {
            background: rgba(245, 158, 11, 0.1);
            border-left: 4px solid var(--warning);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            transition: all 0.3s;
        }

        .alert-item:hover {
            transform: translateX(5px);
        }

        /* Table */
        .custom-table {
            background: var(--card-bg);
            border-radius: 15px;
            overflow: hidden;
        }

        .custom-table thead th {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border-bottom: 2px solid var(--border-color);
            padding: 1rem;
        }

        .custom-table tbody td {
            padding: 0.875rem;
            color: var(--text-secondary);
            border-bottom-color: var(--border-color);
        }

        /* Theme Toggle */
        .theme-toggle {
            cursor: pointer;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-primary);
            transition: all 0.3s;
        }

        .theme-toggle:hover {
            transform: scale(1.1);
        }

        /* Buttons */
        .btn-gradient {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            transition: all 0.3s;
        }

        .btn-gradient:hover {
            transform: scale(1.05);
            color: white;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 80px 1rem 1rem;
            }
            
            .navbar {
                left: 0;
            }
            
            .menu-toggle {
                display: block;
            }
        }

        .menu-toggle {
            display: none;
            cursor: pointer;
            font-size: 1.5rem;
            margin-right: 1rem;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeInUp 0.5s ease-out;
        }

        /* Loading Spinner */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.6s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header text-center">
            <h3>📦 StockFlow</h3>
            <small class="text-secondary">Inventory Management</small>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="dashboard.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="products.php">
                    <i class="bi bi-box"></i> Products
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="sales.php">
                    <i class="bi bi-cart"></i> Sales
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="purchases.php">
                    <i class="bi bi-truck"></i> Purchases
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="suppliers.php">
                    <i class="bi bi-building"></i> Suppliers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="reports.php">
                    <i class="bi bi-graph-up"></i> Reports
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="settings.php">
                    <i class="bi bi-gear"></i> Settings
                </a>
            </li>
        </ul>
    </div>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="d-flex align-items-center">
            <div class="menu-toggle" id="menuToggle">
                <i class="bi bi-list"></i>
            </div>
            <span class="fw-bold">Welcome back, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>!</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="theme-toggle" id="themeToggle">
                <i class="bi <?php echo $theme == 'dark' ? 'bi-sun' : 'bi-moon'; ?>"></i>
            </div>
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                    <div class="rounded-circle bg-gradient d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="bi bi-person-circle" style="font-size: 1.5rem;"></i>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person"></i> Profile</a></li>
                    <li><a class="dropdown-item" href="settings.php"><i class="bi bi-gear"></i> Settings</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Stats Cards Row 1 -->
        <div class="row fade-in">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <div class="stat-title">Total Sales</div>
                    <div class="stat-value">$<?php echo number_format($stats['total_sales'], 2); ?></div>
                    <div class="stat-change <?php echo $sales_trend >= 0 ? 'positive' : 'negative'; ?>">
                        <i class="bi bi-arrow-<?php echo $sales_trend >= 0 ? 'up' : 'down'; ?>"></i>
                        <?php echo number_format(abs($sales_trend), 1); ?>% vs last month
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div class="stat-title">Products Sold</div>
                    <div class="stat-value"><?php echo number_format($stats['products_sold']); ?></div>
                    <div class="stat-change positive">
                        <i class="bi bi-arrow-up"></i> Units sold
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-piggy-bank"></i>
                    </div>
                    <div class="stat-title">Stock Value</div>
                    <div class="stat-value">$<?php echo number_format($stats['stock_value'], 2); ?></div>
                    <div class="stat-change positive">
                        <i class="bi bi-arrow-up"></i> Inventory value
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-building"></i>
                    </div>
                    <div class="stat-title">Suppliers</div>
                    <div class="stat-value"><?php echo number_format($stats['total_suppliers']); ?></div>
                    <div class="stat-change positive">
                        <i class="bi bi-people"></i> Active partners
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Cards Row 2 -->
        <div class="row fade-in">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-calculator"></i>
                    </div>
                    <div class="stat-title">Total Costs</div>
                    <div class="stat-value">$<?php echo number_format($stats['total_costs'], 2); ?></div>
                    <div class="stat-change negative">
                        <i class="bi bi-arrow-down"></i> Expenses
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-graph-up"></i>
                    </div>
                    <div class="stat-title">Net Profit</div>
                    <div class="stat-value">$<?php echo number_format($stats['total_sales'] - $stats['total_costs'], 2); ?></div>
                    <div class="stat-change positive">
                        <i class="bi bi-arrow-up"></i> Gross margin
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-box"></i>
                    </div>
                    <div class="stat-title">Total Products</div>
                    <div class="stat-value"><?php echo number_format($stats['total_products']); ?></div>
                    <div class="stat-change positive">
                        <i class="bi bi-plus-circle"></i> In catalog
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                    <div class="stat-title">Low Stock Alerts</div>
                    <div class="stat-value <?php echo $low_stock_count > 0 ? 'text-warning' : ''; ?>"><?php echo $low_stock_count; ?></div>
                    <div class="stat-change <?php echo $low_stock_count > 0 ? 'negative' : 'positive'; ?>">
                        <i class="bi bi-bell"></i> Need attention
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mt-3 fade-in">
            <div class="col-lg-8">
                <div class="chart-container">
                    <div class="chart-title">
                        <span><i class="bi bi-graph-up"></i> Sales Overview (Last 7 Days)</span>
                        <span class="text-secondary small">Revenue trend</span>
                    </div>
                    <canvas id="revenueChart" height="300"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="chart-container">
                    <div class="chart-title">
                        <span><i class="bi bi-pie-chart"></i> Sales by Category</span>
                        <span class="text-secondary small">Distribution</span>
                    </div>
                    <canvas id="categoryChart" height="300"></canvas>
                </div>
            </div>
        </div>

        <!-- Low Stock Alerts and Top Products -->
        <div class="row mt-3 fade-in">
            <div class="col-lg-6">
                <div class="chart-container">
                    <div class="chart-title">
                        <span><i class="bi bi-exclamation-triangle text-warning"></i> Low Stock Alerts</span>
                        <a href="products.php" class="text-decoration-none small">View All</a>
                    </div>
                    <?php if(count($low_stock_products) > 0): ?>
                        <?php foreach($low_stock_products as $product): ?>
                        <div class="alert-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong><br>
                                    <small>Stock: <?php echo $product['stock_quantity']; ?> / Min: <?php echo $product['min_stock_level']; ?></small>
                                </div>
                                <button class="btn btn-sm btn-warning" onclick="restockProduct(<?php echo $product['id']; ?>)">
                                    Restock
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-check-circle" style="font-size: 3rem; color: var(--success);"></i>
                            <p class="mt-2">All products have sufficient stock!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-container">
                    <div class="chart-title">
                        <span><i class="bi bi-trophy"></i> Top Selling Products</span>
                        <span class="text-secondary small">Best performers</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table custom-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Units Sold</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($top_products as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo number_format($product['total_sold']); ?></td>
                                    <td>$<?php echo number_format($product['revenue'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if(count($top_products) == 0): ?>
                                <tr>
                                    <td colspan="3" class="text-center">No sales data available</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activities -->
        <div class="row mt-3 fade-in">
            <div class="col-12">
                <div class="chart-container">
                    <div class="chart-title">
                        <span><i class="bi bi-clock-history"></i> Recent Activities</span>
                        <span class="text-secondary small">Latest transactions</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table custom-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Date</th>
                                    <th>Details</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_activities as $activity): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-<?php echo $activity['type'] == 'sale' ? 'success' : 'info'; ?>">
                                            <?php echo ucfirst($activity['type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, H:i', strtotime($activity['date'])); ?></td>
                                    <td>
                                        <?php if($activity['type'] == 'sale'): ?>
                                            Sold <?php echo htmlspecialchars($activity['product_name']); ?> to <?php echo htmlspecialchars($activity['customer_name']); ?>
                                        <?php else: ?>
                                            Purchase order created
                                        <?php endif; ?>
                                    </td>
                                    <td>$<?php echo number_format($activity['amount'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-3 fade-in">
            <div class="col-12">
                <div class="chart-container text-center">
                    <div class="chart-title">Quick Actions</div>
                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <button class="btn btn-gradient" onclick="location.href='add_product.php'">
                            <i class="bi bi-plus-circle"></i> Add Product
                        </button>
                        <button class="btn btn-gradient" onclick="location.href='add_sale.php'">
                            <i class="bi bi-cart-plus"></i> New Sale
                        </button>
                        <button class="btn btn-gradient" onclick="location.href='add_purchase.php'">
                            <i class="bi bi-truck"></i> New Purchase
                        </button>
                        <button class="btn btn-gradient" onclick="location.href='reports.php'">
                            <i class="bi bi-file-text"></i> Generate Report
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Theme Toggle
        const themeToggle = document.getElementById('themeToggle');
        const htmlElement = document.body;
        
        function setTheme(theme) {
            if (theme === 'dark') {
                htmlElement.classList.add('dark');
                document.cookie = "theme=dark; path=/";
                themeToggle.innerHTML = '<i class="bi bi-sun"></i>';
            } else {
                htmlElement.classList.remove('dark');
                document.cookie = "theme=light; path=/";
                themeToggle.innerHTML = '<i class="bi bi-moon"></i>';
            }
        }
        
        themeToggle.addEventListener('click', () => {
            const isDark = htmlElement.classList.contains('dark');
            setTheme(isDark ? 'light' : 'dark');
        });
        
        // Mobile Menu Toggle
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });
        
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const salesData = <?php 
            $dates = [];
            $totals = [];
            foreach($sales_chart_data as $data) {
                $dates[] = date('M d', strtotime($data['date']));
                $totals[] = $data['total'];
            }
            echo json_encode(['dates' => $dates, 'totals' => $totals]);
        ?>;
        
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: salesData.dates,
                datasets: [{
                    label: 'Revenue ($)',
                    data: salesData.totals,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#667eea',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return '$' + context.raw.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        },
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
        
        // Category Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryData = <?php 
            $categories = [];
            $categoryTotals = [];
            foreach($sales_by_category as $data) {
                $categories[] = $data['category'];
                $categoryTotals[] = $data['total'];
            }
            echo json_encode(['categories' => $categories, 'totals' => $categoryTotals]);
        ?>;
        
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: categoryData.categories,
                datasets: [{
                    data: categoryData.totals,
                    backgroundColor: [
                        '#667eea',
                        '#764ba2',
                        '#f093fb',
                        '#4facfe',
                        '#00f2fe',
                        '#43e97b'
                    ],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 11
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: $${value.toLocaleString()} (${percentage}%)`;
                            }
                        }
                    }
                },
                cutout: '60%'
            }
        });
        
        function restockProduct(productId) {
            if(confirm('Are you sure you want to restock this product?')) {
                window.location.href = `restock.php?id=${productId}`;
            }
        }
        
        // Add loading animation to buttons
        document.querySelectorAll('.btn-gradient').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!this.hasAttribute('data-loading')) {
                    const originalText = this.innerHTML;
                    this.setAttribute('data-loading', 'true');
                    this.innerHTML = '<span class="loading"></span> Loading...';
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.removeAttribute('data-loading');
                    }, 1000);
                }
            });
        });
    </script>
</body>
</html>