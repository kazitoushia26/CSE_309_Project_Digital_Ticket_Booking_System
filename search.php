<?php
session_start();
if(!isset($_SESSION['logged_in'])){
    header("Location: login.php");
    exit();
}

require_once "config/database.php";
require_once "models/Search.php";

$database = new Database();
$db = $database->getConnection();
$search = new Search($db);

// Get cities for autocomplete
$cities_stmt = $search->getCities();
$cities = [];
while ($row = $cities_stmt->fetch(PDO::FETCH_ASSOC)) {
    $cities[] = $row['city'];
}

// Default values
$source = $destination = $travel_date = $transport_type = '';
$results = [];
$has_searched = false;

// Handle search form submission
// Handle search form submission
if($_POST && isset($_POST['search'])){
    $source = $_POST['source'];
    $destination = $_POST['destination'];
    $travel_date = $_POST['travel_date'];
    $transport_type = $_POST['transport_type'];
    $has_searched = true;

    // ========== DEBUG CODE START ==========
    echo "<!-- DEBUG: Searching for $source to $destination on $travel_date -->";
    echo "<!-- DEBUG: Transport type: $transport_type -->";
    
    // Search for schedules
    $stmt = $search->searchSchedules($source, $destination, $travel_date, $transport_type);
    
    if($stmt) {
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<!-- DEBUG: Found " . count($results) . " results -->";
        
        // Show raw data for debugging
        if(count($results) > 0) {
            echo "<!-- DEBUG First result: " . htmlspecialchars(print_r($results[0], true)) . " -->";
        } else {
            echo "<!-- DEBUG: No results found -->";
            
            // Let's check what's actually in the database
            $debug_query = "SELECT r.source, r.destination, COUNT(s.id) as schedule_count 
                           FROM routes r 
                           LEFT JOIN schedules s ON r.id = s.route_id 
                           WHERE r.source = '$source' AND r.destination = '$destination' 
                           GROUP BY r.id";
            echo "<!-- DEBUG Query: $debug_query -->";
        }
    } else {
        echo "<!-- DEBUG: Search query failed -->";
        $results = [];
    }
    // ========== DEBUG CODE END ==========
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Tickets - Ticket Booking System</title>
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

        .logo a {
            color: white;
            text-decoration: none;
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

        .nav-links a:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .search-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .search-section h1 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
            font-size: 32px;
        }

        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-group input, .form-group select {
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .search-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .results-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .results-header {
            margin-bottom: 20px;
            text-align: center;
        }

        .results-header h2 {
            color: #333;
            margin-bottom: 10px;
        }

        .no-results {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .no-results .icon {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .result-card {
            border: 1px solid #e1e5e9;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .result-card:hover {
            border-color: #667eea;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 15px;
        }

        .transport-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .transport-icon {
            font-size: 24px;
            width: 40px;
            height: 40px;
            background: #667eea;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .route-info h3 {
            color: #333;
            margin-bottom: 5px;
        }

        .transport-type {
            color: #666;
            font-size: 14px;
        }

        .price {
            font-size: 24px;
            font-weight: 700;
            color: #28a745;
        }

        .card-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .detail-item {
            text-align: center;
        }

        .detail-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }

        .detail-value {
            font-weight: 600;
            color: #333;
        }

        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .seats-available {
            color: #28a745;
            font-weight: 500;
        }

        .book-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .book-btn:hover {
            background: #218838;
            transform: translateY(-1px);
        }

        @media (max-width: 768px) {
            .search-form {
                grid-template-columns: 1fr;
            }
            
            .card-header {
                flex-direction: column;
                align-items: start;
                gap: 15px;
            }
            
            .card-footer {
                flex-direction: column;
                gap: 15px;
                align-items: start;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <a href="dashboard.php">Ticket<span>Book</span></a>
            </div>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="search.php" style="background: rgba(255, 255, 255, 0.2);">Search Tickets</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <!-- Search Section -->
        <div class="search-section">
            <h1>Find Your Perfect Journey</h1>
            <form method="POST" class="search-form">
                <div class="form-group">
                    <label for="source">From</label>
                    <input type="text" id="source" name="source" list="cities" 
                           value="<?php echo htmlspecialchars($source); ?>" 
                           placeholder="Departure city" required>
                </div>
                
                <div class="form-group">
                    <label for="destination">To</label>
                    <input type="text" id="destination" name="destination" list="cities"
                           value="<?php echo htmlspecialchars($destination); ?>" 
                           placeholder="Arrival city" required>
                </div>
                
                <div class="form-group">
                    <label for="travel_date">Travel Date</label>
                    <input type="date" id="travel_date" name="travel_date" 
                           value="<?php echo htmlspecialchars($travel_date); ?>" 
                           min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="transport_type">Transport Type</label>
                    <select id="transport_type" name="transport_type">
                        <option value="all" <?php echo $transport_type == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="bus" <?php echo $transport_type == 'bus' ? 'selected' : ''; ?>>Bus</option>
                        <option value="air" <?php echo $transport_type == 'air' ? 'selected' : ''; ?>>Flight</option>
                        <option value="train" <?php echo $transport_type == 'train' ? 'selected' : ''; ?>>Train</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" name="search" class="search-btn">Search Tickets</button>
                </div>
            </form>

            <!-- Cities datalist for autocomplete -->
            <datalist id="cities">
                <?php foreach($cities as $city): ?>
                    <option value="<?php echo htmlspecialchars($city); ?>">
                <?php endforeach; ?>
            </datalist>
        </div>

        <!-- Results Section -->
        <?php if($has_searched): ?>
            <div class="results-section">
                <div class="results-header">
                    <h2>Available Journeys</h2>
                    <p>Found <?php echo count($results); ?> results for your search</p>
                </div>

                <?php if(empty($results)): ?>
                    <div class="no-results">
                        <div class="icon">🔍</div>
                        <h3>No journeys found</h3>
                        <p>Try adjusting your search criteria or travel date</p>
                    </div>
                <?php else: ?>
                    <?php foreach($results as $schedule): ?>
                        <div class="result-card">
                            <div class="card-header">
                                <div class="transport-info">
                                    <div class="transport-icon">
                                        <?php 
                                        $icon = '🚌';
                                        if($schedule['transport_type_name'] == 'air') $icon = '✈️';
                                        if($schedule['transport_type_name'] == 'train') $icon = '🚆';
                                        echo $icon;
                                        ?>
                                    </div>
                                    <div class="route-info">
                                        <h3><?php echo htmlspecialchars($schedule['source']); ?> to <?php echo htmlspecialchars($schedule['destination']); ?></h3>
                                        <div class="transport-type">
                                            <?php echo strtoupper(htmlspecialchars($schedule['transport_type_name'])); ?> • 
                                            <?php echo htmlspecialchars($schedule['transport_number']); ?> • 
                                            <?php echo ucfirst(htmlspecialchars($schedule['class_type'])); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-details">
                                <div class="detail-item">
                                    <div class="detail-label">Departure</div>
                                    <div class="detail-value"><?php echo date('h:i A', strtotime($schedule['departure_time'])); ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Arrival</div>
                                    <div class="detail-value"><?php echo date('h:i A', strtotime($schedule['arrival_time'])); ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Duration</div>
                                    <div class="detail-value">
                                        <?php
                                        $departure = new DateTime($schedule['departure_time']);
                                        $arrival = new DateTime($schedule['arrival_time']);
                                        $interval = $departure->diff($arrival);
                                        echo $interval->format('%hh %im');
                                        ?>
                                    </div>
                                </div>
                                <div class="detail-item" style="position: relative;">
                                    <div class="detail-label">Class</div>
                                    <div class="detail-value">
                                        <?php echo ucfirst(htmlspecialchars($schedule['class_type'])); ?>
                                        <div class="price" style="position: absolute; top: 0; right: 0; font-size: 20px; font-weight: 700; color: #28a745;">
                                            ৳<?php echo number_format($schedule['price']); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-footer">
                                <div class="seats-available">
                                    <?php echo $schedule['available_seats']; ?> seats available
                                </div>
                                <a href="booking.php?schedule_id=<?php echo $schedule['id']; ?>" class="book-btn">
                                    Book Now
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Set minimum date to today
        document.getElementById('travel_date').min = new Date().toISOString().split('T')[0];
        
        // Simple autocomplete enhancement
        const cities = <?php echo json_encode($cities); ?>;
    </script>
</body>
</html>