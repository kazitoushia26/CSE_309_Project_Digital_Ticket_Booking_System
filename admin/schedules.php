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
    // Add new schedule
    if(isset($_POST['add_schedule'])){
        $route_id = $_POST['route_id'];
        $transport_type_id = $_POST['transport_type_id'];
        $transport_number = trim($_POST['transport_number']);
        $departure_time = $_POST['departure_time'];
        $arrival_time = $_POST['arrival_time'];
        $price = $_POST['price'];
        $total_seats = $_POST['total_seats'];
        $class_type = $_POST['class_type'];
        
        // Check if schedule already exists
        $check_query = "SELECT id FROM schedules WHERE route_id = ? AND transport_number = ? AND departure_time = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$route_id, $transport_number, $departure_time]);
        
        if($check_stmt->rowCount() > 0){
            $message = "Schedule already exists for this route and time!";
            $message_type = "error";
        } else {
            $query = "INSERT INTO schedules (route_id, transport_type_id, transport_number, departure_time, arrival_time, price, total_seats, available_seats, class_type) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            
            // Available seats same as total seats initially
            $available_seats = $total_seats;
            
            if($stmt->execute([$route_id, $transport_type_id, $transport_number, $departure_time, $arrival_time, $price, $total_seats, $available_seats, $class_type])){
                $message = "Schedule added successfully!";
                $message_type = "success";
            } else {
                $message = "Failed to add schedule!";
                $message_type = "error";
            }
        }
    }
    
    // Update schedule
    if(isset($_POST['update_schedule'])){
        $schedule_id = $_POST['schedule_id'];
        $route_id = $_POST['route_id'];
        $transport_type_id = $_POST['transport_type_id'];
        $transport_number = trim($_POST['transport_number']);
        $departure_time = $_POST['departure_time'];
        $arrival_time = $_POST['arrival_time'];
        $price = $_POST['price'];
        $total_seats = $_POST['total_seats'];
        $class_type = $_POST['class_type'];
        
        $query = "UPDATE schedules SET route_id = ?, transport_type_id = ?, transport_number = ?, departure_time = ?, arrival_time = ?, price = ?, total_seats = ?, class_type = ? WHERE id = ?";
        $stmt = $db->prepare($query);
        
        if($stmt->execute([$route_id, $transport_type_id, $transport_number, $departure_time, $arrival_time, $price, $total_seats, $class_type, $schedule_id])){
            $message = "Schedule updated successfully!";
            $message_type = "success";
        } else {
            $message = "Failed to update schedule!";
            $message_type = "error";
        }
    }
}

// Delete schedule
if(isset($_GET['delete'])){
    $schedule_id = $_GET['delete'];
    
    // Check if schedule has bookings
    $check_query = "SELECT id FROM bookings WHERE schedule_id = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([$schedule_id]);
    
    if($check_stmt->rowCount() > 0){
        $message = "Cannot delete schedule! It has active bookings.";
        $message_type = "error";
    } else {
        $query = "DELETE FROM schedules WHERE id = ?";
        $stmt = $db->prepare($query);
        
        if($stmt->execute([$schedule_id])){
            $message = "Schedule deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Failed to delete schedule!";
            $message_type = "error";
        }
    }
}

// Get all data needed
// Get routes for dropdown
$routes_query = "SELECT * FROM routes ORDER BY source, destination";
$routes_stmt = $db->prepare($routes_query);
$routes_stmt->execute();
$routes = $routes_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get transport types
$transport_types_query = "SELECT * FROM transport_types";
$transport_types_stmt = $db->prepare($transport_types_query);
$transport_types_stmt->execute();
$transport_types = $transport_types_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all schedules with route and transport info
$schedules_query = "SELECT s.*, r.source, r.destination, t.type_name as transport_type 
                   FROM schedules s 
                   JOIN routes r ON s.route_id = r.id 
                   JOIN transport_types t ON s.transport_type_id = t.id 
                   ORDER BY s.departure_time DESC";
$schedules_stmt = $db->prepare($schedules_query);
$schedules_stmt->execute();
$schedules = $schedules_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get schedule details for editing
$edit_schedule = null;
if(isset($_GET['edit'])){
    $schedule_id = $_GET['edit'];
    $query = "SELECT * FROM schedules WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$schedule_id]);
    $edit_schedule = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Schedules - Admin Panel</title>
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

        .form-group input, .form-group select {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        .schedules-table {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .schedules-table h2 {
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

        .no-schedules {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .no-schedules .icon {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .transport-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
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

        .seats-info {
            font-size: 12px;
            color: #666;
        }

        .price {
            font-weight: 600;
            color: #28a745;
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
            <li><a href="./routes.php"><span class="icon">🛣️</span> Manage Routes</a></li>
            <li><a href="schedules.php" class="active"><span class="icon">⏰</span> Manage Schedules</a></li>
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
            <h1>Manage Schedules</h1>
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

        <!-- Add/Edit Schedule Form -->
        <div class="form-container">
            <h2><?php echo $edit_schedule ? 'Edit Schedule' : 'Add New Schedule'; ?></h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="route_id">Route</label>
                        <select id="route_id" name="route_id" required>
                            <option value="">Select Route</option>
                            <?php foreach($routes as $route): ?>
                                <option value="<?php echo $route['id']; ?>" 
                                    <?php echo ($edit_schedule && $edit_schedule['route_id'] == $route['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($route['source']); ?> to <?php echo htmlspecialchars($route['destination']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="transport_type_id">Transport Type</label>
                        <select id="transport_type_id" name="transport_type_id" required>
                            <option value="">Select Type</option>
                            <?php foreach($transport_types as $type): ?>
                                <option value="<?php echo $type['id']; ?>" 
                                    <?php echo ($edit_schedule && $edit_schedule['transport_type_id'] == $type['id']) ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($type['type_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="transport_number">Transport Number</label>
                        <input type="text" id="transport_number" name="transport_number" 
                               value="<?php echo $edit_schedule ? $edit_schedule['transport_number'] : ''; ?>" 
                               placeholder="e.g., BUS001, AI202, RAJ123" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="departure_time">Departure Time</label>
                        <input type="datetime-local" id="departure_time" name="departure_time" 
                               value="<?php echo $edit_schedule ? date('Y-m-d\TH:i', strtotime($edit_schedule['departure_time'])) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="arrival_time">Arrival Time</label>
                        <input type="datetime-local" id="arrival_time" name="arrival_time" 
                               value="<?php echo $edit_schedule ? date('Y-m-d\TH:i', strtotime($edit_schedule['arrival_time'])) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Price ()</label>
                        <input type="number" id="price" name="price" 
                               value="<?php echo $edit_schedule ? $edit_schedule['price'] : ''; ?>" 
                               placeholder="Price per ticket" min="1" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="total_seats">Total Seats</label>
                        <input type="number" id="total_seats" name="total_seats" 
                               value="<?php echo $edit_schedule ? $edit_schedule['total_seats'] : ''; ?>" 
                               placeholder="Total available seats" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="class_type">Class Type</label>
                        <select id="class_type" name="class_type" required>
                            <option value="">Select Class</option>
                            <option value="economy" <?php echo ($edit_schedule && $edit_schedule['class_type'] == 'economy') ? 'selected' : ''; ?>>Economy</option>
                            <option value="business" <?php echo ($edit_schedule && $edit_schedule['class_type'] == 'business') ? 'selected' : ''; ?>>Business</option>
                            <option value="ac" <?php echo ($edit_schedule && $edit_schedule['class_type'] == 'ac') ? 'selected' : ''; ?>>AC</option>
                            <option value="non_ac" <?php echo ($edit_schedule && $edit_schedule['class_type'] == 'non_ac') ? 'selected' : ''; ?>>Non-AC</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <?php if($edit_schedule): ?>
                            <input type="hidden" name="schedule_id" value="<?php echo $edit_schedule['id']; ?>">
                            <button type="submit" name="update_schedule" class="btn btn-primary">Update Schedule</button>
                            <a href="schedules.php" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                            <button type="submit" name="add_schedule" class="btn btn-primary">Add Schedule</button>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- Schedules List -->
        <div class="schedules-table">
            <h2>All Schedules (<?php echo count($schedules); ?>)</h2>
            
            <?php if(count($schedules) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Route</th>
                            <th>Transport</th>
                            <th>Departure</th>
                            <th>Arrival</th>
                            <th>Price</th>
                            <th>Seats</th>
                            <th>Class</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($schedules as $schedule): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($schedule['source']); ?> to <?php echo htmlspecialchars($schedule['destination']); ?></strong>
                                </td>
                                <td>
                                    <div>
                                        <span class="transport-badge badge-<?php echo $schedule['transport_type']; ?>">
                                            <?php echo $schedule['transport_type']; ?>
                                        </span>
                                        <br>
                                        <small><?php echo $schedule['transport_number']; ?></small>
                                    </div>
                                </td>
                                <td><?php echo date('M j, Y g:i A', strtotime($schedule['departure_time'])); ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($schedule['arrival_time'])); ?></td>
                                <td class="price"><?php echo number_format($schedule['price']); ?></td>
                                <td>
                                    <div class="seats-info">
                                        <?php echo $schedule['available_seats']; ?> / <?php echo $schedule['total_seats']; ?>
                                        <br>
                                        <small>available</small>
                                    </div>
                                </td>
                                <td>
                                    <span style="text-transform: uppercase; font-size: 12px;">
                                        <?php echo $schedule['class_type']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="schedules.php?edit=<?php echo $schedule['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <a href="schedules.php?delete=<?php echo $schedule['id']; ?>" 
                                           class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Are you sure you want to delete this schedule?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-schedules">
                    <div class="icon">⏰</div>
                    <h3>No Schedules Found</h3>
                    <p>Add your first schedule using the form above.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Set minimum datetime to current time
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            const localDateTime = now.toISOString().slice(0, 16);
            
            const departureInput = document.getElementById('departure_time');
            const arrivalInput = document.getElementById('arrival_time');
            
            if(departureInput && !departureInput.value) {
                departureInput.min = localDateTime;
            }
            
            if(arrivalInput && !arrivalInput.value) {
                arrivalInput.min = localDateTime;
            }
            
            // Validate arrival time is after departure time
            if(departureInput && arrivalInput) {
                departureInput.addEventListener('change', function() {
                    arrivalInput.min = this.value;
                });
            }
        });
    </script>
</body>
</html>