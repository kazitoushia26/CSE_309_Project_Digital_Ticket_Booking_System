<?php
// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Redirect to login if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

// Redirect to dashboard if not admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: ../dashboard.php");
        exit();
    }
}

// Get admin stats for dashboard
function getAdminStats($db) {
    $stats = [];
    
    // Total users
    $query = "SELECT COUNT(*) as total_users FROM users WHERE role = 'customer'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_users'];
    
    // Total bookings
    $query = "SELECT COUNT(*) as total_bookings FROM bookings";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_bookings'];
    
    // Total revenue
    $query = "SELECT COALESCE(SUM(total_amount), 0) as total_revenue FROM bookings";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'];
    
    // Total routes
    $query = "SELECT COUNT(*) as total_routes FROM routes";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_routes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_routes'];
    
    return $stats;
}
?>