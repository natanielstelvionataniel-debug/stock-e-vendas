<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get report parameters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get sales report
$stmt = $pdo->prepare("
    SELECT 
        DATE(sale_date) as date,
        COUNT(*) as transaction_count,
        SUM(quantity) as total_quantity,
        SUM(total_price) as total_revenue
    FROM sales 
    WHERE DATE(sale_date) BETWEEN ? AND ?
    GROUP BY DATE(sale_date)
    ORDER BY date ASC
");
$stmt->execute([$start_date, $end_date]);
$sales_report = $stmt->fetchAll();

// Get product performance
$stmt = $pdo->prepare("
    SELECT 
        p.name,
        p.category,
        SUM(s.quantity) as total_sold,
        SUM(s.total_price) as total_revenue,
        p.stock_quantity as current_stock
    FROM products p
    LEFT JOIN sales s ON p.id = s.product_id
    WHERE s.sale_date BETWEEN ? AND ? OR s.sale_date IS NULL
    GROUP BY p.id
    ORDER BY total_revenue DESC
");
$stmt->execute([$start_date, $end_date]);
$product_performance = $stmt->fetchAll();

// Get low stock products
$stmt = $pdo->prepare("SELECT * FROM products WHERE stock_quantity <= min_stock_level");
$stmt->execute();
$low_stock = $stmt->fetchAll();

// Get total summary
$stmt = $pdo->prepare("
    SELECT 
        (SELECT SUM(total_price) FROM sales WHERE DATE(sale_date) BETWEEN ? AND ?) as total_sales,
        (SELECT SUM(total_cost) FROM purchase_orders WHERE DATE(order_date) BETWEEN ? AND ?) as total_costs,
        (SELECT COUNT(*) FROM sales WHERE DATE(sale_date) BETWEEN ? AND ?) as total_transactions
");
$stmt->execute([$start_date, $end_date, $start_date, $end_date, $start_date, $end_date]);
$summary = $stmt->fetch();
// No início, após obter os parâmetros
$category_filter = $_GET['category'] ?? '';
$sql_product = "SELECT p.name, p.category, SUM(s.quantity) as total_sold, SUM(s.total_price) as total_revenue, p.stock_quantity 
                FROM products p LEFT JOIN sales s ON p.id = s.product_id AND s.sale_date BETWEEN ? AND ?";
if ($category_filter) $sql_product .= " WHERE p.category = ?";
$sql_product .= " GROUP BY p.id ORDER BY total_revenue DESC";
// executar com prepared statements
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .sidebar {
            background: white;
            min-height: calc(100vh - 70px);
            box-shadow: 2px 0 5px rgba(0,0,0,0.05);
            padding: 2rem 0;
        }
        .sidebar .nav-link {
            color: #333;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .main-content {
            padding: 2rem;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
        }
        .stat-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container-fluid">
            <span class="navbar-brand">🏪 Stock & Sales Management System</span>
            <div class="d-flex">
                <span class="me-3">Welcome, <?php echo $_SESSION['username'] ?? 'Admin'; ?></span>
                <a href="logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 sidebar">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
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
                        <a class="nav-link active" href="reports.php">
                            <i class="bi bi-graph-up"></i> Reports
                        </a>
                    </li>
                </ul>
            </div>

            <div class="col-md-10 main-content">
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Report Filters</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="" class="row">
                            <div class="col-md-4">
                                <label>Start Date</label>
                                <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                            </div>
                            <div class="col-md-4">
                                <label>End Date</label>
                                <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                            </div>
                            <div class="col-md-4">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary-custom form-control">Generate Report</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-box">
                            <h6>Total Sales</h6>
                            <h3>$<?php echo number_format($summary['total_sales'] ?? 0, 2); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-box">
                            <h6>Total Costs</h6>
                            <h3>$<?php echo number_format($summary['total_costs'] ?? 0, 2); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-box">
                            <h6>Profit</h6>
                            <h3>$<?php echo number_format(($summary['total_sales'] ?? 0) - ($summary['total_costs'] ?? 0), 2); ?></h3>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Daily Sales Trend</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="salesTrendChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Top Selling Products</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Category</th>
                                                <th>Sold</th>
                                                <th>Revenue</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach(array_slice($product_performance, 0, 5) as $product): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                                <td><?php echo $product['category']; ?></td>
                                                <td><?php echo $product['total_sold'] ?? 0; ?></td>
                                                <td>$<?php echo number_format($product['total_revenue'] ?? 0, 2); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if(count($low_stock) > 0): ?>
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 text-warning">Low Stock Alert</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Current Stock</th>
                                        <th>Min Stock Level</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($low_stock as $product): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                                        <td class="text-danger"><?php echo $product['stock_quantity']; ?></td>
                                        <td><?php echo $product['min_stock_level']; ?></td>
                                        <td>
                                            <a href="purchases.php" class="btn btn-sm btn-warning">Restock Now</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sales Trend Chart
        const ctx = document.getElementById('salesTrendChart').getContext('2d');
        const salesData = <?php 
            $dates = [];
            $revenues = [];
            foreach($sales_report as $data) {
                $dates[] = date('M d', strtotime($data['date']));
                $revenues[] = $data['total_revenue'];
            }
            echo json_encode(['dates' => $dates, 'revenues' => $revenues]);
        ?>;
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: salesData.dates,
                datasets: [{
                    label: 'Daily Sales Revenue',
                    data: salesData.revenues,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });
    </script>
</body>
</html>