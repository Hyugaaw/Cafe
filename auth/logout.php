<?php
session_start();
require '../koneksi.php';

// ===========================================
// FUNGSI LOG AKTIVITAS (COPY DARI DASHBOARD)
// ===========================================
function logActivity($user_id, $action, $description = '', $meta = []) {
    global $koneksi;
    
    // Dapatkan role user
    $query_role = "SELECT user_role FROM users WHERE user_id = ?";
    $stmt_role = mysqli_prepare($koneksi, $query_role);
    mysqli_stmt_bind_param($stmt_role, "i", $user_id);
    mysqli_stmt_execute($stmt_role);
    $result_role = mysqli_stmt_get_result($stmt_role);
    $user_data = mysqli_fetch_assoc($result_role);
    $user_role = $user_data ? $user_data['user_role'] : 'unknown';
    
    // Dapatkan IP address
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Konversi meta ke JSON jika ada
    $meta_json = !empty($meta) ? json_encode($meta) : null;
    
    // Insert ke activity_logs
    $query = "INSERT INTO activity_logs (user_id, user_role, action, description, ip_address, meta) 
              VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, "isssss", $user_id, $user_role, $action, $description, $ip_address, $meta_json);
    
    return mysqli_stmt_execute($stmt);
}

// CATAT LOG LOGOUT
if (isset($_SESSION['user_id'])) {
    logActivity(
        $_SESSION['user_id'], 
        'Logout dari Sistem', 
        'Pengguna keluar dari sistem Cafe Management',
        ['ip' => $_SERVER['REMOTE_ADDR']]
    );
}

// Hapus semua session
session_unset();
session_destroy();

// Redirect ke login
header('Location: login.php');
exit();
?>