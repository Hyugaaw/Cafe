<?php
session_start();
require '../koneksi.php';

// Cek apakah sudah login dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Set header untuk JSON response
header('Content-Type: application/json');

// Ambil data dari request
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['action'])) {
    echo json_encode(['success' => false, 'message' => 'Action tidak ditemukan']);
    exit();
}

$action = $input['action'];

if ($action === 'delete_all') {
    // Hapus semua log
    $query = "DELETE FROM activity_logs";
    $result = mysqli_query($koneksi, $query);
    
    if ($result) {
        // Reset auto increment
        mysqli_query($koneksi, "ALTER TABLE activity_logs AUTO_INCREMENT = 1");
        
        // Log aktivitas penghapusan
        $log_query = "INSERT INTO activity_logs (user_id, user_role, action, description, ip_address, activity_date) 
                      VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = mysqli_prepare($koneksi, $log_query);
        $action_text = "Hapus Semua Log";
        $description = "Menghapus semua log aktivitas sistem";
        $ip_address = $_SERVER['REMOTE_ADDR'];
        mysqli_stmt_bind_param($stmt, "issss", $_SESSION['user_id'], $_SESSION['role'], $action_text, $description, $ip_address);
        mysqli_stmt_execute($stmt);
        
        echo json_encode(['success' => true, 'message' => 'Semua log berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus log: ' . mysqli_error($koneksi)]);
    }
    
} elseif ($action === 'delete_single') {
    // Hapus log tertentu
    if (!isset($input['log_id'])) {
        echo json_encode(['success' => false, 'message' => 'Log ID tidak ditemukan']);
        exit();
    }
    
    $log_id = intval($input['log_id']);
    
    // Ambil data log sebelum dihapus untuk logging
    $query_get = "SELECT l.*, u.full_name FROM activity_logs l 
                  JOIN users u ON l.user_id = u.user_id 
                  WHERE l.log_id = ?";
    $stmt_get = mysqli_prepare($koneksi, $query_get);
    mysqli_stmt_bind_param($stmt_get, "i", $log_id);
    mysqli_stmt_execute($stmt_get);
    $result_get = mysqli_stmt_get_result($stmt_get);
    $log_data = mysqli_fetch_assoc($result_get);
    
    // Hapus log
    $query = "DELETE FROM activity_logs WHERE log_id = ?";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, "i", $log_id);
    $result = mysqli_stmt_execute($stmt);
    
    if ($result) {
        // Log aktivitas penghapusan
        if ($log_data) {
            $log_query = "INSERT INTO activity_logs (user_id, user_role, action, description, ip_address, activity_date) 
                          VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt_log = mysqli_prepare($koneksi, $log_query);
            $action_text = "Hapus Log Aktivitas";
            $description = "Menghapus log aktivitas: " . $log_data['action'] . " oleh " . $log_data['full_name'];
            $ip_address = $_SERVER['REMOTE_ADDR'];
            mysqli_stmt_bind_param($stmt_log, "issss", $_SESSION['user_id'], $_SESSION['role'], $action_text, $description, $ip_address);
            mysqli_stmt_execute($stmt_log);
        }
        
        echo json_encode(['success' => true, 'message' => 'Log berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus log: ' . mysqli_error($koneksi)]);
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'Action tidak valid']);
}
?>