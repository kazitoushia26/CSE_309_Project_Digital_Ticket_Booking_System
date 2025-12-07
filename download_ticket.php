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

// TCPDF path
$tcpdf_path = 'tcpdf/tcpdf.php';
if (!file_exists($tcpdf_path)) {
    die("Error: TCPDF library not found at: " . $tcpdf_path);
}

require_once($tcpdf_path);

// Create new PDF document
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Ticket Booking System');
$pdf->SetAuthor('Ticket System');
$pdf->SetTitle('Booking Ticket - ' . $booking_details['pnr_number']);
$pdf->SetSubject('Booking Confirmation');

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Set margins
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(TRUE, 15);

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 10);

// HTML content for the ticket - FIXED VERSION (no emoji issues)
$html = '
<style>
    .header {
        background-color: #28a745;
        color: white;
        padding: 10px;
        text-align: center;
        border-radius: 5px;
        margin-bottom: 10px;
    }
    .section {
        border: 1px solid #ddd;
        padding: 10px;
        margin-bottom: 10px;
        border-radius: 5px;
    }
    .row {
        margin-bottom: 5px;
    }
    .label {
        font-weight: bold;
        color: #666;
    }
    .value {
        color: #333;
    }
    .pnr {
        background-color: #667eea;
        color: white;
        padding: 8px;
        text-align: center;
        font-size: 16px;
        font-weight: bold;
        border-radius: 5px;
        margin: 10px 0;
    }
    .passenger {
        border: 1px solid #e1e5e9;
        padding: 8px;
        margin-bottom: 5px;
        border-radius: 3px;
        background-color: #f8f9fa;
    }
    h1 { font-size: 18px; margin: 0; }
    h2 { font-size: 14px; margin: 5px 0 10px 0; color: #666; }
    h3 { font-size: 12px; margin: 0 0 8px 0; color: #333; border-bottom: 1px solid #667eea; padding-bottom: 3px; }
    .icon { font-weight: bold; margin-right: 5px; }
</style>

<div class="header">
    <h1>BOOKING CONFIRMED</h1>
    <h2>Your ticket has been successfully booked</h2>
</div>

<div class="pnr">
    PNR NUMBER: ' . htmlspecialchars($booking_details['pnr_number']) . '
</div>

<div class="section">
    <h3>JOURNEY DETAILS</h3>
    <div class="row">
        <span class="label">Route:</span>
        <span class="value">' . htmlspecialchars($booking_details['source']) . ' - ' . htmlspecialchars($booking_details['destination']) . '</span>
    </div>
    <div class="row">
        <span class="label">Transport:</span>
        <span class="value">' . htmlspecialchars(strtoupper($booking_details['transport_type'])) . ' - ' . htmlspecialchars($booking_details['transport_number']) . '</span>
    </div>
    <div class="row">
        <span class="label">Departure:</span>
        <span class="value">' . htmlspecialchars(date('M j, Y g:i A', strtotime($booking_details['departure_time']))) . '</span>
    </div>
    <div class="row">
        <span class="label">Arrival:</span>
        <span class="value">' . htmlspecialchars(date('M j, Y g:i A', strtotime($booking_details['arrival_time']))) . '</span>
    </div>
    <div class="row">
        <span class="label">Class:</span>
        <span class="value">' . htmlspecialchars(strtoupper($booking_details['class_type'])) . '</span>
    </div>
</div>

<div class="section">
    <h3>PAYMENT DETAILS</h3>
    <div class="row">
        <span class="label">Total Amount:</span>
        <span class="value">$' . htmlspecialchars(number_format($booking_details['total_amount'], 2)) . '</span>
    </div>
    <div class="row">
        <span class="label">Payment Method:</span>
        <span class="value">' . htmlspecialchars(ucfirst($booking_details['payment_method'] ?? 'Card')) . '</span>
    </div>
    <div class="row">
        <span class="label">Transaction ID:</span>
        <span class="value">' . htmlspecialchars($booking_details['transaction_id']) . '</span>
    </div>
    <div class="row">
        <span class="label">Status:</span>
        <span class="value" style="color: #28a745;">Completed</span>
    </div>
</div>';

// Add passenger details if available
if(isset($booking_details['passengers']) && count($booking_details['passengers']) > 0) {
    $html .= '<div class="section">
        <h3>PASSENGER DETAILS</h3>';
    
    foreach($booking_details['passengers'] as $passenger) {
        $html .= '<div class="passenger">
            <strong>' . htmlspecialchars($passenger['passenger_name']) . '</strong> 
            (Age: ' . htmlspecialchars($passenger['passenger_age']) . ')<br>
            <small>Seat: ' . htmlspecialchars($passenger['seat_number']) . '</small>
        </div>';
    }
    
    $html .= '</div>';
}

// Add footer note
$html .= '
<div style="text-align: center; margin-top: 15px; padding: 10px; border-top: 1px solid #ddd; color: #666; font-size: 8px;">
    <p><strong>IMPORTANT NOTES:</strong></p>
    <p>• Please carry this ticket and a valid government-issued ID during your journey</p>
    <p>• Arrive at the boarding point at least 30 minutes before departure</p>
    <p>• Generated on: ' . htmlspecialchars(date('M j, Y g:i A')) . '</p>
</div>';

// Output HTML content
$pdf->writeHTML($html, true, false, true, false, '');

// Close and output PDF document
$pdf->Output('ticket-' . $booking_details['pnr_number'] . '.pdf', 'D');
exit;
?>