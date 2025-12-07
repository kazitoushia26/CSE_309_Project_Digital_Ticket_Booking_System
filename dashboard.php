<?php
session_start();
if(!isset($_SESSION['logged_in'])){
    header("Location: login.php");
    exit();
}

// Redirect admin users to admin dashboard
if(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'){
    header("Location: admin/index.php");
    exit();
}

require_once "config/database.php";
require_once "models/Booking.php";

$database = new Database();
$db = $database->getConnection();
$booking = new Booking($db);

$message = "";
$message_type = "";

// Handle booking cancellation
if(isset($_GET['cancel_booking'])){
    $booking_id = $_GET['cancel_booking'];
    
    // Verify the booking belongs to the current user
    $query = "SELECT b.*, s.available_seats, s.id as schedule_id 
              FROM bookings b 
              JOIN schedules s ON b.schedule_id = s.id 
              WHERE b.id = ? AND b.user_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$booking_id, $_SESSION['user_id']]);
    $booking_details = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($booking_details){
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
            $stmt->execute([$passenger_count, $booking_details['schedule_id']]);
            
            $db->commit();
            $message = "Booking cancelled successfully! Refund will be processed within 3-5 business days.";
            $message_type = "success";
            
        } catch (Exception $e) {
            $db->rollBack();
            $message = "Failed to cancel booking: " . $e->getMessage();
            $message_type = "error";
        }
    } else {
        $message = "Booking not found or you don't have permission to cancel it!";
        $message_type = "error";
    }
}

// Handle profile update
if($_POST && isset($_POST['update_profile'])){
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    
    // Get current user data
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($user){
        $update_fields = [];
        $update_params = [];
        
        // Update name if changed
        if($name != $user['name']){
            $update_fields[] = "name = ?";
            $update_params[] = $name;
            $_SESSION['user_name'] = $name;
        }
        
        // Update phone if changed
        if($phone != $user['phone']){
            $update_fields[] = "phone = ?";
            $update_params[] = $phone;
        }
        
        // Update password if provided
        if(!empty($current_password) && !empty($new_password)){
            if(password_verify($current_password, $user['password'])){
                $update_fields[] = "password = ?";
                $update_params[] = password_hash($new_password, PASSWORD_DEFAULT);
            } else {
                $message = "Current password is incorrect!";
                $message_type = "error";
            }
        }
        
        // Perform update if there are changes
        if(!empty($update_fields) && empty($message)){
            $update_params[] = $_SESSION['user_id'];
            $query = "UPDATE users SET " . implode(", ", $update_fields) . ", updated_at = NOW() WHERE id = ?";
            $stmt = $db->prepare($query);
            
            if($stmt->execute($update_params)){
                $message = "Profile updated successfully!";
                $message_type = "success";
            } else {
                $message = "Failed to update profile!";
                $message_type = "error";
            }
        }
    }
}

// Get user's bookings
$user_bookings = $booking->getUserBookings($_SESSION['user_id']);
$bookings = $user_bookings->fetchAll(PDO::FETCH_ASSOC);

// Get user details
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$user_details = $stmt->fetch(PDO::FETCH_ASSOC);

// Calculate user stats
$total_bookings = count($bookings);
$upcoming_trips = 0;
$total_spent = 0;

foreach($bookings as $booking) {
    if($booking['booking_status'] == 'confirmed') {
        $total_spent += $booking['total_amount'];
        // Check if trip is upcoming (departure time is in future)
        if(strtotime($booking['departure_time']) > time()) {
            $upcoming_trips++;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Ticket Booking System</title>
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
        }

        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 15px 0;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
        }

        .logo span {
            color: #ffd700;
        }

        .nav-links {
            display: flex;
            gap: 20px;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s ease;
        }

        .nav-links a:hover, .nav-links a.active {
            background: rgba(255, 255, 255, 0.2);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .welcome-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            text-align: center;
        }

        .welcome-section h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 32px;
        }

        .welcome-section p {
            color: #666;
            font-size: 16px;
            line-height: 1.6;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            text-align: center;
            border-left: 4px solid #667eea;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            font-size: 40px;
            margin-bottom: 15px;
            color: #667eea;
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
            font-weight: 500;
        }

        /* Tabs Navigation */
        .tabs-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .tabs-header {
            display: flex;
            background: #f8f9fa;
            border-bottom: 1px solid #e1e5e9;
        }

        .tab-btn {
            padding: 15px 25px;
            background: none;
            border: none;
            font-size: 16px;
            font-weight: 500;
            color: #666;
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 3px solid transparent;
        }

        .tab-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
            background: white;
        }

        .tab-btn:hover {
            color: #667eea;
            background: white;
        }

        .tab-content {
            display: none;
            padding: 30px;
        }

        .tab-content.active {
            display: block;
        }

        /* Bookings Table */
        .bookings-table {
            width: 100%;
            border-collapse: collapse;
        }

        .bookings-table th,
        .bookings-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }

        .bookings-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .bookings-table tr:hover {
            background: #f8f9fa;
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

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .status-completed {
            background: #cce7ff;
            color: #004085;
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

        .btn-danger {
            background: #dc3545;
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

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        /* Profile Form */
        .profile-form {
            max-width: 600px;
            margin: 0 auto;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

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

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .action-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            border: 1px solid #f0f0f0;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .action-icon {
            font-size: 40px;
            margin-bottom: 15px;
            color: #667eea;
        }

        .action-card h3 {
            margin-bottom: 10px;
            color: #333;
            font-size: 18px;
        }

        .action-card p {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .tabs-header {
                flex-direction: column;
            }

            .tab-btn {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">Ticket<span>Book</span></div>
            <div class="nav-links">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="search.php">Search Tickets</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <h1>Welcome back, <?php echo $_SESSION['user_name']; ?>! 👋</h1>
            <p>Manage your bookings, update your profile, and plan your next journey with ease.</p>
        </div>

        <!-- Messages -->
        <?php if($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Quick Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">🎫</div>
                <div class="stat-number"><?php echo $total_bookings; ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🚀</div>
                <div class="stat-number"><?php echo $upcoming_trips; ?></div>
                <div class="stat-label">Upcoming Trips</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-number"><?php echo number_format($total_spent); ?></div>
                <div class="stat-label">Total Spent</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⭐</div>
                <div class="stat-number"><?php echo $total_bookings * 10; ?></div>
                <div class="stat-label">Loyalty Points</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <div class="action-card" onclick="showTab('bookings')">
                <div class="action-icon">📋</div>
                <h3>My Bookings</h3>
                <p>View and manage all your current and past bookings</p>
                <span class="btn btn-primary">Manage Bookings</span>
            </div>
            <div class="action-card" onclick="showTab('profile')">
                <div class="action-icon">👤</div>
                <h3>Profile Settings</h3>
                <p>Update your personal information and password</p>
                <span class="btn btn-primary">Edit Profile</span>
            </div>
            <div class="action-card" onclick="window.location.href='search.php'">
                <div class="action-icon">🔍</div>
                <h3>Book New Trip</h3>
                <p>Search and book buses, flights, or trains</p>
                <span class="btn btn-success">Search Tickets</span>
            </div>
        </div>

        <!-- Tabs Container -->
        <div class="tabs-container">
            <div class="tabs-header">
                <button class="tab-btn active" onclick="showTab('bookings')">My Bookings</button>
                <button class="tab-btn" onclick="showTab('profile')">Profile Settings</button>
            </div>

            <!-- Bookings Tab -->
            <div class="tab-content active" id="bookings-tab">
                <h2 style="margin-bottom: 20px; color: #333;">Your Booking History</h2>
                
                <?php if(count($bookings) > 0): ?>
                    <table class="bookings-table">
                        <thead>
                            <tr>
                                <th>PNR Number</th>
                                <th>Route</th>
                                <th>Transport</th>
                                <th>Departure</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($bookings as $booking): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $booking['pnr_number']; ?></strong>
                                        <br>
                                        <small><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></small>
                                    </td>
                                    <td>
                                        <?php echo $booking['source']; ?> to <?php echo $booking['destination']; ?>
                                    </td>
                                    <td>
                                        <?php echo strtoupper($booking['transport_type']); ?> 
                                        <br>
                                        <small><?php echo $booking['transport_number']; ?></small>
                                    </td>
                                    <td>
                                        <?php echo date('M j, g:i A', strtotime($booking['departure_time'])); ?>
                                    </td>
                                    <td style="font-weight: 600; color: #28a745;">
                                        <?php echo number_format($booking['total_amount']); ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $booking['booking_status']; ?>">
                                            <?php echo ucfirst($booking['booking_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px;">
                                            <a href="booking_confirmation.php?booking_id=<?php echo $booking['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                            <?php if($booking['booking_status'] == 'confirmed' && strtotime($booking['departure_time']) > time()): ?>
                                                <a href="dashboard.php?cancel_booking=<?php echo $booking['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to cancel this booking? Refund will be processed within 3-5 business days.')">Cancel</a>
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
                        <h3>No Bookings Yet</h3>
                        <p>You haven't made any bookings yet. Start your journey by searching for tickets!</p>
                        <a href="search.php" class="btn btn-primary" style="margin-top: 15px;">Search Tickets</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Profile Tab -->
            <div class="tab-content" id="profile-tab">
                <h2 style="margin-bottom: 20px; color: #333;">Profile Settings</h2>
                
                <form method="POST" class="profile-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user_details['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" value="<?php echo $user_details['email']; ?>" disabled style="background: #f8f9fa;">
                            <small style="color: #666; font-size: 12px;">Email cannot be changed</small>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="text" id="phone" name="phone" value="<?php echo $user_details['phone']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="member_since">Member Since</label>
                            <input type="text" id="member_since" value="<?php echo date('F j, Y', strtotime($user_details['created_at'])); ?>" disabled style="background: #f8f9fa;">
                        </div>
                    </div>

                    <h3 style="margin: 30px 0 20px 0; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px;">Change Password</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" placeholder="Enter current password">
                        </div>
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" placeholder="Enter new password">
                        </div>
                    </div>

                    <div class="form-group">
                        <small style="color: #666;">Leave password fields empty if you don't want to change your password.</small>
                    </div>

                    <button type="submit" name="update_profile" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 16px;">
                        Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Activate selected tab button
            event.currentTarget.classList.add('active');
        }

        // Set default tab based on URL hash
        document.addEventListener('DOMContentLoaded', function() {
            const hash = window.location.hash.substring(1);
            if (hash === 'profile') {
                showTab('profile');
            }
        });
    </script>
</body>
</html>