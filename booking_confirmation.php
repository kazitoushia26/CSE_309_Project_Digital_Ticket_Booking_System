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

// Check if booking_id is provided
if(!isset($_GET['booking_id']) || empty($_GET['booking_id'])) {
    header("Location: dashboard.php");
    exit();
}

$booking_id = $_GET['booking_id'];
$booking_details = $booking->getBookingDetails($booking_id);

if(!$booking_details) {
    die("Booking not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation - Ticket Booking System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .confirmation-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 700px;
        }

        .confirmation-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }

        .confirmation-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .confirmation-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .confirmation-body {
            padding: 30px;
        }

        .booking-details, .payment-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #dee2e6;
        }

        .detail-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .detail-label {
            color: #666;
            font-weight: 500;
        }

        .detail-value {
            color: #333;
            font-weight: 600;
        }

        .pnr-number {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            font-size: 24px;
            font-weight: 700;
            text-align: center;
            margin: 20px 0;
        }

        .passengers-section {
            margin: 20px 0;
        }

        .passenger-card {
            background: white;
            border: 1px solid #e1e5e9;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 30px;
        }

        .ticket-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 20px 0;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
            display: block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        /* Print Styles */
        @media print {
            body {
                background: white !important;
                padding: 0 !important;
                display: block !important;
            }
            .confirmation-container {
                box-shadow: none !important;
                border-radius: 0 !important;
                max-width: none !important;
                margin: 0 !important;
            }
            .ticket-actions, .action-buttons {
                display: none !important;
            }
            .no-print {
                display: none !important;
            }
        }

        @media (max-width: 768px) {
            .action-buttons, .ticket-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <div class="confirmation-header">
            <div class="confirmation-icon">✅</div>
            <h1>Booking Confirmed!</h1>
            <p>Your tickets have been successfully booked</p>
        </div>
        
        <div class="confirmation-body">
            <!-- Download/Print Buttons -->
            <div class="ticket-actions no-print">
    <button onclick="printTicket()" class="btn btn-warning">
        🖨️ Print Ticket
    </button>
    <a href="download_ticket.php?booking_id=<?php echo $booking_id; ?>" class="btn btn-success" target="_blank">
        📥 Download PDF Ticket
    </a>
</div>
            <!-- Ticket Content for Download/Print -->
            <div id="ticket-content">
                <div class="pnr-number">
                    PNR: <?php echo $booking_details['pnr_number']; ?>
                </div>

                <div class="booking-details">
                    <h3>Journey Details</h3>
                    <div class="detail-row">
                        <span class="detail-label">Route:</span>
                        <span class="detail-value"><?php echo $booking_details['source']; ?> to <?php echo $booking_details['destination']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Transport:</span>
                        <span class="detail-value"><?php echo strtoupper($booking_details['transport_type']); ?> - <?php echo $booking_details['transport_number']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Departure:</span>
                        <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($booking_details['departure_time'])); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Arrival:</span>
                        <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($booking_details['arrival_time'])); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Class:</span>
                        <span class="detail-value"><?php echo strtoupper($booking_details['class_type']); ?></span>
                    </div>
                </div>

                <div class="payment-details">
                    <h3>Payment Details</h3>
                    <div class="detail-row">
                        <span class="detail-label">Total Amount:</span>
                        <span class="detail-value"><?php echo number_format($booking_details['total_amount'], 2); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Payment Method:</span>
                        <span class="detail-value"><?php echo ucfirst($booking_details['payment_method'] ?? 'Card'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Transaction ID:</span>
                        <span class="detail-value"><?php echo $booking_details['transaction_id']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Status:</span>
                        <span class="detail-value" style="color: #28a745;">Completed</span>
                    </div>
                </div>

                <?php if(isset($booking_details['passengers']) && count($booking_details['passengers']) > 0): ?>
                    <div class="passengers-section">
                        <h3>Passenger Details</h3>
                        <?php foreach($booking_details['passengers'] as $passenger): ?>
                            <div class="passenger-card">
                                <strong><?php echo htmlspecialchars($passenger['passenger_name']); ?></strong> 
                                (Age: <?php echo $passenger['passenger_age']; ?>)
                                <br>
                                <small>Seat: <?php echo $passenger['seat_number']; ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="action-buttons no-print">
                <a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                <a href="search.php" class="btn btn-secondary">Book More Tickets</a>
            </div>
        </div>
    </div>

    <script>
        function printTicket() {
            window.print();
        }

        function downloadTicket() {
            const ticketContent = document.getElementById('ticket-content').innerHTML;
            const bookingId = "<?php echo $booking_details['pnr_number']; ?>";
            const passengerName = "<?php echo isset($booking_details['passengers'][0]['passenger_name']) ? $booking_details['passengers'][0]['passenger_name'] : 'Passenger'; ?>";
            
            // Create a complete HTML document for download
            const fullHtml = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Ticket - <?php echo $booking_details['pnr_number']; ?></title>
                <style>
                    body { 
                        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                        margin: 20px; 
                        background: white;
                        color: #333;
                    }
                    .pnr-number {
                        background: #667eea;
                        color: white;
                        padding: 15px 25px;
                        border-radius: 25px;
                        font-size: 28px;
                        font-weight: 700;
                        text-align: center;
                        margin: 20px 0;
                    }
                    .booking-details, .payment-details {
                        background: #f8f9fa;
                        padding: 20px;
                        border-radius: 10px;
                        margin-bottom: 20px;
                        border: 1px solid #dee2e6;
                    }
                    .detail-row {
                        display: flex;
                        justify-content: space-between;
                        margin-bottom: 10px;
                        padding-bottom: 10px;
                        border-bottom: 1px solid #dee2e6;
                    }
                    .detail-row:last-child {
                        border-bottom: none;
                    }
                    .detail-label {
                        color: #666;
                        font-weight: 500;
                    }
                    .detail-value {
                        color: #333;
                        font-weight: 600;
                    }
                    .passenger-card {
                        background: white;
                        border: 1px solid #e1e5e9;
                        border-radius: 8px;
                        padding: 15px;
                        margin-bottom: 10px;
                    }
                    h3 {
                        color: #333;
                        margin-bottom: 15px;
                        border-bottom: 2px solid #667eea;
                        padding-bottom: 5px;
                    }
                </style>
            </head>
            <body>
                <div style="text-align: center; margin-bottom: 20px;">
                    <h1 style="color: #28a745;">Booking Confirmed</h1>
                    <p>Thank you for choosing our service!</p>
                </div>
                ${ticketContent}
                <div style="text-align: center; margin-top: 30px; color: #666; font-size: 14px;">
                    <p>Please carry this ticket and a valid ID during your journey</p>
                    <p>Generated on: ${new Date().toLocaleString()}</p>
                </div>
            </body>
            </html>
            `;
            
            const blob = new Blob([fullHtml], { type: 'text/html' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `ticket-${bookingId}.html`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }
    </script>
</body>
</html>