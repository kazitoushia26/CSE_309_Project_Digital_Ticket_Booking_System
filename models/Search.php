<?php
class Search {
    private $conn;
    private $table_schedules = "schedules";
    private $table_routes = "routes";
    private $table_transport = "transport_types";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Search for available schedules
   // Search for available schedules
public function searchSchedules($source, $destination, $date, $transport_type = null) {
    $query = "SELECT 
                s.*, 
                r.source, 
                r.destination,
                t.type_name as transport_type_name
              FROM " . $this->table_schedules . " s
              INNER JOIN " . $this->table_routes . " r ON s.route_id = r.id
              INNER JOIN " . $this->table_transport . " t ON s.transport_type_id = t.id
              WHERE r.source = :source 
              AND r.destination = :destination
              AND DATE(s.departure_time) = :date
              AND s.available_seats > 0
              AND s.status = 'active'";

    // Add transport type filter if provided
    if ($transport_type && $transport_type != 'all') {
        $query .= " AND t.type_name = :transport_type";
    }

    $query .= " ORDER BY s.departure_time ASC";

    $stmt = $this->conn->prepare($query);

    // Bind parameters - use exact matching
    $stmt->bindValue(":source", $source, PDO::PARAM_STR);
    $stmt->bindValue(":destination", $destination, PDO::PARAM_STR);
    $stmt->bindValue(":date", $date, PDO::PARAM_STR);
    
    if ($transport_type && $transport_type != 'all') {
        $stmt->bindValue(":transport_type", $transport_type, PDO::PARAM_STR);
    }

    try {
        $stmt->execute();
        return $stmt;
    } catch (PDOException $e) {
        // For debugging - remove in production
        error_log("Search error: " . $e->getMessage());
        return false;
    }
}

    // Get all unique sources and destinations for autocomplete
    public function getCities() {
        $query = "SELECT DISTINCT source as city FROM " . $this->table_routes . "
                  UNION 
                  SELECT DISTINCT destination as city FROM " . $this->table_routes . "
                  ORDER BY city";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}
?>