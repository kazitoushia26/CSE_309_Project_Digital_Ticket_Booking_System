<?php
session_start();
require_once "../config/database.php";
require_once "../includes/auth.php";

requireAdmin();

$database = new Database();
$db = $database->getConnection();

$message = "";
$message_type = "";

// Handle user actions
if(isset($_GET['action'])){
    $user_id = $_GET['id'];
    
    switch($_GET['action']){
        case 'block':
            $query = "UPDATE users SET status = 'blocked' WHERE id = ?";
            $stmt = $db->prepare($query);
            if($stmt->execute([$user_id])){
                $message = "User blocked successfully!";
                $message_type = "success";
            } else {
                $message = "Failed to block user!";
                $message_type = "error";
            }
            break;
            
        case 'unblock':
            $query = "UPDATE users SET status = 'active' WHERE id = ?";
            $stmt = $db->prepare($query);
            if($stmt->execute([$user_id])){
                $message = "User activated successfully!";
                $message_type = "success";
            } else {
                $message = "Failed to activate user!";
                $message_type = "error";
            }
            break;
            
        case 'make_admin':
            $query = "UPDATE users SET role = 'admin' WHERE id = ?";
            $stmt = $db->prepare($query);
            if($stmt->execute([$user_id])){
                $message = "User promoted to admin successfully!";
                $message_type = "success";
            } else {
                $message = "Failed to promote user!";
                $message_type = "error";
            }
            break;
            
        case 'make_customer':
            // Prevent demoting yourself
            if($user_id == $_SESSION['user_id']){
                $message = "You cannot demote yourself!";
                $message_type = "error";
            } else {
                $query = "UPDATE users SET role = 'customer' WHERE id = ?";
                $stmt = $db->prepare($query);
                if($stmt->execute([$user_id])){
                    $message = "User demoted to customer successfully!";
                    $message_type = "success";
                } else {
                    $message = "Failed to demote user!";
                    $message_type = "error";
                }
            }
            break;
    }
}

// Get all users with booking counts
$query = "SELECT u.*, 
                 COUNT(b.id) as total_bookings,
                 COALESCE(SUM(b.total_amount), 0) as total_spent
          FROM users u 
          LEFT JOIN bookings b ON u.id = b.user_id 
          GROUP BY u.id 
          ORDER BY u.created_at DESC";
$users_stmt = $db->prepare($query);
$users_stmt->execute();
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user details for view mode
$view_user = null;
$user_bookings = [];
if(isset($_GET['view'])){
    $user_id = $_GET['view'];
    
    // Get user details
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
    $view_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($view_user){
        // Get user's bookings
        $query = "SELECT b.*, r.source, r.destination, s.transport_number, 
                         t.type_name as transport_type, s.departure_time
                  FROM bookings b 
                  JOIN schedules s ON b.schedule_id = s.id 
                  JOIN routes r ON s.route_id = r.id 
                  JOIN transport_types t ON s.transport_type_id = t.id 
                  WHERE b.user_id = ? 
                  ORDER BY b.booking_date DESC";
        $stmt = $db->prepare($query);
        $stmt->execute([$user_id]);
        $user_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>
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

        /* Users Table */
        .users-table {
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

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-blocked {
            background: #f8d7da;
            color: #721c24;
        }

        .role-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .role-admin {
            background: #667eea;
            color: white;
        }

        .role-customer {
            background: #6c757d;
            color: white;
        }

        .stats-badge {
            background: #e9ecef;
            color: #495057;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 500;
        }

        /* User Details Modal */
        .user-details {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 20px;
        }

        .user-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e1e5e9;
        }

        .user-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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

        .bookings-table {
            margin-top: 20px;
        }

        .no-users {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .no-users .icon {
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
            
            .action-buttons {
                flex-direction: column;
            }
            
            .user-info-grid {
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
            <li><a href="./users.php" class="active"><span class="icon">👥</span> Manage Users</a></li>
            <li><a href="./bookings.php"><span class="icon">🎫</span> View Bookings</a></li>
            <li><a href="./reports.php"><span class="icon">📈</span> Reports</a></li>
            <li><a href="../dashboard.php"><span class="icon">🔙</span> User Dashboard</a></li>
            <li><a href="../logout.php"><span class="icon">🚪</span> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <h1>Manage Users</h1>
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

        <!-- Users List -->
        <div class="users-table">
            <div class="section-title">
                <h2>All Users (<?php echo count($users); ?>)</h2>
            </div>
            
            <?php if(count($users) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Contact</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Bookings</th>
                            <th>Spent</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                    <br>
                                    <small>ID: <?php echo $user['id']; ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($user['email']); ?>
                                    <br>
                                    <small><?php echo $user['phone']; ?></small>
                                </td>
                                <td>
                                    <span class="role-badge role-<?php echo $user['role']; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $user['status']; ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="stats-badge">
                                        <?php echo $user['total_bookings']; ?> bookings
                                    </span>
                                </td>
                                <td>
                                    <span class="stats-badge">
                                        <?php echo number_format($user['total_spent']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="users.php?view=<?php echo $user['id']; ?>" class="btn btn-info btn-sm">View</a>
                                        
                                        <?php if($user['status'] == 'active'): ?>
                                            <a href="users.php?action=block&id=<?php echo $user['id']; ?>" class="btn btn-warning btn-sm" onclick="return confirm('Block this user?')">Block</a>
                                        <?php else: ?>
                                            <a href="users.php?action=unblock&id=<?php echo $user['id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Activate this user?')">Activate</a>
                                        <?php endif; ?>
                                        
                                       
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-users">
                    <div class="icon">👥</div>
                    <h3>No Users Found</h3>
                    <p>No users have registered yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- User Details Section -->
        <?php if($view_user): ?>
            <div class="user-details">
                <div class="user-header">
                    <h2>User Details: <?php echo htmlspecialchars($view_user['name']); ?></h2>
                    <a href="users.php" class="btn btn-secondary">Back to List</a>
                </div>

                <div class="user-info-grid">
                    <div class="info-item">
                        <div class="info-label">User ID</div>
                        <div class="info-value"><?php echo $view_user['id']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($view_user['name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email Address</div>
                        <div class="info-value"><?php echo htmlspecialchars($view_user['email']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Phone Number</div>
                        <div class="info-value"><?php echo $view_user['phone']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Account Role</div>
                        <div class="info-value">
                            <span class="role-badge role-<?php echo $view_user['role']; ?>">
                                <?php echo ucfirst($view_user['role']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Account Status</div>
                        <div class="info-value">
                            <span class="status-badge status-<?php echo $view_user['status']; ?>">
                                <?php echo ucfirst($view_user['status']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?php echo date('F j, Y g:i A', strtotime($view_user['created_at'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Last Updated</div>
                        <div class="info-value"><?php echo date('F j, Y g:i A', strtotime($view_user['updated_at'])); ?></div>
                    </div>
                </div>

                <!-- User's Bookings -->
                <div class="bookings-table">
                    <h3>Booking History (<?php echo count($user_bookings); ?>)</h3>
                    <?php if(count($user_bookings) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>PNR</th>
                                    <th>Route</th>
                                    <th>Transport</th>
                                    <th>Departure</th>
                                    <th>Amount</th>
                                    <th>Booking Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($user_bookings as $booking): ?>
                                    <tr>
                                        <td><?php echo $booking['pnr_number']; ?></td>
                                        <td><?php echo $booking['source']; ?> to <?php echo $booking['destination']; ?></td>
                                        <td>
                                            <span style="text-transform: uppercase;">
                                                <?php echo $booking['transport_type']; ?> - <?php echo $booking['transport_number']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($booking['departure_time'])); ?></td>
                                        <td class="price"><?php echo number_format($booking['total_amount']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; padding: 20px; color: #666;">No bookings found for this user.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>