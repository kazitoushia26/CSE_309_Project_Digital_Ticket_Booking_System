<?php
session_start();
require_once "../config/database.php";
require_once "../includes/auth.php";

requireAdmin();

$database = new Database();
$db = $database->getConnection();

$message = "";
$message_type = "";

// Handle form actions
if($_POST){
    // Add new route
    if(isset($_POST['add_route'])){
        $source = trim($_POST['source']);
        $destination = trim($_POST['destination']);
        $distance = $_POST['distance_km'];
        
        // Check if route already exists
        $check_query = "SELECT id FROM routes WHERE source = ? AND destination = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$source, $destination]);
        
        if($check_stmt->rowCount() > 0){
            $message = "Route already exists!";
            $message_type = "error";
        } else {
            $query = "INSERT INTO routes (source, destination, distance_km) VALUES (?, ?, ?)";
            $stmt = $db->prepare($query);
            
            if($stmt->execute([$source, $destination, $distance])){
                $message = "Route added successfully!";
                $message_type = "success";
            } else {
                $message = "Failed to add route!";
                $message_type = "error";
            }
        }
    }
    
    // Update route
    if(isset($_POST['update_route'])){
        $route_id = $_POST['route_id'];
        $source = trim($_POST['source']);
        $destination = trim($_POST['destination']);
        $distance = $_POST['distance_km'];
        
        $query = "UPDATE routes SET source = ?, destination = ?, distance_km = ? WHERE id = ?";
        $stmt = $db->prepare($query);
        
        if($stmt->execute([$source, $destination, $distance, $route_id])){
            $message = "Route updated successfully!";
            $message_type = "success";
        } else {
            $message = "Failed to update route!";
            $message_type = "error";
        }
    }
}

// Delete route
if(isset($_GET['delete'])){
    $route_id = $_GET['delete'];
    
    // Check if route has schedules
    $check_query = "SELECT id FROM schedules WHERE route_id = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([$route_id]);
    
    if($check_stmt->rowCount() > 0){
        $message = "Cannot delete route! It has active schedules.";
        $message_type = "error";
    } else {
        $query = "DELETE FROM routes WHERE id = ?";
        $stmt = $db->prepare($query);
        
        if($stmt->execute([$route_id])){
            $message = "Route deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Failed to delete route!";
            $message_type = "error";
        }
    }
}

// Get all routes
$query = "SELECT * FROM routes ORDER BY source, destination";
$routes_stmt = $db->prepare($query);
$routes_stmt->execute();
$routes = $routes_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get route details for editing
$edit_route = null;
if(isset($_GET['edit'])){
    $route_id = $_GET['edit'];
    $query = "SELECT * FROM routes WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$route_id]);
    $edit_route = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Routes - Admin Panel</title>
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

        /* Form Styles */
        .form-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .form-container h2 {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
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
            padding: 10px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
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
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5a6fd8;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        /* Table Styles */
        .routes-table {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .routes-table h2 {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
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
        }

        .no-routes {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .no-routes .icon {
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
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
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
            <li><a href="index.php"><span class="icon">📊</span> Dashboard</a></li>
            <li><a href="./routes.php" class="active"><span class="icon">🛣️</span> Manage Routes</a></li>
            <li><a href="schedules.php"><span class="icon">⏰</span> Manage Schedules</a></li>
            <li><a href="users.php"><span class="icon">👥</span> Manage Users</a></li>
            <li><a href="bookings.php"><span class="icon">🎫</span> View Bookings</a></li>
            <li><a href="reports.php"><span class="icon">📈</span> Reports</a></li>
            <li><a href="../dashboard.php"><span class="icon">🔙</span> User Dashboard</a></li>
            <li><a href="../logout.php"><span class="icon">🚪</span> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <h1>Manage Routes</h1>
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

        <!-- Add/Edit Route Form -->
        <div class="form-container">
            <h2><?php echo $edit_route ? 'Edit Route' : 'Add New Route'; ?></h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="source">From City</label>
                        <input type="text" id="source" name="source" 
                               value="<?php echo $edit_route ? $edit_route['source'] : ''; ?>" 
                               placeholder="Enter departure city" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="destination">To City</label>
                        <input type="text" id="destination" name="destination" 
                               value="<?php echo $edit_route ? $edit_route['destination'] : ''; ?>" 
                               placeholder="Enter arrival city" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="distance_km">Distance (km)</label>
                        <input type="number" id="distance_km" name="distance_km" 
                               value="<?php echo $edit_route ? $edit_route['distance_km'] : ''; ?>" 
                               placeholder="Distance in kilometers" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <?php if($edit_route): ?>
                            <input type="hidden" name="route_id" value="<?php echo $edit_route['id']; ?>">
                            <button type="submit" name="update_route" class="btn btn-primary">Update Route</button>
                            <a href="./routes.php" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                            <button type="submit" name="add_route" class="btn btn-primary">Add Route</button>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- Routes List -->
        <div class="routes-table">
            <h2>All Routes (<?php echo count($routes); ?>)</h2>
            
            <?php if(count($routes) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Distance</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($routes as $route): ?>
                            <tr>
                                <td><?php echo $route['id']; ?></td>
                                <td><?php echo htmlspecialchars($route['source']); ?></td>
                                <td><?php echo htmlspecialchars($route['destination']); ?></td>
                                <td><?php echo number_format($route['distance_km']); ?> km</td>
                                <td><?php echo date('M j, Y', strtotime($route['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="./routes.php?edit=<?php echo $route['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <a href="./routes.php?delete=<?php echo $route['id']; ?>" 
                                           class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Are you sure you want to delete this route?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-routes">
                    <div class="icon">🛣️</div>
                    <h3>No Routes Found</h3>
                    <p>Add your first route using the form above.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-capitalize city names
        document.addEventListener('DOMContentLoaded', function() {
            const sourceInput = document.getElementById('source');
            const destinationInput = document.getElementById('destination');
            
            if(sourceInput) {
                sourceInput.addEventListener('blur', function() {
                    this.value = this.value.charAt(0).toUpperCase() + this.value.slice(1);
                });
            }
            
            if(destinationInput) {
                destinationInput.addEventListener('blur', function() {
                    this.value = this.value.charAt(0).toUpperCase() + this.value.slice(1);
                });
            }
        });
    </script>
</body>
</html>