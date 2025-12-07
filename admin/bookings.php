<?php
session_start();
require_once "../config/database.php";
require_once "../includes/auth.php";

requireAdmin();

$database = new Database();
$db = $database->getConnection();

$message = "";
$message_type = "";

// Handle booking actions
if(isset($_GET['action'])){
    $booking_id = $_GET['id'];
    
    switch($_GET['action']){
        case 'cancel':
            // Get booking details first
            $query = "SELECT b.*, s.available_seats, s.id as schedule_id 
                     FROM bookings b 
                     JOIN schedules s ON b.schedule_id = s.id 
                     WHERE b.id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$booking_id]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($booking){
                // Start transaction
                $db->beginTransaction();
                
                try {
                    // Get passenger count for this booking
                    $query = "SELECT COUNT(*) as passenger_count FROM passengers WHERE booking_id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$booking_id]);
                    $passenger_count = $stmt->fetch(PDO::FETCH_ASSOC)['passenger_count'];
                    
                    // Update booking status
                    $query = "UPDATE bookings SET booking_status = 'cancelled' WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$booking_id]);
                    
                    // Return seats to schedule
                    $query = "UPDATE schedules SET available_seats = available_seats + ? WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$passenger_count, $booking['schedule_id']]);
                    
                    $db->commit();
                    $message = "Booking cancelled successfully! Seats returned to inventory.";
                    $message_type = "success";
                    
                } catch (Exception $e) {
                    $db->rollBack();
                    $message = "Failed to cancel booking: " . $e->getMessage();
                    $message_type = "error";
                }
            }
            break;
            
        case 'confirm':
            $query = "UPDATE bookings SET booking_status = 'confirmed' WHERE id = ?";
            $stmt = $db->prepare($query);
            if($stmt->execute([$booking_id])){
                $message = "Booking confirmed successfully!";
                $message_type = "success";
            } else {
                $message = "Failed to confirm booking!";
                $message_type = "error";
            }
            break;
    }
}

// Build filter conditions
$filter_conditions = [];
$filter_params = [];

// Status filter
if(isset($_GET['status']) && $_GET['status'] != ''){
    $filter_conditions[] = "b.booking_status = ?";
    $filter_params[] = $_GET['status'];
}

// Date range filter
if(isset($_GET['date_from']) && $_GET['date_from'] != ''){
    $filter_conditions[] = "DATE(b.booking_date) >= ?";
    $filter_params[] = $_GET['date_from'];
}

if(isset($_GET['date_to']) && $_GET['date_to'] != ''){
    $filter_conditions[] = "DATE(b.booking_date) <= ?";
    $filter_params[] = $_GET['date_to'];
}

// Transport type filter
if(isset($_GET['transport_type']) && $_GET['transport_type'] != ''){
    $filter_conditions[] = "t.type_name = ?";
    $filter_params[] = $_GET['transport_type'];
}

// Build WHERE clause
$where_clause = "";
if(!empty($filter_conditions)){
    $where_clause = "WHERE " . implode(" AND ", $filter_conditions);
}

// Get all bookings with filters
$query = "SELECT b.*, u.name as user_name, u.email as user_email,
                 r.source, r.destination, s.transport_number, 
                 s.departure_time, s.class_type, t.type_name as transport_type,
                 COUNT(p.id) as passenger_count
          FROM bookings b 
          JOIN users u ON b.user_id = u.id 
          JOIN schedules s ON b.schedule_id = s.id 
          JOIN routes r ON s.route_id = r.id 
          JOIN transport_types t ON s.transport_type_id = t.id 
          LEFT JOIN passengers p ON b.id = p.booking_id 
          $where_clause
          GROUP BY b.id 
          ORDER BY b.booking_date DESC";

$bookings_stmt = $db->prepare($query);
$bookings_stmt->execute($filter_params);
$bookings = $bookings_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_bookings = count($bookings);
$total_revenue = 0;
foreach($bookings as $booking) {
    if($booking['booking_status'] == 'confirmed') {
        $total_revenue += $booking['total_amount'];
    }
}

// Get booking details for view mode
$view_booking = null;
$booking_passengers = [];
if(isset($_GET['view'])){
    $booking_id = $_GET['view'];
    
    // Get booking main details
    $query = "SELECT b.*, u.name as user_name, u.email as user_email, u.phone as user_phone,
                     r.source, r.destination, s.transport_number, s.departure_time, 
                     s.arrival_time, s.class_type, t.type_name as transport_type,
                     pymt.payment_method, pymt.transaction_id
              FROM bookings b 
              JOIN users u ON b.user_id = u.id 
              JOIN schedules s ON b.schedule_id = s.id 
              JOIN routes r ON s.route_id = r.id 
              JOIN transport_types t ON s.transport_type_id = t.id 
              LEFT JOIN payments pymt ON b.id = pymt.booking_id 
              WHERE b.id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$booking_id]);
    $view_booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($view_booking){
        // Get passengers for this booking
        $query = "SELECT * FROM passengers WHERE booking_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$booking_id]);
        $booking_passengers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Bookings - Admin Panel</title>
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

        /* Message Styles */
        .message {
            padding: 12px 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 500;
        }

        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Filter Styles */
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

        /* Stats Cards */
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

        /* Bookings Table */
        .bookings-table {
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

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-warning {
            background: #ffc107;
            color: #212529;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-info {
            background: #17a2b8;
            color: white;
        }

        .btn-sm {
            padding: 4px 8px;
            font-size: 11px;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .status-completed {
            background: #cce7ff;
            color: #004085;
        }

        .transport-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-bus {
            background: #ffeaa7;
            color: #e17055;
        }

        .badge-flight {
            background: #a29bfe;
            color: white;
        }

        .badge-train {
            background: #74b9ff;
            color: white;
        }

        .price {
            font-weight: 600;
            color: #28a745;
        }

        /* Booking Details */
        .booking-details {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 20px;
        }

        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e1e5e9;
        }

        .booking-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .info-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .info-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }

        .info-value {
            font-weight: 600;
            color: #333;
        }

        .passengers-section {
            margin-top: 25px;
        }

        .passenger-card {
            background: white;
            border: 1px solid #e1e5e9;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
        }

        .no-bookings {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .no-bookings .icon {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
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
            
            .action-buttons {
                flex-direction: column;
            }
            
            .booking-info-grid {
                grid-template-columns: 1fr;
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
            <li><a href="./bookings.php" class="active"><span class="icon">🎫</span> View Bookings</a></li>
            <li><a href="./reports.php"><span class="icon">📈</span> Reports</a></li>
            <li><a href="../dashboard.php"><span class="icon">🔙</span> User Dashboard</a></li>
            <li><a href="../logout.php"><span class="icon">🚪</span> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <h1>View Bookings</h1>
            <div class="user-info">
                <span>Welcome, <?php echo $_SESSION['user_name']; ?>! (Admin)</span>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>

        <!-- Messages -->
        <?php if($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_bookings; ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($total_revenue); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php 
                    $confirmed_count = array_filter($bookings, function($b) { 
                        return $b['booking_status'] == 'confirmed'; 
                    });
                    echo count($confirmed_count);
                    ?>
                </div>
                <div class="stat-label">Confirmed Bookings</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php 
                    $cancelled_count = array_filter($bookings, function($b) { 
                        return $b['booking_status'] == 'cancelled'; 
                    });
                    echo count($cancelled_count);
                    ?>
                </div>
                <div class="stat-label">Cancelled Bookings</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-container">
            <div class="filters-title">Filter Bookings</div>
            <form method="GET" class="filter-form">
                <div class="form-group">
                    <label for="status">Booking Status</label>
                    <select id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="confirmed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="cancelled" <?php echo (isset($_GET['status']) && $_GET['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        <option value="completed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="date_from">From Date</label>
                    <input type="date" id="date_from" name="date_from" value="<?php echo $_GET['date_from'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="date_to">To Date</label>
                    <input type="date" id="date_to" name="date_to" value="<?php echo $_GET['date_to'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="transport_type">Transport Type</label>
                    <select id="transport_type" name="transport_type">
                        <option value="">All Types</option>
                        <option value="bus" <?php echo (isset($_GET['transport_type']) && $_GET['transport_type'] == 'bus') ? 'selected' : ''; ?>>Bus</option>
                        <option value="air" <?php echo (isset($_GET['transport_type']) && $_GET['transport_type'] == 'air') ? 'selected' : ''; ?>>Flight</option>
                        <option value="train" <?php echo (isset($_GET['transport_type']) && $_GET['transport_type'] == 'train') ? 'selected' : ''; ?>>Train</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="bookings.php" class="btn btn-secondary">Clear Filters</a>
                </div>
            </form>
        </div>

        <!-- Bookings List -->
        <div class="bookings-table">
            <div class="section-title">
                <h2>All Bookings (<?php echo $total_bookings; ?>)</h2>
            </div>
            
            <?php if(count($bookings) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Booking Info</th>
                            <th>User</th>
                            <th>Journey</th>
                            <th>Transport</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($bookings as $booking): ?>
                            <tr>
                                <td>
                                    <strong>PNR: <?php echo $booking['pnr_number']; ?></strong>
                                    <br>
                                    <small>Date: <?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></small>
                                    <br>
                                    <small>Passengers: <?php echo $booking['passenger_count']; ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($booking['user_name']); ?>
                                    <br>
                                    <small><?php echo $booking['user_email']; ?></small>
                                </td>
                                <td>
                                    <?php echo $booking['source']; ?> to <?php echo $booking['destination']; ?>
                                    <br>
                                    <small>Depart: <?php echo date('M j, g:i A', strtotime($booking['departure_time'])); ?></small>
                                </td>
                                <td>
                                    <span class="transport-badge badge-<?php echo $booking['transport_type']; ?>">
                                        <?php echo $booking['transport_type']; ?>
                                    </span>
                                    <br>
                                    <small><?php echo $booking['transport_number']; ?></small>
                                    <br>
                                    <small>Class: <?php echo strtoupper($booking['class_type']); ?></small>
                                </td>
                                <td class="price"><?php echo number_format($booking['total_amount']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $booking['booking_status']; ?>">
                                        <?php echo ucfirst($booking['booking_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="bookings.php?view=<?php echo $booking['id']; ?>" class="btn btn-info btn-sm">View</a>
                                        
                                        <?php if($booking['booking_status'] == 'confirmed'): ?>
                                            <a href="bookings.php?action=cancel&id=<?php echo $booking['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this booking? Seats will be returned to inventory.')">Cancel</a>
                                        <?php elseif($booking['booking_status'] == 'pending'): ?>
                                            <a href="bookings.php?action=confirm&id=<?php echo $booking['id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Confirm this booking?')">Confirm</a>
                                            <a href="bookings.php?action=cancel&id=<?php echo $booking['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this booking?')">Cancel</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-bookings">
                    <div class="icon">🎫</div>
                    <h3>No Bookings Found</h3>
                    <p>No bookings match your current filters.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Booking Details Section -->
        <?php if($view_booking): ?>
            <div class="booking-details">
                <div class="booking-header">
                    <h2>Booking Details: <?php echo $view_booking['pnr_number']; ?></h2>
                    <a href="bookings.php" class="btn btn-secondary">Back to List</a>
                </div>

                <div class="booking-info-grid">
                    <div class="info-item">
                        <div class="info-label">Booking ID</div>
                        <div class="info-value"><?php echo $view_booking['id']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">PNR Number</div>
                        <div class="info-value"><?php echo $view_booking['pnr_number']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Booking Status</div>
                        <div class="info-value">
                            <span class="status-badge status-<?php echo $view_booking['booking_status']; ?>">
                                <?php echo ucfirst($view_booking['booking_status']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Total Amount</div>
                        <div class="info-value price"><?php echo number_format($view_booking['total_amount']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Booking Date</div>
                        <div class="info-value"><?php echo date('F j, Y g:i A', strtotime($view_booking['booking_date'])); ?></div>
                    </div>
                </div>

                <div class="booking-info-grid">
                    <div class="info-item">
                        <div class="info-label">User Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($view_booking['user_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">User Email</div>
                        <div class="info-value"><?php echo $view_booking['user_email']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">User Phone</div>
                        <div class="info-value"><?php echo $view_booking['user_phone'] ?? 'N/A'; ?></div>
                    </div>
                </div>

                <div class="booking-info-grid">
                    <div class="info-item">
                        <div class="info-label">Route</div>
                        <div class="info-value"><?php echo $view_booking['source']; ?> to <?php echo $view_booking['destination']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Transport</div>
                        <div class="info-value">
                            <span class="transport-badge badge-<?php echo $view_booking['transport_type']; ?>">
                                <?php echo $view_booking['transport_type']; ?>
                            </span>
                            <?php echo $view_booking['transport_number']; ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Class</div>
                        <div class="info-value"><?php echo strtoupper($view_booking['class_type']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Departure</div>
                        <div class="info-value"><?php echo date('F j, Y g:i A', strtotime($view_booking['departure_time'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Arrival</div>
                        <div class="info-value"><?php echo date('F j, Y g:i A', strtotime($view_booking['arrival_time'])); ?></div>
                    </div>
                </div>

                <?php if($view_booking['payment_method']): ?>
                <div class="booking-info-grid">
                    <div class="info-item">
                        <div class="info-label">Payment Method</div>
                        <div class="info-value"><?php echo ucfirst($view_booking['payment_method']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Transaction ID</div>
                        <div class="info-value"><?php echo $view_booking['transaction_id']; ?></div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Passengers Section -->
                <div class="passengers-section">
                    <h3>Passengers (<?php echo count($booking_passengers); ?>)</h3>
                    <?php if(count($booking_passengers) > 0): ?>
                        <?php foreach($booking_passengers as $passenger): ?>
                            <div class="passenger-card">
                                <strong><?php echo htmlspecialchars($passenger['passenger_name']); ?></strong>
                                <br>
                                Age: <?php echo $passenger['passenger_age']; ?> years
                                <?php if($passenger['seat_number']): ?>
                                    <br>
                                    Seat: <?php echo $passenger['seat_number']; ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align: center; padding: 20px; color: #666;">No passenger details found.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>