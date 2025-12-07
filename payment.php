<?php
session_start();
if(!isset($_SESSION['logged_in'])){
    header("Location: login.php");
    exit();
}

require_once "config/database.php";
require_once "models/Booking.php";

$database = new Database();
$db = $database->getConnection();
$booking = new Booking($db);

// Check if booking data is posted
if($_POST && isset($_POST['process_payment'])) {
    $schedule_id = $_POST['schedule_id'];
    $ticket_count = $_POST['ticket_count'];
    $total_amount = $_POST['total_amount'];
    $payment_method = $_POST['payment_method'];
    $buyer_name = $_POST['buyer_name'];
    $buyer_email = $_POST['buyer_email'];
    $buyer_phone = $_POST['buyer_phone'];
    $selected_seats = $_POST['selected_seats'];
    
    // Create booking with payment
    $user_id = $_SESSION['user_id'];
    
    // Convert to array format that createBooking expects
    $passengers = [];
    $seats_array = $selected_seats ? explode(',', $selected_seats) : [];
    
    // Create passenger array for each ticket
    for($i = 0; $i < $ticket_count; $i++) {
        $passengers[] = [
            'name' => $buyer_name,
            'age' => 25, // Default age since we don't collect age in the form
            'seat' => isset($seats_array[$i]) ? $seats_array[$i] : 'A' . ($i + 1)
        ];
    }
    
    // DEBUG: Check what we're sending
    error_log("DEBUG - Creating booking with:");
    error_log("User ID: $user_id");
    error_log("Schedule ID: $schedule_id");
    error_log("Total Amount: $total_amount");
    error_log("Passengers: " . print_r($passengers, true));
    error_log("Payment Method: $payment_method");
    
    $result = $booking->createBooking($user_id, $schedule_id, $total_amount, $passengers, $payment_method);
    
    if($result) {
        header("Location: booking_confirmation.php?booking_id=" . $result['booking_id']);
        exit();
    } else {
        $error = "Payment failed! Please try again.";
    }
}

// If no POST data, redirect to search
if(!isset($_POST['ticket_count'])) {
    header("Location: search.php");
    exit();
}

$schedule_id = $_POST['schedule_id'] ?? '';
$schedule_details = $booking->getScheduleDetails($schedule_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Ticket Booking System</title>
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

        .logo a {
            color: white;
            text-decoration: none;
            font-size: 24px;
            font-weight: 700;
        }

        .logo span {
            color: #ffd700;
        }

        .container {
            max-width: 600px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .payment-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .payment-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            text-align: center;
        }

        .payment-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .amount-display {
            font-size: 36px;
            font-weight: 700;
            margin: 20px 0;
        }

        .payment-body {
            padding: 30px;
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

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin: 20px 0;
        }

        .payment-method {
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .payment-method:hover {
            border-color: #667eea;
        }

        .payment-method.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }

        .payment-method input {
            display: none;
        }

        .method-icon {
            font-size: 24px;
            margin-bottom: 8px;
        }

        .card-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .card-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
        }

        .btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 20px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            text-align: center;
        }

        .booking-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .summary-total {
            font-size: 18px;
            font-weight: 700;
            color: #28a745;
            border-top: 2px solid #dee2e6;
            padding-top: 10px;
            margin-top: 10px;
        }

        .buyer-info {
            background: #e9ecef;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .buyer-info h4 {
            margin-bottom: 10px;
            color: #333;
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
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <?php if(isset($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="payment-card">
            <div class="payment-header">
                <h1>Complete Payment</h1>
                <div class="amount-display">
                    ৳<?php echo number_format($_POST['total_amount'] ?? 0); ?>
                </div>
                <p>Secure payment • Instant confirmation</p>
            </div>

            <div class="payment-body">
                <!-- Booking Summary -->
                <div class="booking-summary">
                    <h3>Booking Summary</h3>
                    <?php if($schedule_details): ?>
                        <div class="summary-item">
                            <span>Route:</span>
                            <span><?php echo $schedule_details['source']; ?> to <?php echo $schedule_details['destination']; ?></span>
                        </div>
                        <div class="summary-item">
                            <span>Tickets:</span>
                            <span><?php echo $_POST['ticket_count']; ?> ticket(s)</span>
                        </div>
                        <div class="summary-item">
                            <span>Selected Seats:</span>
                            <span><?php echo $_POST['selected_seats']; ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="summary-item summary-total">
                        <span>Total Amount:</span>
                        <span>৳<?php echo number_format($_POST['total_amount'] ?? 0); ?></span>
                    </div>
                </div>

                <!-- Buyer Information -->
                <div class="buyer-info">
                    <h4>Buyer Information</h4>
                    <div class="summary-item">
                        <span>Name:</span>
                        <span><?php echo $_POST['buyer_name']; ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Email:</span>
                        <span><?php echo $_POST['buyer_email']; ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Phone:</span>
                        <span><?php echo $_POST['buyer_phone']; ?></span>
                    </div>
                </div>

                <form method="POST">
                    <!-- Hidden fields to preserve data -->
                    <input type="hidden" name="schedule_id" value="<?php echo $schedule_id; ?>">
                    <input type="hidden" name="ticket_count" value="<?php echo $_POST['ticket_count']; ?>">
                    <input type="hidden" name="total_amount" value="<?php echo $_POST['total_amount']; ?>">
                    <input type="hidden" name="buyer_name" value="<?php echo $_POST['buyer_name']; ?>">
                    <input type="hidden" name="buyer_email" value="<?php echo $_POST['buyer_email']; ?>">
                    <input type="hidden" name="buyer_phone" value="<?php echo $_POST['buyer_phone']; ?>">
                    <input type="hidden" name="selected_seats" value="<?php echo $_POST['selected_seats']; ?>">

                    <!-- Payment Method Selection -->
                    <div class="form-group">
                        <label>Select Payment Method</label>
                        <div class="payment-methods">
                            <label class="payment-method selected">
                                <input type="radio" name="payment_method" value="card" checked>
                                <div class="method-icon">💳</div>
                                <div>Credit/Debit Card</div>
                            </label>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="upi">
                                <div class="method-icon">📱</div>
                                <div>UPI</div>
                            </label>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="netbanking">
                                <div class="method-icon">🏦</div>
                                <div>Net Banking</div>
                            </label>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="wallet">
                                <div class="method-icon">👛</div>
                                <div>Wallet</div>
                            </label>
                        </div>
                    </div>

                    <!-- Card Details (shown by default) -->
                    <div class="card-details" id="cardDetails">
                        <div class="form-group">
                            <label>Card Number</label>
                            <input type="text" placeholder="1234 5678 9012 3456" value="4111 1111 1111 1111" readonly>
                        </div>
                        <div class="card-row">
                            <div class="form-group">
                                <label>Expiry Date</label>
                                <input type="text" placeholder="MM/YY" value="12/25" readonly>
                            </div>
                            <div class="form-group">
                                <label>CVV</label>
                                <input type="text" placeholder="123" value="123" readonly>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Cardholder Name</label>
                            <input type="text" placeholder="John Doe" value="Demo User" readonly>
                        </div>
                    </div>

                    <!-- Demo Note -->
                    <div style="text-align: center; color: #666; margin: 20px 0; padding: 15px; background: #fff3cd; border-radius: 6px;">
                        <strong>Demo Payment:</strong> This is a simulated payment. Click "Pay Now" to complete booking.
                    </div>

                    <button type="submit" name="process_payment" class="btn">
                        Pay ৳<?php echo number_format($_POST['total_amount'] ?? 0); ?> Now
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Simple payment method switcher
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.querySelectorAll('.payment-method').forEach(method => {
                    method.classList.remove('selected');
                });
                this.parentElement.classList.add('selected');
                
                // Show/hide card details based on selection
                const cardDetails = document.getElementById('cardDetails');
                if(this.value === 'card') {
                    cardDetails.style.display = 'block';
                } else {
                    cardDetails.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>