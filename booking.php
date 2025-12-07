<?php
session_start();
if(!isset($_SESSION['logged_in'])){
    header("Location: login.php");
    exit();
}

require_once "config/database.php";
require_once "models/Booking.php";
require_once "models/Search.php";

$database = new Database();
$db = $database->getConnection();
$booking = new Booking($db);
$search = new Search($db);

// Check if schedule_id is provided
if(!isset($_GET['schedule_id']) || empty($_GET['schedule_id'])) {
    header("Location: search.php");
    exit();
}

$schedule_id = $_GET['schedule_id'];
$schedule_details = $booking->getScheduleDetails($schedule_id);

if(!$schedule_details) {
    die("Invalid schedule selected.");
}

// Calculate seat layout based on transport type
function generateSeatLayout($transport_type, $available_seats) {
    $seats = [];
    
    if($transport_type == 'bus') {
        // Bus layout: 2x2, 40 seats total
        $rows = 10;
        $cols = 4;
        $seat_number = 1;
        
        for($row = 1; $row <= $rows; $row++) {
            for($col = 1; $col <= $cols; $col++) {
                $seat_label = $row . chr(64 + $col);
                $seats[] = [
                    'number' => $seat_label,
                    'available' => $seat_number <= $available_seats,
                    'type' => ($col == 2 || $col == 3) ? 'aisle' : 'window'
                ];
                $seat_number++;
            }
        }
    } else {
        // Default layout for flights/trains
        for($i = 1; $i <= $available_seats; $i++) {
            $seats[] = [
                'number' => 'S' . $i,
                'available' => true,
                'type' => 'standard'
            ];
        }
    }
    
    return $seats;
}

$seat_layout = generateSeatLayout($schedule_details['transport_type'], $schedule_details['available_seats']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Tickets - Ticket Booking System</title>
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

        .booking-header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .booking-header h1 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }

        .journey-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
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
            font-size: 16px;
        }

        .price-highlight {
            font-size: 24px;
            font-weight: 700;
            color: #28a745;
        }

        .booking-sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        @media (max-width: 768px) {
            .booking-sections {
                grid-template-columns: 1fr;
            }
        }

        .section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .section h2 {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }

        .passenger-form {
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            font-size: 14px;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .seat-layout {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }

        .seat {
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .seat.available {
            background: #d4edda;
            border-color: #28a745;
        }

        .seat.available:hover {
            background: #c3e6cb;
            transform: scale(1.05);
        }

        .seat.selected {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .seat.unavailable {
            background: #f8d7da;
            border-color: #dc3545;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .seat.window {
            border-left: 4px solid #ffc107;
        }

        .seat.aisle {
            border-right: 4px solid #17a2b8;
        }

        .booking-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .summary-total {
            font-size: 18px;
            font-weight: 700;
            color: #28a745;
            border-top: 2px solid #dee2e6;
            padding-top: 10px;
            margin-top: 10px;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 20px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .passenger-count-selector {
            margin-bottom: 20px;
        }

        .passenger-count-selector label {
            font-weight: 500;
            margin-right: 10px;
        }

        .passenger-count-selector select {
            padding: 8px 12px;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
        }

        .selected-seats-display {
            background: #e9ecef;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .selected-seats-display h4 {
            margin-bottom: 10px;
            color: #333;
        }

        .seat-tag {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            margin: 2px;
            font-size: 12px;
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
                <a href="search.php">Search Tickets</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <!-- Booking Header -->
        <div class="booking-header">
            <h1>Complete Your Booking</h1>
            <div class="journey-details">
                <div class="detail-item">
                    <div class="detail-label">Route</div>
                    <div class="detail-value"><?php echo $schedule_details['source']; ?> to <?php echo $schedule_details['destination']; ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Transport</div>
                    <div class="detail-value"><?php echo strtoupper($schedule_details['transport_type']); ?> • <?php echo $schedule_details['transport_number']; ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Departure</div>
                    <div class="detail-value"><?php echo date('M j, Y g:i A', strtotime($schedule_details['departure_time'])); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Arrival</div>
                    <div class="detail-value"><?php echo date('M j, Y g:i A', strtotime($schedule_details['arrival_time'])); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Class</div>
                    <div class="detail-value"><?php echo strtoupper($schedule_details['class_type']); ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Price per ticket</div>
                    <div class="detail-value price-highlight"><?php echo number_format($schedule_details['price']); ?></div>
                </div>
            </div>
        </div>

        <form method="POST" action="payment.php" class="booking-sections">
            <!-- Buyer Details Section -->
            <div class="section">
                <h2>Buyer Information</h2>
                
                <div class="passenger-count-selector">
                    <label for="ticket_count">Number of Tickets:</label>
                    <select id="ticket_count" name="ticket_count" onchange="updateTicketCount()">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($i == 1) ? 'selected' : ''; ?>>
                                <?php echo $i; ?> Ticket<?php echo $i > 1 ? 's' : ''; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="passenger-form">
                    <div class="form-group">
                        <label for="buyer_name">Your Full Name</label>
                        <input type="text" id="buyer_name" name="buyer_name" required>
                    </div>
                    <div class="form-group">
                        <label for="buyer_email">Email Address</label>
                        <input type="email" id="buyer_email" name="buyer_email" required>
                    </div>
                    <div class="form-group">
                        <label for="buyer_phone">Phone Number</label>
                        <input type="tel" id="buyer_phone" name="buyer_phone" required>
                    </div>
                </div>
            </div>

            <!-- Seat Selection & Summary Section -->
            <div class="section">
                <h2>Seat Selection</h2>
                
                <div class="selected-seats-display">
                    <h4>Selected Seats (<span id="selected-count">0</span>/<span id="max-seats">1</span>)</h4>
                    <div id="selected-seats-list"></div>
                </div>
                
                <div class="seat-layout">
                    <?php foreach($seat_layout as $seat): ?>
                        <div class="seat <?php echo $seat['available'] ? 'available' : 'unavailable'; ?> <?php echo $seat['type']; ?>"
                             data-seat="<?php echo $seat['number']; ?>"
                             onclick="selectSeat(this)">
                            <?php echo $seat['number']; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="booking-summary">
                    <h3>Booking Summary</h3>
                    <div class="summary-item">
                        <span>Base Fare (x<span id="ticket-count-display">1</span>):</span>
                        <span><span id="base-fare"><?php echo number_format($schedule_details['price']); ?></span></span>
                    </div>
                    <div class="summary-item">
                        <span>Taxes & Fees:</span>
                        <span><span id="taxes"><?php echo number_format($schedule_details['price'] * 0.18); ?></span></span>
                    </div>
                    <div class="summary-item summary-total">
                        <span>Total Amount:</span>
                        <span><span id="total-amount"><?php echo number_format($schedule_details['price'] * 1.18); ?></span></span>
                    </div>
                </div>

                <!-- Hidden fields -->
                <input type="hidden" name="schedule_id" value="<?php echo $schedule_id; ?>">
                <input type="hidden" name="selected_seats" id="selected_seats" value="">

                <button type="submit" name="confirm_booking" class="btn">Proceed to Payment</button>
            </div>
        </form>
    </div>

    <script>
        let selectedSeats = [];
        const basePrice = <?php echo $schedule_details['price']; ?>;
        
        function updateTicketCount() {
            const ticketCount = document.getElementById('ticket_count').value;
            const ticketCountDisplay = document.getElementById('ticket-count-display');
            const maxSeatsDisplay = document.getElementById('max-seats');
            
            ticketCountDisplay.textContent = ticketCount;
            maxSeatsDisplay.textContent = ticketCount;
            
            // Clear excess seats if ticket count is reduced
            if(selectedSeats.length > ticketCount) {
                selectedSeats = selectedSeats.slice(0, ticketCount);
                updateSelectedSeatsDisplay();
                resetSeatSelection();
            }
            
            updatePrice();
        }
        
        function selectSeat(seatElement) {
            if(!seatElement.classList.contains('available')) return;
            
            const seatNumber = seatElement.getAttribute('data-seat');
            const ticketCount = document.getElementById('ticket_count').value;
            
            if(selectedSeats.includes(seatNumber)) {
                // Deselect seat
                selectedSeats = selectedSeats.filter(seat => seat !== seatNumber);
                seatElement.classList.remove('selected');
            } else {
                if(selectedSeats.length >= ticketCount) {
                    alert(`You can only select ${ticketCount} seat(s) for ${ticketCount} ticket(s)`);
                    return;
                }
                selectedSeats.push(seatNumber);
                seatElement.classList.add('selected');
            }
            
            updateSelectedSeatsDisplay();
            updateHiddenSeatsField();
        }
        
        function updateSelectedSeatsDisplay() {
            const selectedCount = document.getElementById('selected-count');
            const selectedSeatsList = document.getElementById('selected-seats-list');
            
            selectedCount.textContent = selectedSeats.length;
            selectedSeatsList.innerHTML = '';
            
            selectedSeats.forEach(seat => {
                const seatTag = document.createElement('span');
                seatTag.className = 'seat-tag';
                seatTag.textContent = seat;
                selectedSeatsList.appendChild(seatTag);
            });
        }
        
        function updateHiddenSeatsField() {
            document.getElementById('selected_seats').value = selectedSeats.join(',');
        }
        
        function resetSeatSelection() {
            // Reset all seat visual states
            document.querySelectorAll('.seat').forEach(seat => {
                seat.classList.remove('selected');
            });
            
            // Reselect the remaining seats
            selectedSeats.forEach(seatNumber => {
                const seatElement = document.querySelector(`.seat[data-seat="${seatNumber}"]`);
                if(seatElement) {
                    seatElement.classList.add('selected');
                }
            });
        }
        
        function updatePrice() {
            const ticketCount = document.getElementById('ticket_count').value;
            const baseFare = basePrice * ticketCount;
            const taxes = baseFare * 0.18;
            const totalAmount = baseFare + taxes;
            
            document.getElementById('base-fare').textContent = baseFare.toLocaleString();
            document.getElementById('taxes').textContent = taxes.toLocaleString();
            document.getElementById('total-amount').textContent = totalAmount.toLocaleString();
            
            // Update hidden total_amount field
            document.querySelector('input[name="total_amount"]').value = totalAmount;
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const totalAmountInput = document.createElement('input');
            totalAmountInput.type = 'hidden';
            totalAmountInput.name = 'total_amount';
            totalAmountInput.value = '<?php echo $schedule_details['price'] * 1.18; ?>';
            form.appendChild(totalAmountInput);
            
            updateSelectedSeatsDisplay();
            updateHiddenSeatsField();
        });
    </script>
</body>
</html>