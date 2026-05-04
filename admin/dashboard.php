<?php
session_start();
require '../koneksi.php';

// Cek apakah sudah login dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

// ===========================================
// FUNGSI LOG AKTIVITAS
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

// ===========================================
// LOG AKTIVITAS AKSES DASHBOARD (HANYA SEKALI PER SESI)
// ===========================================
// Hanya catat jika belum pernah dicatat dalam sesi ini
if (!isset($_SESSION['dashboard_logged'])) {
    logActivity(
        $_SESSION['user_id'], 
        'Akses Dashboard Admin', 
        'Mengakses halaman dashboard administrator',
        ['page' => 'dashboard.php', 'ip' => $_SERVER['REMOTE_ADDR']]
    );
    // Tandai bahwa aktivitas dashboard sudah dicatat
    $_SESSION['dashboard_logged'] = true;
}

// ===========================================
// HANDLE POST REQUEST - TAMBAH PENGGUNA
// ===========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $full_name = mysqli_real_escape_string($koneksi, $_POST['full_name']);
    $phone = mysqli_real_escape_string($koneksi, $_POST['phone']);
    $user_role = mysqli_real_escape_string($koneksi, $_POST['user_role']);
    
    $query = "INSERT INTO users (username, password_hash, full_name, phone, user_role, join_date) 
              VALUES (?, ?, ?, ?, ?, CURDATE())";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, "sssss", $username, $password, $full_name, $phone, $user_role);
    
    if (mysqli_stmt_execute($stmt)) {
        // CATAT LOG: Tambah Pengguna (ini penting, jadi tetap dicatat)
        logActivity(
            $_SESSION['user_id'], 
            'Tambah Pengguna Baru', 
            'Menambahkan pengguna: ' . $username . ' dengan role ' . $user_role,
            ['username' => $username, 'role' => $user_role, 'full_name' => $full_name]
        );
        
        echo "<script>alert('Pengguna berhasil ditambahkan!'); window.location.href='dashboard.php';</script>";
    } else {
        echo "<script>alert('Gagal menambahkan pengguna!');</script>";
    }
}

// ===========================================
// AMBIL STATISTIK DASHBOARD
// ===========================================
$stats = [];

$query_pengguna = "SELECT COUNT(*) as total FROM users";
$result_pengguna = mysqli_query($koneksi, $query_pengguna);
$stats['pengguna'] = mysqli_fetch_assoc($result_pengguna)['total'];

$query_menu = "SELECT COUNT(*) as total FROM menu_items";
$result_menu = mysqli_query($koneksi, $query_menu);
$stats['menu'] = mysqli_fetch_assoc($result_menu)['total'];

$query_transaksi = "SELECT COUNT(*) as total FROM transactions";
$result_transaksi = mysqli_query($koneksi, $query_transaksi);
$stats['transaksi'] = mysqli_fetch_assoc($result_transaksi)['total'];

// ===========================================
// AMBIL ACTIVITY LOG HANYA UNTUK LOGIN DAN LOGOUT
// ===========================================
$query_logs = "SELECT u.user_id, u.full_name, u.username, u.user_role, l.action, l.description, l.activity_date, l.log_id
               FROM activity_logs l 
               JOIN users u ON l.user_id = u.user_id 
               WHERE (l.action LIKE '%login%' OR l.action LIKE '%logout%' OR l.action LIKE '%Login%' OR l.action LIKE '%Logout%' OR l.action LIKE '%keluar%' OR l.action LIKE '%masuk%')
               ORDER BY l.activity_date DESC
               LIMIT 50"; // Limit untuk pagination
$result_logs = mysqli_query($koneksi, $query_logs);
$activity_logs = [];
while ($row = mysqli_fetch_assoc($result_logs)) {
    $activity_logs[] = $row;
}

// Hitung total activity log HANYA untuk login/logout
$query_total_logs = "SELECT COUNT(*) as total FROM activity_logs 
                     WHERE action LIKE '%login%' OR action LIKE '%logout%' OR action LIKE '%Login%' OR action LIKE '%Logout%' OR action LIKE '%keluar%' OR action LIKE '%masuk%'";
$result_total_logs = mysqli_query($koneksi, $query_total_logs);
$stats['logs'] = mysqli_fetch_assoc($result_total_logs)['total'];

// Hitung user by role
$query_admin = "SELECT COUNT(*) as total FROM users WHERE user_role = 'admin'";
$result_admin = mysqli_query($koneksi, $query_admin);
$admin_count = mysqli_fetch_assoc($result_admin)['total'];

$query_customer = "SELECT COUNT(*) as total FROM users WHERE user_role = 'customer'";
$result_customer = mysqli_query($koneksi, $query_customer);
$customer_count = mysqli_fetch_assoc($result_customer)['total'];

$query_seller = "SELECT COUNT(*) as total FROM users WHERE user_role = 'seller'";
$result_seller = mysqli_query($koneksi, $query_seller);
$seller_count = mysqli_fetch_assoc($result_seller)['total'];

// ===========================================
// STATISTIK LOG PER ROLE HANYA UNTUK LOGIN/LOGOUT
// ===========================================
$stats_query = "SELECT u.user_role, COUNT(l.log_id) as total 
                FROM activity_logs l 
                JOIN users u ON l.user_id = u.user_id 
                WHERE (l.action LIKE '%login%' OR l.action LIKE '%logout%' OR l.action LIKE '%Login%' OR l.action LIKE '%Logout%' OR l.action LIKE '%keluar%' OR l.action LIKE '%masuk%')
                GROUP BY u.user_role 
                ORDER BY total DESC";
$stats_result = mysqli_query($koneksi, $stats_query);

$log_stats = [];
$total_logs_count = 0;
while ($row = mysqli_fetch_assoc($stats_result)) {
    $log_stats[$row['user_role']] = $row['total'];
    $total_logs_count += $row['total'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Cafe Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        /* ... CSS yang sama seperti sebelumnya ... */
        :root {
            --primary-50: #fefce8;
            --primary-100: #fef9c3;
            --primary-200: #fef08a;
            --primary-300: #fde047;
            --primary-400: #facc15;
            --primary-500: #eab308;
            --primary-600: #ca8a04;
            --primary-700: #a16207;
            --primary-800: #854d0e;
            --primary-900: #713f12;
        }
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        .heading-font {
            font-family: 'Playfair Display', serif;
        }
        
        .bg-gradient-cafe {
            background: linear-gradient(135deg, #8B4513 0%, #A0522D 25%, #D2691E 50%, #CD853F 75%, #F4A460 100%);
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .stat-card {
            background: linear-gradient(135deg, #fff 0%, #fefce8 100%);
            border: 1px solid rgba(234, 179, 8, 0.2);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(139, 69, 19, 0.1);
            border-color: rgba(234, 179, 8, 0.4);
        }
        
        .menu-card {
            background: linear-gradient(135deg, #fff 0%, #fffaf0 100%);
            border: 1px solid rgba(253, 224, 71, 0.2);
        }
        
        .sidebar-link {
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .sidebar-link:hover {
            background: linear-gradient(90deg, rgba(234, 179, 8, 0.1) 0%, rgba(234, 179, 8, 0.05) 100%);
            transform: translateX(5px);
        }
        
        .sidebar-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: var(--primary-600);
            transform: translateX(-10px);
            transition: transform 0.3s ease;
        }
        
        .sidebar-link.active::before {
            transform: translateX(0);
        }
        
        .animate-fade-in {
            animation: fadeIn 0.5s ease-out;
        }
        
        .animate-slide-up {
            animation: slideUp 0.5s ease-out;
        }
        
        .animate-pulse-gold {
            animation: pulseGold 2s infinite;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        @keyframes pulseGold {
            0%, 100% { box-shadow: 0 0 0 0 rgba(234, 179, 8, 0.4); }
            50% { box-shadow: 0 0 0 10px rgba(234, 179, 8, 0); }
        }
        
        .role-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .role-admin {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: white;
        }
        
        .role-seller {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }
        
        .role-customer {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .modal-overlay {
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }
        
        .modal-content {
            animation: modalSlide 0.3s ease-out;
        }
        
        @keyframes modalSlide {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .floating-coffee {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        /* Log Statistics */
        .log-statistics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .log-stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            border-left: 5px solid;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
        }

        .log-stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.08);
        }

        .log-stat-card.admin-stat {
            border-left-color: #8b5cf6;
        }

        .log-stat-card.seller-stat {
            border-left-color: #f59e0b;
        }

        .log-stat-card.customer-stat {
            border-left-color: #10b981;
        }

        .log-stat-card.total-stat {
            border-left-color: #ca8a04;
        }

        .log-stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }

        .log-stat-card.admin-stat .log-stat-icon {
            background: #ede9fe;
            color: #8b5cf6;
        }

        .log-stat-card.seller-stat .log-stat-icon {
            background: #fef3c7;
            color: #f59e0b;
        }

        .log-stat-card.customer-stat .log-stat-icon {
            background: #d1fae5;
            color: #10b981;
        }

        .log-stat-card.total-stat .log-stat-icon {
            background: #fef9c3;
            color: #ca8a04;
        }

        .log-stat-content {
            flex: 1;
        }

        .log-stat-label {
            font-size: 13px;
            color: #718096;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .log-stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #1a202c;
        }

        /* Search Bar */
        .search-aktivitas-wrapper {
            position: relative;
            width: 100%;
            max-width: 420px;
        }

        .search-aktivitas-wrapper .ikon-search {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            font-size: 15px;
            pointer-events: none;
            transition: color 0.2s;
        }

        .search-aktivitas-wrapper:focus-within .ikon-search {
            color: #ca8a04;
        }

        .search-aktivitas {
            width: 100%;
            padding: 10px 38px 10px 40px;
            border: 2px solid #fef08a;
            border-radius: 8px;
            font-size: 14px;
            color: #854d0e;
            background: #fffbeb;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .search-aktivitas::placeholder {
            color: #d97706;
        }

        .search-aktivitas:focus {
            border-color: #ca8a04;
            box-shadow: 0 0 0 3px rgba(202, 138, 4, 0.1);
        }

        .btn-clear-search {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #d97706;
            font-size: 16px;
            cursor: pointer;
            width: 24px;
            height: 24px;
            display: none;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: color 0.15s, background 0.15s;
            line-height: 1;
            padding: 0;
        }

        .btn-clear-search:hover {
            color: #854d0e;
            background: #fef3c7;
        }

        .btn-clear-search.visible {
            display: flex;
        }

        .info-pencarian {
            font-size: 13px;
            color: #a16207;
            margin-top: 10px;
            min-height: 18px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .info-pencarian .kata-carian {
            color: #854d0e;
            font-weight: 600;
        }

        .info-pencarian .jumlah-hasil {
            color: #ca8a04;
            font-weight: 600;
        }

        /* Pagination */
        .pagination {
            display: flex;
            gap: 8px;
            align-items: center;
            justify-content: center;
            margin-top: 16px;
            flex-wrap: wrap;
        }

        .pagination a,
        .pagination span.page-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            text-decoration: none;
            font-weight: 500;
            font-size: 16px;
            transition: all 0.12s ease;
            color: #d97706;
            background: transparent;
        }

        .pagination a {
            cursor: pointer;
        }

        .pagination a:hover {
            background: rgba(202,138,4,0.1);
            color: #854d0e;
            font-weight: 600;
            transform: translateY(-2px);
        }

        .pagination .page-num[aria-label="Previous"],
        .pagination .page-num[aria-label="Next"] {
            font-size: 24px;
            font-weight: 600;
        }

        .pagination span.page-current {
            background: linear-gradient(135deg, #ca8a04 0%, #a16207 100%);
            color: #fff;
            font-weight: 700;
            font-size: 18px;
            box-shadow: 0 6px 14px rgba(202,138,4,0.3);
        }

        .pagination .ellipsis {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            color: #d97706;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.15s ease;
            user-select: none;
        }

        .pagination .ellipsis:hover {
            background: rgba(202,138,4,0.1);
            color: #854d0e;
        }

        /* Delete Button */
        .btn-delete-log {
            background: #fee2e2;
            color: #dc2626;
            border: none;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-delete-log:hover {
            background: #fecaca;
            color: #b91c1c;
        }

        .btn-delete-all-logs {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            box-shadow: 0 4px 10px rgba(220, 38, 38, 0.2);
        }

        .btn-delete-all-logs:hover {
            background: linear-gradient(135deg, #b91c1c 0%, #991b1b 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(220, 38, 38, 0.3);
        }

        /* Modal Go-to-Page */
        .modal-goto-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9998;
            animation: overlayFade 200ms ease forwards;
        }

        .modal-goto {
            background: #fff;
            border-radius: 12px;
            padding: 24px 28px;
            width: 300px;
            max-width: calc(100% - 40px);
            box-shadow: 0 16px 48px rgba(10,10,20,0.2);
            animation: modalPop 280ms cubic-bezier(.2,.9,.3,1) forwards;
            transform: translateY(-8px) scale(0.96);
            opacity: 0;
        }

        @keyframes overlayFade {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes modalPop {
            to { transform: translateY(0) scale(1); opacity: 1; }
        }

        .modal-goto h4 {
            color: #854d0e;
            font-size: 16px;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .modal-goto p {
            color: #a16207;
            font-size: 13px;
            margin-bottom: 14px;
        }

        .modal-goto input[type="text"] {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #fef08a;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            color: #854d0e;
            outline: none;
            transition: border-color 0.2s;
            -moz-appearance: textfield;
        }

        .modal-goto input[type="text"]:focus {
            border-color: #ca8a04;
        }

        .modal-goto-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 18px;
        }

        .modal-goto .btn-cancel {
            background: #fef3c7;
            color: #a16207;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.15s;
        }

        .modal-goto .btn-cancel:hover {
            background: #fde68a;
        }

        .modal-goto .btn-go {
            background: linear-gradient(135deg, #ca8a04 0%, #a16207 100%);
            color: #fff;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
            box-shadow: 0 4px 10px rgba(202,138,4,0.2);
        }

        .modal-goto .btn-go:hover {
            background: linear-gradient(135deg, #a16207 0%, #854d0e 100%);
        }

        @media (max-width: 768px) {
            .log-statistics {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }

            .log-stat-card {
                padding: 16px;
                gap: 12px;
            }

            .log-stat-icon {
                width: 44px;
                height: 44px;
                font-size: 20px;
            }

            .log-stat-value {
                font-size: 24px;
            }

            .log-stat-label {
                font-size: 12px;
            }

            .search-aktivitas-wrapper {
                max-width: 100%;
            }
        }

        @media (max-width: 480px) {
            .log-statistics {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .log-stat-card {
                padding: 14px;
            }

            .log-stat-icon {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }

            .log-stat-value {
                font-size: 20px;
            }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-amber-50 to-yellow-50 min-h-screen">
    <!-- Floating Coffee Elements -->
    <div class="fixed bottom-20 left-10 z-0">
        <div class="text-4xl text-amber-600/20 floating-coffee" style="animation-delay: 1s;">☕</div>
    </div>
    
    <!-- Main Container -->
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-white/95 shadow-xl z-10">
            <!-- Sidebar Header -->
            <div class="p-6 border-b border-amber-100">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-full bg-gradient-cafe flex items-center justify-center">
                        <i class="fas fa-crown text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-amber-900">Admin</h2>
                        <p class="text-sm text-amber-600">Dashboard</p>
                    </div>
                </div>
            </div>
            
            <!-- User Info -->
            <div class="p-6 bg-gradient-cafe text-white">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 rounded-full bg-white/20 flex items-center justify-center">
                        <i class="fas fa-user text-xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold"><?php echo htmlspecialchars($_SESSION['nama']); ?></h3>
                        <p class="text-sm text-amber-100">Administrator</p>
                    </div>
                </div>
            </div>
            
            <!-- Navigation -->
            <div class="p-4 space-y-2">
                <a href="dashboard.php" class="sidebar-link active flex items-center space-x-3 p-3 rounded-xl text-amber-700 bg-gradient-to-r from-amber-50 to-transparent">
                    <i class="fas fa-chart-line text-amber-600 w-6"></i>
                    <span class="font-medium">Dashboard</span>
                </a>
                
                <a href="pengguna.php" class="sidebar-link flex items-center space-x-3 p-3 rounded-xl text-gray-700 hover:text-amber-700">
                    <i class="fas fa-users text-gray-500 w-6"></i>
                    <span class="font-medium">Kelola Pengguna</span>
                </a>
                
                <div class="pt-8 mt-8 border-t border-gray-100">
                    <a href="../auth/logout.php" class="flex items-center space-x-3 p-3 rounded-xl text-red-600 hover:bg-red-50">
                        <i class="fas fa-sign-out-alt w-6"></i>
                        <span class="font-medium">Logout</span>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 p-6 animate-fade-in">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-3xl font-bold text-amber-900 heading-font">
                            <i class="fas fa-coffee text-amber-600 mr-3"></i>
                            Dashboard Admin Cafe
                        </h1>
                        <p class="text-amber-600 mt-2">
                            Selamat datang, <?php echo htmlspecialchars($_SESSION['nama']); ?>! 
                            <span class="text-amber-400">|</span> 
                            <span id="currentTime" class="font-medium"></span>
                        </p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <button onclick="openAddUserModal()" class="px-4 py-2 bg-gradient-cafe text-white rounded-xl hover:shadow-lg transition-all duration-300 flex items-center space-x-2">
                            <i class="fas fa-user-plus"></i>
                            <span>Tambah Pengguna</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <!-- Total Pengguna Card -->
                <div class="stat-card rounded-2xl p-6 animate-slide-up" style="animation-delay: 0.1s;">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-amber-600 text-sm font-medium">Total Pengguna</p>
                            <h3 class="text-3xl font-bold text-amber-900 mt-2"><?php echo $stats['pengguna']; ?></h3>
                            <div class="flex space-x-4 mt-3 text-xs">
                                <span class="text-purple-600">
                                    <i class="fas fa-crown mr-1"></i>Admin: <?php echo $admin_count; ?>
                                </span>
                                <span class="text-amber-600">
                                    <i class="fas fa-briefcase mr-1"></i>Seller: <?php echo $seller_count; ?>
                                </span>
                                <span class="text-emerald-600">
                                    <i class="fas fa-user mr-1"></i>Customer: <?php echo $customer_count; ?>
                                </span>
                            </div>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-amber-100 to-amber-200 flex items-center justify-center">
                            <i class="fas fa-users text-amber-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-amber-100">
                        <a href="pengguna.php" class="text-amber-600 hover:text-amber-800 text-sm font-medium flex items-center">
                            Kelola pengguna
                            <i class="fas fa-arrow-right ml-2"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Activity Log Card -->
                <div class="stat-card rounded-2xl p-6 animate-slide-up" style="animation-delay: 0.2s;">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-amber-600 text-sm font-medium">Activity Log</p>
                            <h3 class="text-3xl font-bold text-amber-900 mt-2"><?php echo $stats['logs']; ?></h3>
                            <p class="text-amber-500 text-sm mt-2">Total aktivitas tercatat</p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-cyan-100 to-cyan-200 flex items-center justify-center animate-pulse-gold">
                            <i class="fas fa-history text-cyan-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-amber-100">
                        <span class="text-amber-600 text-sm font-medium flex items-center">
                            <i class="fas fa-check-circle mr-2"></i>
                            Monitoring real-time
                        </span>
                    </div>
                </div>
                
                <!-- Quick Info Card -->
                <div class="stat-card rounded-2xl p-6 animate-slide-up" style="animation-delay: 0.3s;">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-amber-600 text-sm font-medium">Info Sistem</p>
                            <h3 class="text-lg font-bold text-amber-900 mt-2">Cafe Management</h3>
                            <p class="text-amber-500 text-sm mt-2">Sistem terintegrasi</p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-purple-100 to-purple-200 flex items-center justify-center">
                            <i class="fas fa-cogs text-purple-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-amber-100">
                        <span class="text-amber-600 text-sm font-medium flex items-center">
                            <i class="fas fa-shield-alt mr-2"></i>
                            Sistem aman & terpercaya
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Log Statistics Section -->
            <div class="menu-card rounded-2xl p-6 mb-8">
                <h3 class="text-xl font-bold text-amber-900 mb-6">
                    <i class="fas fa-chart-pie text-amber-600 mr-2"></i>
                    Statistik Log Aktivitas
                </h3>
                
                <div class="log-statistics">
                    <div class="log-stat-card admin-stat">
                        <div class="log-stat-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="log-stat-content">
                            <div class="log-stat-label">Admin</div>
                            <div class="log-stat-value"><?php echo isset($log_stats['admin']) ? $log_stats['admin'] : 0; ?></div>
                        </div>
                    </div>

                    <div class="log-stat-card seller-stat">
                        <div class="log-stat-icon">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <div class="log-stat-content">
                            <div class="log-stat-label">Seller</div>
                            <div class="log-stat-value"><?php echo isset($log_stats['seller']) ? $log_stats['seller'] : 0; ?></div>
                        </div>
                    </div>

                    <div class="log-stat-card customer-stat">
                        <div class="log-stat-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="log-stat-content">
                            <div class="log-stat-label">Customer</div>
                            <div class="log-stat-value"><?php echo isset($log_stats['customer']) ? $log_stats['customer'] : 0; ?></div>
                        </div>
                    </div>

                    <div class="log-stat-card total-stat">
                        <div class="log-stat-icon">
                            <i class="fas fa-history"></i>
                        </div>
                        <div class="log-stat-content">
                            <div class="log-stat-label">Total Log</div>
                            <div class="log-stat-value"><?php echo $total_logs_count; ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Activity Log Section -->
            <div class="menu-card rounded-2xl p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold text-amber-900">
                        <i class="fas fa-history text-amber-600 mr-2"></i>
                        Log Aktivitas Terbaru
                    </h3>
                    <div class="search-aktivitas-wrapper">
                        <i class="fas fa-search ikon-search"></i>
                        <input
                            type="text"
                            class="search-aktivitas"
                            id="searchAktivitas"
                            placeholder="Cari nama, username, atau aktivitas..."
                            autocomplete="off"
                            spellcheck="false"
                        >
                        <button type="button" class="btn-clear-search" id="btnClearSearch" aria-label="Hapus pencarian">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <!-- Log Actions -->
                <div class="flex justify-end mb-4">
                    <button type="button" class="btn-delete-all-logs" id="btnDeleteAllLogs">
                        <i class="fas fa-trash-alt"></i>
                        Hapus Semua Log
                    </button>
                </div>

                <!-- Info Pencarian -->
                <div class="info-pencarian" id="infoPencarian" style="display:none;">
                    <i class="fas fa-filter" style="color: #ca8a04; font-size: 12px;"></i>
                    Menampilkan <span class="jumlah-hasil" id="jumlahHasil">0</span> hasil untuk pencarian 
                    "<span class="kata-carian" id="kataCarian"></span>"
                </div>

                <!-- Activity Container -->
                <div id="aktivitasContainer">
                    <?php if (!empty($activity_logs)): ?>
                        <?php foreach ($activity_logs as $log): 
                            $icon = 'fa-history';
                            if (stripos($log['action'], 'tambah') !== false) $icon = 'fa-plus-circle';
                            if (stripos($log['action'], 'hapus') !== false) $icon = 'fa-trash-alt';
                            if (stripos($log['action'], 'edit') !== false) $icon = 'fa-edit';
                            if (stripos($log['action'], 'login') !== false) $icon = 'fa-sign-in-alt';
                            if (stripos($log['action'], 'logout') !== false || stripos($log['action'], 'keluar') !== false) $icon = 'fa-sign-out-alt';
                            if (stripos($log['action'], 'akses') !== false) $icon = 'fa-tachometer-alt';
                        ?>
                        <div class="item-aktivitas flex items-center justify-between p-4 bg-gradient-to-r from-white to-amber-50 rounded-xl hover:bg-amber-50 transition-all duration-300 border border-amber-100 mb-3"
                             data-nama="<?php echo htmlspecialchars(strtolower($log['full_name'])); ?>"
                             data-username="<?php echo htmlspecialchars(strtolower($log['username'])); ?>"
                             data-aksi="<?php echo htmlspecialchars(strtolower($log['action'])); ?>"
                             data-log-id="<?php echo $log['log_id']; ?>"
                             style="display:flex;">
                            <div class="flex items-center space-x-4 flex-1">
                                <div class="w-10 h-10 rounded-full bg-gradient-cafe/10 flex items-center justify-center">
                                    <i class="fas <?php echo $icon; ?> text-amber-600"></i>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center space-x-2">
                                        <h4 class="font-semibold text-amber-900"><?php echo htmlspecialchars($log['full_name']); ?></h4>
                                        <span class="role-badge role-<?php echo $log['user_role']; ?>">
                                            <?php 
                                                if ($log['user_role'] == 'admin') echo 'Admin';
                                                elseif ($log['user_role'] == 'seller') echo 'Seller';
                                                else echo 'Customer';
                                            ?>
                                        </span>
                                    </div>
                                    <p class="text-sm text-amber-600">
                                        <span class="font-medium"><?php echo htmlspecialchars($log['action']); ?></span>
                                        <?php if ($log['description']): ?>
                                            - <?php echo htmlspecialchars($log['description']); ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="text-right text-sm">
                                    <p class="font-medium text-amber-900"><?php echo date('d M Y', strtotime($log['activity_date'])); ?></p>
                                    <p class="text-amber-600"><?php echo date('H:i:s', strtotime($log['activity_date'])); ?></p>
                                </div>
                                <button type="button" class="btn-delete-log" data-log-id="<?php echo $log['log_id']; ?>">
                                    <i class="fas fa-trash-alt"></i>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div id="pesanKosong" style="text-align: center; padding: 30px; color: #d97706;">
                            <i class="fas fa-inbox" id="ikonKosong" style="font-size: 40px; margin-bottom: 15px; opacity: 0.5;"></i>
                            <p id="teksKosong">Belum ada aktivitas dalam sistem</p>
                            <p class="text-sm mt-2">Aktivitas penting akan muncul di sini</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <div class="pagination" id="paginasi" aria-label="Pagination"></div>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="addUserModal" class="fixed inset-0 z-50 hidden modal-overlay">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md modal-content">
                <div class="p-6 border-b border-amber-100">
                    <h3 class="text-xl font-bold text-amber-900">
                        <i class="fas fa-user-plus text-amber-600 mr-2"></i>
                        Tambah Pengguna Baru
                    </h3>
                </div>
                
                <form method="POST" action="dashboard.php" class="p-6">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Username
                            </label>
                            <input type="text" 
                                   name="username" 
                                   required 
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                                   placeholder="Contoh: johndoe">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Password
                            </label>
                            <input type="password" 
                                   name="password" 
                                   required 
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                                   placeholder="Minimal 6 karakter">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Nama Lengkap
                            </label>
                            <input type="text" 
                                   name="full_name" 
                                   required 
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                                   placeholder="Contoh: John Doe">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Nomor Telepon
                            </label>
                            <input type="text" 
                                   name="phone" 
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                                   placeholder="Contoh: 081234567890">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Role
                            </label>
                            <select name="user_role" 
                                    required 
                                    class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <option value="customer">Pelanggan</option>
                                <option value="admin">Administrator</option>
                                <option value="seller">Seller</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-3 mt-6 pt-6 border-t border-amber-100">
                        <button type="button" 
                                onclick="closeAddUserModal()"
                                class="px-4 py-2 border border-amber-200 text-amber-700 rounded-xl hover:bg-amber-50 transition-colors duration-200">
                            Batal
                        </button>
                        <button type="submit" 
                                name="tambah"
                                class="px-4 py-2 bg-gradient-cafe text-white rounded-xl hover:shadow-lg transition-all duration-300">
                            <i class="fas fa-save mr-2"></i>
                            Simpan Pengguna
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete All Logs Modal -->
    <div id="deleteAllLogsModalOverlay" class="modal-overlay fixed inset-0 z-50" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md modal-content">
                <div class="p-6">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">Hapus Semua Log?</h3>
                            <p class="text-sm text-gray-600 mt-1">Tindakan ini tidak dapat dibatalkan!</p>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 mt-6">
                        <button type="button" id="cancelDeleteAllLogs" class="px-4 py-2 border border-gray-200 text-gray-700 rounded-xl hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="button" id="confirmDeleteAllLogs" class="px-4 py-2 bg-red-600 text-white rounded-xl hover:bg-red-700">
                            Hapus Semua
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Single Log Modal -->
    <div id="deleteLogModalOverlay" class="modal-overlay fixed inset-0 z-50" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md modal-content">
                <div class="p-6">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">Hapus Log Aktivitas?</h3>
                            <p class="text-sm text-gray-600 mt-1">Apakah Anda yakin ingin menghapus log ini?</p>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 mt-6">
                        <button type="button" id="cancelDeleteLog" class="px-4 py-2 border border-gray-200 text-gray-700 rounded-xl hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="button" id="confirmDeleteLog" class="px-4 py-2 bg-red-600 text-white rounded-xl hover:bg-red-700">
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Go to Page Modal -->
    <div id="gotoModalOverlay" class="modal-goto-overlay" role="dialog">
        <div class="modal-goto" id="gotoModal">
            <h4>Pergi ke Halaman</h4>
            <p>Masukkan nomor halaman (1 – 1)</p>
            <input type="text" id="gotoPageInput" inputmode="numeric" pattern="[0-9]*" placeholder="..." autocomplete="off">
            <div class="modal-goto-actions">
                <button type="button" class="btn-cancel" id="cancelGoto">Batal</button>
                <button type="button" class="btn-go" id="confirmGoto">Pergi</button>
            </div>
        </div>
    </div>

    <script>
        // Update current time
        function updateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            };
            const timeString = now.toLocaleDateString('id-ID', options);
            document.getElementById('currentTime').textContent = timeString;
        }
        
        updateTime();
        setInterval(updateTime, 1000);
        
        // Modal functions
        function openAddUserModal() {
            document.getElementById('addUserModal').classList.remove('hidden');
        }
        
        function closeAddUserModal() {
            document.getElementById('addUserModal').classList.add('hidden');
        }
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAddUserModal();
            }
        });
        
        document.getElementById('addUserModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddUserModal();
            }
        });

        // Search & Pagination functionality
        (function(){
            const searchInput = document.getElementById('searchAktivitas');
            const btnClear = document.getElementById('btnClearSearch');
            const container = document.getElementById('aktivitasContainer');
            const infoPencarian = document.getElementById('infoPencarian');
            const jumlahHasil = document.getElementById('jumlahHasil');
            const kataCarian = document.getElementById('kataCarian');
            const pesanKosong = document.getElementById('pesanKosong');
            const ikonKosong = document.getElementById('ikonKosong');
            const teksKosong = document.getElementById('teksKosong');
            const paginasi = document.getElementById('paginasi');
            const allItems = Array.from(container.querySelectorAll('.item-aktivitas'));

            const LOGS_PER_PAGE = 5;
            const STORAGE_KEY_SEARCH = 'cafe_dashboard_search';
            const STORAGE_KEY_PAGE = 'cafe_dashboard_page';
            
            let filtered = [];
            let currentPage = 1;

            function saveState() {
                try {
                    sessionStorage.setItem(STORAGE_KEY_SEARCH, searchInput.value);
                    sessionStorage.setItem(STORAGE_KEY_PAGE, currentPage.toString());
                } catch (e) {}
            }

            function restoreState() {
                try {
                    const savedSearch = sessionStorage.getItem(STORAGE_KEY_SEARCH);
                    const savedPage = sessionStorage.getItem(STORAGE_KEY_PAGE);
                    
                    if (savedSearch !== null) {
                        searchInput.value = savedSearch;
                        if (savedSearch.length > 0) {
                            btnClear.classList.add('visible');
                        }
                    }
                    
                    if (savedPage !== null) {
                        const pageNum = parseInt(savedPage, 10);
                        if (!isNaN(pageNum) && pageNum > 0) {
                            currentPage = pageNum;
                        }
                    }
                } catch (e) {}
            }

            function doFilter(resetPage) {
                const kata = searchInput.value.trim().toLowerCase();
                filtered = allItems.filter(function(el) {
                    if (kata === '') return true;
                    return el.dataset.nama.includes(kata)
                        || el.dataset.username.includes(kata)
                        || el.dataset.aksi.includes(kata);
                });

                if (resetPage === true) {
                    currentPage = 1;
                }
                
                renderPage();
                saveState();
            }

            function renderPage() {
                const totalPages = filtered.length > 0 ? Math.ceil(filtered.length / LOGS_PER_PAGE) : 1;

                if (currentPage > totalPages) currentPage = totalPages;
                if (currentPage < 1) currentPage = 1;

                const start = (currentPage - 1) * LOGS_PER_PAGE;
                const end = start + LOGS_PER_PAGE;

                allItems.forEach(function(el){ el.style.display = 'none'; });
                filtered.slice(start, end).forEach(function(el){ el.style.display = 'flex'; });

                const kata = searchInput.value.trim();
                if (kata !== '') {
                    infoPencarian.style.display = 'flex';
                    jumlahHasil.textContent = filtered.length;
                    kataCarian.textContent = kata;
                } else {
                    infoPencarian.style.display = 'none';
                }

                if (filtered.length === 0) {
                    if (pesanKosong) pesanKosong.style.display = 'block';
                    if (kata !== '') {
                        if (ikonKosong) ikonKosong.className = 'fas fa-search';
                        if (teksKosong) teksKosong.innerHTML = 'Tidak ditemukan aktivitas yang cocok dengan pencarian "<strong style="color:#854d0e">' + escapeHtml(kata) + '</strong>"';
                    } else {
                        if (ikonKosong) ikonKosong.className = 'fas fa-inbox';
                        if (teksKosong) teksKosong.textContent = 'Belum ada aktivitas dalam sistem';
                    }
                } else {
                    if (pesanKosong) pesanKosong.style.display = 'none';
                }

                renderPagination(currentPage, totalPages);
                saveState();
            }

            function renderPagination(page, totalPages) {
                paginasi.innerHTML = '';
                if (totalPages <= 1 && filtered.length === 0) return;
                if (totalPages <= 1 && filtered.length > 0) return;

                function btn(label, clickFn, classes, ariaLabel) {
                    var el = document.createElement('span');
                    el.className = classes || '';
                    el.textContent = label;
                    if (ariaLabel) el.setAttribute('aria-label', ariaLabel);
                    if (clickFn) {
                        el.style.cursor = 'pointer';
                        el.addEventListener('click', clickFn);
                    }
                    paginasi.appendChild(el);
                }

                if (page > 1) {
                    btn('‹', function(){ currentPage = page - 1; renderPage(); }, 'page-num', 'Previous');
                } else {
                    btn('‹', null, 'page-num', 'Previous');
                    paginasi.lastChild.style.color = '#fde68a';
                    paginasi.lastChild.style.cursor = 'default';
                }

                var pages = {};
                pages[1] = true;
                pages[totalPages] = true;
                pages[page] = true;
                if (page <= 3) { pages[2] = true; pages[3] = true; }
                if (page >= totalPages - 2) { pages[totalPages-1] = true; pages[totalPages-2] = true; }

                var sorted = Object.keys(pages).map(Number).filter(function(n){ return n >= 1; }).sort(function(a,b){ return a-b; });

                var prev = 0;
                sorted.forEach(function(p) {
                    if (p - prev > 1) {
                        btn('…', function(){ window.openGotoModal(); }, 'ellipsis');
                    }
                    if (p === page) {
                        btn(String(p), null, 'page-num page-current');
                    } else {
                        btn(String(p), (function(target){
                            return function(){ currentPage = target; renderPage(); };
                        })(p), 'page-num');
                    }
                    prev = p;
                });

                if (page < totalPages) {
                    btn('›', function(){ currentPage = page + 1; renderPage(); }, 'page-num', 'Next');
                } else {
                    btn('›', null, 'page-num', 'Next');
                    paginasi.lastChild.style.color = '#fde68a';
                    paginasi.lastChild.style.cursor = 'default';
                }
            }

            function escapeHtml(str) {
                var d = document.createElement('div');
                d.appendChild(document.createTextNode(str));
                return d.innerHTML;
            }

            searchInput && searchInput.addEventListener('input', function() {
                if (searchInput.value.length > 0) btnClear.classList.add('visible');
                else btnClear.classList.remove('visible');
                doFilter(true);
            });

            btnClear && btnClear.addEventListener('click', function() {
                searchInput.value = '';
                btnClear.classList.remove('visible');
                doFilter(true);
            });

            // Go-to-Page Modal
            const gotoOverlay = document.getElementById('gotoModalOverlay');
            const gotoInput = document.getElementById('gotoPageInput');
            const cancelGoto = document.getElementById('cancelGoto');
            const confirmGoto = document.getElementById('confirmGoto');

            window.openGotoModal = function() {
                if (!gotoOverlay) return;
                var tp = filtered.length > 0 ? Math.ceil(filtered.length / LOGS_PER_PAGE) : 1;
                var rangeEl = gotoOverlay.querySelector('p');
                if (rangeEl) rangeEl.innerHTML = 'Masukkan nomor halaman (1 &ndash; ' + tp + ')';

                gotoOverlay.style.display = 'flex';
                gotoInput.value = '';
                setTimeout(function(){ gotoInput.focus(); }, 80);
            };

            gotoInput && gotoInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '');
            });

            function closeGotoModal() {
                if (!gotoOverlay) return;
                gotoOverlay.style.display = 'none';
            }

            function doGoToPage() {
                var tp = filtered.length > 0 ? Math.ceil(filtered.length / LOGS_PER_PAGE) : 1;
                var val = parseInt(gotoInput.value, 10);
                if (isNaN(val) || val < 1 || val > tp) {
                    gotoInput.style.borderColor = '#dc2626';
                    gotoInput.focus();
                    setTimeout(function(){ gotoInput.style.borderColor = ''; }, 1200);
                    return;
                }
                closeGotoModal();
                currentPage = val;
                renderPage();
            }

            cancelGoto && cancelGoto.addEventListener('click', closeGotoModal);
            gotoOverlay && gotoOverlay.addEventListener('click', function(e){
                if (e.target === gotoOverlay) closeGotoModal();
            });
            confirmGoto && confirmGoto.addEventListener('click', doGoToPage);
            gotoInput && gotoInput.addEventListener('keydown', function(e){
                if (e.key === 'Enter') { e.preventDefault(); doGoToPage(); }
                if (e.key === 'Escape') { closeGotoModal(); }
            });

            restoreState();
            doFilter(false);

            // Delete Log Handlers
            const btnDeleteAllLogs = document.getElementById('btnDeleteAllLogs');
            const deleteAllLogsOverlay = document.getElementById('deleteAllLogsModalOverlay');
            const deleteLogOverlay = document.getElementById('deleteLogModalOverlay');
            const cancelDeleteAllLogs = document.getElementById('cancelDeleteAllLogs');
            const confirmDeleteAllLogs = document.getElementById('confirmDeleteAllLogs');
            const cancelDeleteLog = document.getElementById('cancelDeleteLog');
            const confirmDeleteLog = document.getElementById('confirmDeleteLog');
            
            let currentLogIdToDelete = null;

            btnDeleteAllLogs && btnDeleteAllLogs.addEventListener('click', function() {
                deleteAllLogsOverlay.style.display = 'flex';
            });

            function closeDeleteAllLogsModal() {
                deleteAllLogsOverlay.style.display = 'none';
            }

            cancelDeleteAllLogs && cancelDeleteAllLogs.addEventListener('click', closeDeleteAllLogsModal);
            deleteAllLogsOverlay && deleteAllLogsOverlay.addEventListener('click', function(e) {
                if (e.target === deleteAllLogsOverlay) closeDeleteAllLogsModal();
            });

            confirmDeleteAllLogs && confirmDeleteAllLogs.addEventListener('click', function() {
                const btn = this;
                const originalText = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menghapus...';

                fetch('delete_log.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete_all' })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        closeDeleteAllLogsModal();
                        showSuccessNotification('Semua log berhasil dihapus');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        alert('Gagal menghapus log: ' + data.message);
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    }
                })
                .catch(err => {
                    console.error('Error:', err);
                    alert('Terjadi kesalahan saat menghapus log');
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                });
            });

            container.addEventListener('click', function(e) {
                const deleteBtn = e.target.closest('.btn-delete-log');
                if (deleteBtn) {
                    currentLogIdToDelete = deleteBtn.dataset.logId;
                    deleteLogOverlay.style.display = 'flex';
                }
            });

            function closeDeleteLogModal() {
                deleteLogOverlay.style.display = 'none';
                currentLogIdToDelete = null;
            }

            cancelDeleteLog && cancelDeleteLog.addEventListener('click', closeDeleteLogModal);
            deleteLogOverlay && deleteLogOverlay.addEventListener('click', function(e) {
                if (e.target === deleteLogOverlay) closeDeleteLogModal();
            });

            confirmDeleteLog && confirmDeleteLog.addEventListener('click', function() {
                if (!currentLogIdToDelete) return;
                
                const btn = this;
                const originalText = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menghapus...';

                fetch('delete_log.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete_single', log_id: currentLogIdToDelete })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        closeDeleteLogModal();
                        showSuccessNotification('Log berhasil dihapus');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        alert('Gagal menghapus log: ' + data.message);
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    }
                })
                .catch(err => {
                    console.error('Error:', err);
                    alert('Terjadi kesalahan saat menghapus log');
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                });
            });

            function showSuccessNotification(message) {
                const notif = document.createElement('div');
                notif.style.cssText = 'position:fixed;top:20px;right:20px;background:#10b981;color:white;padding:16px 20px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.15);z-index:10000;animation:slideIn 0.3s ease forwards;font-weight:500;';
                notif.innerHTML = '<i class="fas fa-check-circle" style="margin-right:10px;"></i>' + message;
                document.body.appendChild(notif);
                setTimeout(() => notif.remove(), 3000);
            }

            const style = document.createElement('style');
            style.innerHTML = '@keyframes slideIn { from { transform: translateX(400px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }';
            document.head.appendChild(style);
        })();
    </script>
</body>
</html>