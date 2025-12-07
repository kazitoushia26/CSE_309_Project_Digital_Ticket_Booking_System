<?php
class Booking {
    private $conn;
    private $table_bookings = "bookings";
    private $table_passengers = "passengers";
    private $table_payments = "payments";
    private $table_schedules = "schedules";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new booking with simple payment
    public function createBooking($user_id, $schedule_id, $total_amount, $passengers, $payment_method = 'card') {
        try {
            $this->conn->beginTransaction();

            // Generate PNR number
            $pnr_number = $this->generatePNR();
            $transaction_id = 'TXN' . time() . rand(1000, 9999);

            // 1. Create booking record
            $query = "INSERT INTO " . $this->table_bookings . " 
                     (user_id, schedule_id, pnr_number, total_amount) 
                     VALUES (:user_id, :schedule_id, :pnr_number, :total_amount)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":schedule_id", $schedule_id);
            $stmt->bindParam(":pnr_number", $pnr_number);
            $stmt->bindParam(":total_amount", $total_amount);
            $stmt->execute();

            $booking_id = $this->conn->lastInsertId();

            // 2. Add passengers
            foreach ($passengers as $passenger) {
                $query = "INSERT INTO " . $this->table_passengers . " 
                         (booking_id, passenger_name, passenger_age, seat_number) 
                         VALUES (:booking_id, :passenger_name, :passenger_age, :seat_number)";
                
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":booking_id", $booking_id);
                $stmt->bindParam(":passenger_name", $passenger['name']);
                $stmt->bindParam(":passenger_age", $passenger['age']);
                $stmt->bindParam(":seat_number", $passenger['seat']);
                $stmt->execute();
            }

            // 3. Update available seats in schedule
            $query = "UPDATE " . $this->table_schedules . " 
                     SET available_seats = available_seats - :passenger_count 
                     WHERE id = :schedule_id";
            
            $stmt = $this->conn->prepare($query);
            $passenger_count = count($passengers);
            $stmt->bindParam(":passenger_count", $passenger_count);
            $stmt->bindParam(":schedule_id", $schedule_id);
            $stmt->execute();

            // 4. Create simple payment record (always succeeds in simulation)
            $query = "INSERT INTO " . $this->table_payments . " 
                     (booking_id, amount, payment_method, payment_status, transaction_id) 
                     VALUES (:booking_id, :amount, :payment_method, 'completed', :transaction_id)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":booking_id", $booking_id);
            $stmt->bindParam(":amount", $total_amount);
            $stmt->bindParam(":payment_method", $payment_method);
            $stmt->bindParam(":transaction_id", $transaction_id);
            $stmt->execute();

            $this->conn->commit();
            return [
                'booking_id' => $booking_id,
                'pnr_number' => $pnr_number,
                'transaction_id' => $transaction_id
            ];

        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Booking error: " . $e->getMessage());
            return false;
        }
    }

    // Generate unique PNR number
    private function generatePNR() {
        return strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
    }

    // Get schedule details for booking
    public function getScheduleDetails($schedule_id) {
        $query = "SELECT s.*, r.source, r.destination, t.type_name as transport_type
                  FROM " . $this->table_schedules . " s
                  INNER JOIN routes r ON s.route_id = r.id
                  INNER JOIN transport_types t ON s.transport_type_id = t.id
                  WHERE s.id = :schedule_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":schedule_id", $schedule_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get booking details with passengers and payment
    public function getBookingDetails($booking_id) {
        // Get booking main details
        $query = "SELECT b.*, r.source, r.destination, s.transport_number, 
                         s.departure_time, s.arrival_time, s.class_type,
                         t.type_name as transport_type,
                         p.payment_method, p.transaction_id
                  FROM " . $this->table_bookings . " b
                  INNER JOIN schedules s ON b.schedule_id = s.id
                  INNER JOIN routes r ON s.route_id = r.id
                  INNER JOIN transport_types t ON s.transport_type_id = t.id
                  LEFT JOIN payments p ON b.id = p.booking_id
                  WHERE b.id = :booking_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":booking_id", $booking_id);
        $stmt->execute();
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if($booking) {
            // Get passengers for this booking
            $query = "SELECT * FROM " . $this->table_passengers . " 
                     WHERE booking_id = :booking_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":booking_id", $booking_id);
            $stmt->execute();
            $booking['passengers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $booking;
    }

    // Get user's booking history
    public function getUserBookings($user_id) {
        $query = "SELECT b.*, r.source, r.destination, s.transport_number, 
                         s.departure_time, s.class_type, t.type_name as transport_type
                  FROM " . $this->table_bookings . " b
                  INNER JOIN schedules s ON b.schedule_id = s.id
                  INNER JOIN routes r ON s.route_id = r.id
                  INNER JOIN transport_types t ON s.transport_type_id = t.id
                  WHERE b.user_id = :user_id
                  ORDER BY b.booking_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        
        return $stmt;
    }
}
?>