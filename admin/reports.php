<?php
session_start();
require_once "../config/database.php";
require_once "../includes/auth.php";

requireAdmin();

$database = new Database();
$db = $database->getConnection();

// Default date range (last 30 days)
$default_date_from = date('Y-m-d', strtotime('-30 days'));
$default_date_to = date('Y-m-d');

// Get filter parameters
$date_from = $_GET['date_from'] ?? $default_date_from;
$date_to = $_GET['date_to'] ?? $default_date_to;
$report_type = $_GET['report_type'] ?? 'sales';

// Validate dates
if($date_from > $date_to) {
    $date_from = $default_date_from;
    $date_to = $default_date_to;
}

// Generate reports based on type
$report_data = [];
$chart_data = [];

switch($report_type) {
    case 'sales':
        // Sales Report
        $query = "SELECT 
                    DATE(b.booking_date) as date,
                    COUNT(b.id) as booking_count,
                    COALESCE(SUM(b.total_amount), 0) as total_revenue,
                    COUNT(DISTINCT b.user_id) as unique_customers
                  FROM bookings b 
                  WHERE DATE(b.booking_date) BETWEEN ? AND ?
                    AND b.booking_status = 'confirmed'
                  GROUP BY DATE(b.booking_date)
                  ORDER BY date";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$date_from, $date_to]);
        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Prepare chart data
        foreach($report_data as $row) {
            $chart_data['labels'][] = date('M j', strtotime($row['date']));
            $chart_data['revenue'][] = $row['total_revenue'];
            $chart_data['bookings'][] = $row['booking_count'];
        }
        break;
        
    case 'routes':
        // Popular Routes Report
        $query = "SELECT 
                    r.source, 
                    r.destination,
                    COUNT(b.id) as booking_count,
                    COALESCE(SUM(b.total_amount), 0) as total_revenue,
                    AVG(b.total_amount) as avg_revenue
                  FROM bookings b 
                  JOIN schedules s ON b.schedule_id = s.id 
                  JOIN routes r ON s.route_id = r.id 
                  WHERE DATE(b.booking_date) BETWEEN ? AND ?
                    AND b.booking_status = 'confirmed'
                  GROUP BY r.source, r.destination 
                  ORDER BY booking_count DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$date_from, $date_to]);
        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Prepare chart data
        foreach(array_slice($report_data, 0, 10) as $row) { // Top 10 only for chart
            $chart_data['labels'][] = $row['source'] . ' to ' . $row['destination'];
            $chart_data['bookings'][] = $row['booking_count'];
            $chart_data['revenue'][] = $row['total_revenue'];
        }
        break;
        
    case 'transport':
        // Transport Type Report
        $query = "SELECT 
                    t.type_name as transport_type,
                    COUNT(b.id) as booking_count,
                    COALESCE(SUM(b.total_amount), 0) as total_revenue,
                    AVG(b.total_amount) as avg_revenue
                  FROM bookings b 
                  JOIN schedules s ON b.schedule_id = s.id 
                  JOIN transport_types t ON s.transport_type_id = t.id 
                  WHERE DATE(b.booking_date) BETWEEN ? AND ?
                    AND b.booking_status = 'confirmed'
                  GROUP BY t.type_name 
                  ORDER BY booking_count DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([$date_from, $date_to]);
        $report_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Prepare chart data
        foreach($report_data as $row) {
            $chart_data['labels'][] = ucfirst($row['transport_type']);
            $chart_data['bookings'][] = $row['booking_count'];
            $chart_data['revenue'][] = $row['total_revenue'];
        }
        break;
}

// Calculate summary statistics
$summary_query = "SELECT 
                    COUNT(b.id) as total_bookings,
                    COALESCE(SUM(b.total_amount), 0) as total_revenue,
                    COUNT(DISTINCT b.user_id) as unique_customers,
                    AVG(b.total_amount) as avg_booking_value
                  FROM bookings b 
                  WHERE DATE(b.booking_date) BETWEEN ? AND ?
                    AND b.booking_status = 'confirmed'";
                  
$summary_stmt = $db->prepare($summary_query);
$summary_stmt->execute([$date_from, $date_to]);
$summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);

// Export functionality
if(isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="report_' . $report_type . '_' . $date_from . '_to_' . $date_to . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    switch($report_type) {
        case 'sales':
            fputcsv($output, ['Date', 'Bookings', 'Revenue', 'Unique Customers']);
            foreach($report_data as $row) {
                fputcsv($output, [
                    $row['date'],
                    $row['booking_count'],
                    $row['total_revenue'],
                    $row['unique_customers']
                ]);
            }
            break;
            
        case 'routes':
            fputcsv($output, ['Route', 'Bookings', 'Total Revenue', 'Average Revenue']);
            foreach($report_data as $row) {
                fputcsv($output, [
                    $row['source'] . ' to ' . $row['destination'],
                    $row['booking_count'],
                    $row['total_revenue'],
                    round($row['avg_revenue'], 2)
                ]);
            }
            break;
            
        case 'transport':
            fputcsv($output, ['Transport Type', 'Bookings', 'Total Revenue', 'Average Revenue']);
            foreach($report_data as $row) {
                fputcsv($output, [
                    ucfirst($row['transport_type']),
                    $row['booking_count'],
                    $row['total_revenue'],
                    round($row['avg_revenue'], 2)
                ]);
            }
            break;
    }
    
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Panel</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
            display: flex;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            height: 100vh;
            position: fixed;
            padding: 20px 0;
        }

        .logo {
            text-align: center;
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            margin-bottom: 20px;
        }

        .logo h2 {
            font-size: 24px;
        }

        .logo span {
            color: #ffd700;
        }

        .nav-links {
            list-style: none;
        }

        .nav-links li {
            margin-bottom: 5px;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            display: block;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .nav-links a:hover, .nav-links a.active {
            background: rgba(255, 255, 255, 0.1);
            border-left-color: #ffd700;
        }

        .nav-links .icon {
            margin-right: 10px;
            font-size: 18px;
        }

        /* Main Content */
        .main-content {
            margin-left: 250px;
            padding: 20px;
            width: calc(100% - 250px);
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #333;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logout-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
        }

        /* Filters */
        .filters-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .filters-title {
            margin-bottom: 15px;
            color: #333;
            font-size: 18px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
            font-size: 14px;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 8px 12px;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            font-size: 14px;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        /* Summary Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 4px solid #667eea;
        }

        .stat-icon {
            font-size: 24px;
            margin-bottom: 10px;
            color: #667eea;
        }

        .stat-number {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
        }

        /* Charts */
        .charts-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .chart-title {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }

        .chart-wrapper {
            position: relative;
            height: 400px;
            margin-bottom: 20px;
        }

        /* Report Table */
        .report-table {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .section-title {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .price {
            font-weight: 600;
            color: #28a745;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .no-data .icon {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .export-section {
            text-align: right;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .chart-wrapper {
                height: 300px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo">
            <h2>Ticket<span>Book</span> Admin</h2>
        </div>
        <ul class="nav-links">
            <li><a href="./index.php"><span class="icon">📊</span> Dashboard</a></li>
            <li><a href="./routes.php"><span class="icon">🛣️</span> Manage Routes</a></li>
            <li><a href="./schedules.php"><span class="icon">⏰</span> Manage Schedules</a></li>
            <li><a href="./users.php"><span class="icon">👥</span> Manage Users</a></li>
            <li><a href="./bookings.php"><span class="icon">🎫</span> View Bookings</a></li>
            <li><a href="./reports.php" class="active"><span class="icon">📈</span> Reports</a></li>
            <li><a href="../dashboard.php"><span class="icon">🔙</span> User Dashboard</a></li>
            <li><a href="../logout.php"><span class="icon">🚪</span> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <h1>Analytics & Reports</h1>
            <div class="user-info">
                <span>Welcome, <?php echo $_SESSION['user_name']; ?>! (Admin)</span>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-container">
            <div class="filters-title">Generate Report</div>
            <form method="GET" class="filter-form">
                <div class="form-group">
                    <label for="report_type">Report Type</label>
                    <select id="report_type" name="report_type">
                        <option value="sales" <?php echo $report_type == 'sales' ? 'selected' : ''; ?>>Sales Report</option>
                        <option value="routes" <?php echo $report_type == 'routes' ? 'selected' : ''; ?>>Popular Routes</option>
                        <option value="transport" <?php echo $report_type == 'transport' ? 'selected' : ''; ?>>Transport Analysis</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="date_from">From Date</label>
                    <input type="date" id="date_from" name="date_from" value="<?php echo $date_from; ?>">
                </div>
                
                <div class="form-group">
                    <label for="date_to">To Date</label>
                    <input type="date" id="date_to" name="date_to" value="<?php echo $date_to; ?>">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Generate Report</button>
                    <?php if(!empty($report_data)): ?>
                        <a href="reports.php?<?php echo http_build_query($_GET) . '&export=csv'; ?>" class="btn btn-success">Export CSV</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Summary Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-number"><?php echo number_format($summary['total_revenue']); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🎫</div>
                <div class="stat-number"><?php echo $summary['total_bookings']; ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo $summary['unique_customers']; ?></div>
                <div class="stat-label">Unique Customers</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-number"><?php echo number_format($summary['avg_booking_value'], 2); ?></div>
                <div class="stat-label">Avg. Booking Value</div>
            </div>
        </div>

        <!-- Charts -->
        <?php if(!empty($chart_data)): ?>
        <div class="charts-container">
            <h2 class="chart-title">Visual Analytics</h2>
            
            <div class="chart-wrapper">
                <canvas id="revenueChart"></canvas>
            </div>
            
            <?php if($report_type == 'sales'): ?>
            <div class="chart-wrapper">
                <canvas id="bookingsChart"></canvas>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Report Data Table -->
        <div class="report-table">
            <div class="section-title">
                <h2>
                    <?php 
                    $titles = [
                        'sales' => 'Daily Sales Report',
                        'routes' => 'Popular Routes Analysis', 
                        'transport' => 'Transport Type Analysis'
                    ];
                    echo $titles[$report_type] . ' (' . $date_from . ' to ' . $date_to . ')';
                    ?>
                </h2>
                <?php if(!empty($report_data)): ?>
                    <span class="stats-badge"><?php echo count($report_data); ?> records found</span>
                <?php endif; ?>
            </div>
            
            <?php if(!empty($report_data)): ?>
                <div class="export-section">
                    <a href="reports.php?<?php echo http_build_query($_GET) . '&export=csv'; ?>" class="btn btn-success">Export to CSV</a>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <?php if($report_type == 'sales'): ?>
                                <th>Date</th>
                                <th>Bookings</th>
                                <th>Revenue</th>
                                <th>Unique Customers</th>
                            <?php elseif($report_type == 'routes'): ?>
                                <th>Route</th>
                                <th>Bookings</th>
                                <th>Total Revenue</th>
                                <th>Average Revenue</th>
                            <?php elseif($report_type == 'transport'): ?>
                                <th>Transport Type</th>
                                <th>Bookings</th>
                                <th>Total Revenue</th>
                                <th>Average Revenue</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($report_data as $row): ?>
                            <tr>
                                <?php if($report_type == 'sales'): ?>
                                    <td><?php echo $row['date']; ?></td>
                                    <td><?php echo $row['booking_count']; ?></td>
                                    <td class="price"><?php echo number_format($row['total_revenue']); ?></td>
                                    <td><?php echo $row['unique_customers']; ?></td>
                                <?php elseif($report_type == 'routes'): ?>
                                    <td><strong><?php echo $row['source']; ?> to <?php echo $row['destination']; ?></strong></td>
                                    <td><?php echo $row['booking_count']; ?></td>
                                    <td class="price"><?php echo number_format($row['total_revenue']); ?></td>
                                    <td class="price"><?php echo number_format($row['avg_revenue'], 2); ?></td>
                                <?php elseif($report_type == 'transport'): ?>
                                    <td><strong><?php echo ucfirst($row['transport_type']); ?></strong></td>
                                    <td><?php echo $row['booking_count']; ?></td>
                                    <td class="price"><?php echo number_format($row['total_revenue']); ?></td>
                                    <td class="price"><?php echo number_format($row['avg_revenue'], 2); ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <div class="icon">📊</div>
                    <h3>No Data Found</h3>
                    <p>No records match your current filters. Try adjusting the date range or report type.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Charts JavaScript -->
    <?php if(!empty($chart_data)): ?>
    <script>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_data['labels'] ?? []); ?>,
                datasets: [{
                    label: 'Revenue ()',
                    data: <?php echo json_encode($chart_data['revenue'] ?? []); ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Revenue Trend'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        <?php if($report_type == 'sales'): ?>
        // Bookings Chart
        const bookingsCtx = document.getElementById('bookingsChart').getContext('2d');
        const bookingsChart = new Chart(bookingsCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chart_data['labels'] ?? []); ?>,
                datasets: [{
                    label: 'Bookings',
                    data: <?php echo json_encode($chart_data['bookings'] ?? []); ?>,
                    backgroundColor: '#28a745',
                    borderColor: '#28a745',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Daily Bookings'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
    <?php endif; ?>
</body>
</html>