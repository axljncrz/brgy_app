<?php
// Path: brgy_app/php/api/super_admin/get_analytics.php

error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

// 1. Path Setup
$root = $_SERVER['DOCUMENT_ROOT'] . '/brgy_app';
if (file_exists($root . '/config/session.php')) {
    require_once $root . '/config/session.php';
    require_once $root . '/config/db.php';
} else {
    require_once __DIR__ . '/../../../config/session.php';
    require_once __DIR__ . '/../../../config/db.php';
}

// 2. Security Check
if (empty($_SESSION['account_id']) && empty($_SESSION['role'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $stats = [];
    $fee = 500;

    // ==========================================
    // 1. DASHBOARD CARDS DATA (Fixed SQL)
    // ==========================================
    
    // Card 1: Total Users
    // We assume the 'users' table contains only regular users
    $stats['total_users'] = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();

    // Card 2: Total Barangays
    // We query the 'barangays' table directly
    $stats['total_barangays'] = $conn->query("SELECT COUNT(*) FROM barangays")->fetchColumn();
    
    // Card 3: New Bookings (Created TODAY)
    $stats['new_bookings_today'] = $conn->query("SELECT COUNT(*) FROM reservations WHERE DATE(created_at) = CURDATE()")->fetchColumn();

    // Card 4: Total Revenue (Paid Reservations * Fee)
    $totalPaid = $conn->query("SELECT COUNT(*) FROM reservations WHERE payment_status = 'paid'")->fetchColumn();
    $stats['total_revenue'] = number_format($totalPaid * $fee, 2);

    // ==========================================
    // 2. CHART DATA (Last 12 Months)
    // ==========================================
    $months = [];
    $bookingsData = [];
    $cancellationsData = [];

    for ($i = 11; $i >= 0; $i--) {
        $monthStart = date('Y-m-01', strtotime("-$i months"));
        $monthEnd   = date('Y-m-t', strtotime("-$i months"));
        
        // Successful Bookings
        $q1 = $conn->prepare("SELECT COUNT(*) FROM reservations WHERE (status = 'approved' OR payment_status = 'paid') AND reservation_date BETWEEN ? AND ?");
        $q1->execute([$monthStart, $monthEnd]);
        $bookingsData[] = $q1->fetchColumn();

        // Cancellations
        $q2 = $conn->prepare("SELECT COUNT(*) FROM reservations WHERE (status = 'rejected' OR status = 'cancelled') AND reservation_date BETWEEN ? AND ?");
        $q2->execute([$monthStart, $monthEnd]);
        $cancellationsData[] = $q2->fetchColumn();

        $months[] = date('M', strtotime("-$i months"));
    }

    $stats['chart_data'] = [
        'labels' => $months,
        'bookings' => $bookingsData,
        'cancellations' => $cancellationsData
    ];

    echo json_encode(['success' => true, 'data' => $stats]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'System Error: ' . $e->getMessage()]);
}
?>