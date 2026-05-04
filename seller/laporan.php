<?php
session_start();
require '../koneksi.php';

// Cek apakah sudah login dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header('Location: ../auth/login.php');
    exit();
}

// AMBIL STATISTIK UNTUK BADGE SIDEBAR
$user_id = $_SESSION['user_id'];

$query_transaksi = "SELECT COUNT(*) as total FROM transactions WHERE status = 'completed' AND served_by = $user_id";
$result_transaksi = mysqli_query($koneksi, $query_transaksi);
$stats_transaksi = mysqli_fetch_assoc($result_transaksi)['total'];

$query_pengguna = "SELECT COUNT(*) as total FROM users";
$result_pengguna = mysqli_query($koneksi, $query_pengguna);
$stats_pengguna = mysqli_fetch_assoc($result_pengguna)['total'];

$query_menu = "SELECT COUNT(*) as total FROM menu_items WHERE created_by = $user_id";
$result_menu = mysqli_query($koneksi, $query_menu);
$stats_menu = mysqli_fetch_assoc($result_menu)['total'];

// Ambil parameter filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Query untuk ringkasan statistik - hanya transaksi dari seller login
$query_summary = "SELECT 
                    COUNT(*) as total_transaksi,
                    SUM(total_amount) as total_pendapatan,
                    AVG(total_amount) as rata_rata_transaksi
                  FROM transactions 
                  WHERE DATE(transaction_date) BETWEEN '$start_date' AND '$end_date'
                  AND served_by = $user_id";

// By default exclude 'pending' from reports; if a specific status filter is set, use it
if (!empty($status)) {
    $query_summary .= " AND status = '$status'";
} else {
    $query_summary .= " AND status IN ('paid','completed')";
}

$result_summary = mysqli_query($koneksi, $query_summary);
$summary_stats = mysqli_fetch_assoc($result_summary);

// Query untuk transaksi per hari - hanya dari seller login
$query_daily = "SELECT 
                  DATE(transaction_date) as tanggal,
                  COUNT(*) as jumlah_transaksi,
                  SUM(total_amount) as total_pendapatan
                FROM transactions 
                WHERE DATE(transaction_date) BETWEEN '$start_date' AND '$end_date'
                AND served_by = $user_id";

if (!empty($status)) {
    $query_daily .= " AND status = '$status'";
} else {
    $query_daily .= " AND status IN ('paid','completed')";
}

$query_daily .= " GROUP BY DATE(transaction_date) ORDER BY tanggal";
$result_daily = mysqli_query($koneksi, $query_daily);

// Query untuk menu items - hanya menu dari seller login
$query_top_menu = "SELECT 
                     item_id,
                     item_name,
                     category,
                     price
                   FROM menu_items
                   WHERE created_by = $user_id
                   ORDER BY created_at DESC
                   LIMIT 10";
$result_top_menu = mysqli_query($koneksi, $query_top_menu);

// Query untuk pelanggan teraktif - hanya yang bertransaksi dengan seller login
$query_top_customers = "SELECT 
                          u.full_name,
                          u.username,
                          COUNT(t.transaction_id) as total_transaksi,
                          SUM(t.total_amount) as total_belanja,
                          AVG(t.total_amount) as rata_rata_belanja,
                          MAX(t.transaction_date) as transaksi_terakhir
                        FROM transactions t
                        JOIN users u ON t.customer_id = u.user_id
                        WHERE DATE(t.transaction_date) BETWEEN '$start_date' AND '$end_date'
                        AND t.served_by = $user_id";

if (!empty($status)) {
    $query_top_customers .= " AND t.status = '$status'";
} else {
    $query_top_customers .= " AND t.status IN ('paid','completed')";
}

$query_top_customers .= " GROUP BY t.customer_id 
                          ORDER BY total_belanja DESC 
                          LIMIT 10";
$result_top_customers = mysqli_query($koneksi, $query_top_customers);

// Query untuk status transaksi - hanya dari seller login
$query_status = "SELECT 
                                     status,
                                     COUNT(*) as jumlah,
                                     SUM(total_amount) as total
                                 FROM transactions 
                                 WHERE DATE(transaction_date) BETWEEN '$start_date' AND '$end_date'
                                 AND served_by = $user_id";

if (!empty($status)) {
        $query_status .= " AND status = '$status'";
} else {
        $query_status .= " AND status IN ('paid','completed')";
}

$query_status .= " GROUP BY status ORDER BY jumlah DESC";
$result_status = mysqli_query($koneksi, $query_status);

// Query untuk distribusi pelanggan berdasarkan total belanja
$query_customer_distribution = "SELECT 
                                                                    CASE 
                                                                        WHEN total_belanja >= 1000000 THEN '>= 1 Juta'
                                                                        WHEN total_belanja >= 500000 THEN '500K - 1 Juta'
                                                                        WHEN total_belanja >= 100000 THEN '100K - 500K'
                                                                        WHEN total_belanja >= 50000 THEN '50K - 100K'
                                                                        ELSE '< 50K'
                                                                    END as kategori_belanja,
                                                                    COUNT(*) as jumlah_pelanggan,
                                                                    SUM(total_belanja) as total_pendapatan
                                                                FROM (
                                                                    SELECT 
                                                                        t.customer_id,
                                                                        SUM(t.total_amount) as total_belanja
                                                                    FROM transactions t
                                                                    WHERE DATE(t.transaction_date) BETWEEN '$start_date' AND '$end_date'
                                                                    AND t.served_by = $user_id";

if (!empty($status)) {
        $query_customer_distribution .= " AND t.status = '$status'";
} else {
        $query_customer_distribution .= " AND t.status IN ('paid','completed')";
}

$query_customer_distribution .= " GROUP BY t.customer_id
                                                                ) as customer_totals
                                                                GROUP BY kategori_belanja
                                                                ORDER BY FIELD(kategori_belanja, '>= 1 Juta', '500K - 1 Juta', '100K - 500K', '50K - 100K', '< 50K')";
$result_customer_distribution = mysqli_query($koneksi, $query_customer_distribution);
// Jika query gagal atau tidak ada data, berikan fallback
if (!$result_customer_distribution || mysqli_num_rows($result_customer_distribution) == 0) {
    $result_customer_distribution = mysqli_query($koneksi, "SELECT 'Belum Ada Data' as kategori_belanja, 0 as jumlah_pelanggan, 0 as total_pendapatan");
}

// Query untuk pertumbuhan pelanggan per bulan
$query_customer_growth = "SELECT 
                            DATE_FORMAT(created_at, '%Y-%m') as bulan,
                            COUNT(*) as pelanggan_baru
                          FROM users 
                          WHERE user_role = 'customer'
                          AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'
                          GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                          ORDER BY bulan";
$result_customer_growth = mysqli_query($koneksi, $query_customer_growth);

// Format tanggal untuk tampilan
$formatted_start = date('d M Y', strtotime($start_date));
$formatted_end = date('d M Y', strtotime($end_date));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Cafe Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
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
        
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(139, 69, 19, 0.1);
            border-color: rgba(234, 179, 8, 0.4);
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
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .floating-coffee {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        
        .chart-container {
            background: linear-gradient(135deg, #fff 0%, #fefce8 100%);
            border: 1px solid rgba(234, 179, 8, 0.2);
            border-radius: 1rem;
            padding: 1.5rem;
            height: 320px;
            box-sizing: border-box;
        }
        
        .chart-container canvas {
            height: 100% !important;
            width: 100% !important;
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
        
        .progress-bar {
            height: 8px;
            border-radius: 4px;
            background: linear-gradient(90deg, #fef3c7 0%, #fef3c7 100%);
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            border-radius: 4px;
            background: linear-gradient(90deg, #f59e0b 0%, #d97706 100%);
            transition: width 0.5s ease-out;
        }
        
        .customer-card {
            background: linear-gradient(135deg, #fff 0%, #f0f9ff 100%);
            border: 1px solid rgba(59, 130, 246, 0.2);
        }
        
        .customer-card:hover {
            border-color: rgba(59, 130, 246, 0.4);
            transform: translateY(-3px);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-amber-50 to-yellow-50 min-h-screen">
    <div class="fixed bottom-20 left-10 z-0">
        <div class="text-4xl text-amber-600/20 floating-coffee" style="animation-delay: 1s;">🍮</div>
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
                        <h2 class="text-lg font-semibold text-amber-900">Seller</h2>
                        <p class="text-sm text-amber-600">Laporan Analitik</p>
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
                        <h3 class="font-semibold"><?php echo $_SESSION['nama']; ?></h3>
                        <p class="text-sm text-amber-100">Seller</p>
                    </div>
                </div>
            </div>
            
            <!-- Navigation -->
            <div class="p-4 space-y-2">
                <a href="dashboard.php" class="sidebar-link flex items-center space-x-3 p-3 rounded-xl text-gray-700 hover:text-amber-700">
                    <i class="fas fa-chart-line text-gray-500 w-6"></i>
                    <span class="font-medium">Dashboard</span>
                </a>
                
                <a href="menu.php" class="sidebar-link flex items-center space-x-3 p-3 rounded-xl text-gray-700 hover:text-amber-700">
                    <i class="fas fa-utensils text-gray-500 w-6"></i>
                    <span class="font-medium">Kelola Menu</span>
                </a>
                
                <a href="transaksi.php" class="sidebar-link flex items-center space-x-3 p-3 rounded-xl text-gray-700 hover:text-amber-700">
                    <i class="fas fa-receipt text-gray-500 w-6"></i>
                    <span class="font-medium">Transaksi</span>
                </a>
                
                <a href="laporan.php" class="sidebar-link active flex items-center space-x-3 p-3 rounded-xl text-amber-700 bg-gradient-to-r from-amber-50 to-transparent">
                    <i class="fas fa-chart-bar text-amber-600 w-6"></i>
                    <span class="font-medium">Laporan</span>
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
                            <i class="fas fa-chart-bar text-amber-600 mr-3"></i>
                            Laporan Analitik Cafe
                        </h1>
                        <p class="text-amber-600 mt-2">
                            Analisis data pelanggan dan performa cafe
                        </p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <button onclick="window.print()" class="px-4 py-2 bg-white border border-amber-200 text-amber-700 rounded-xl hover:bg-amber-50 transition-all duration-300 flex items-center space-x-2">
                            <i class="fas fa-print"></i>
                            <span>Cetak Laporan</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="bg-white rounded-2xl shadow-lg border border-amber-100 p-6 mb-8">
                <h2 class="text-lg font-bold text-amber-900 mb-4">
                    <i class="fas fa-filter text-amber-600 mr-2"></i>
                    Filter Laporan
                </h2>
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-amber-700 mb-2">
                            Tanggal Mulai
                        </label>
                        <input type="date" 
                               name="start_date" 
                               value="<?php echo $start_date; ?>"
                               class="w-full px-4 py-2 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-amber-700 mb-2">
                            Tanggal Akhir
                        </label>
                        <input type="date" 
                               name="end_date" 
                               value="<?php echo $end_date; ?>"
                               class="w-full px-4 py-2 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-amber-700 mb-2">
                            Status Transaksi
                        </label>
                        <select name="status" 
                                class="w-full px-4 py-2 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            <option value="">Semua Status</option>
                            <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="completed" <?php echo $status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="paid" <?php echo $status == 'paid' ? 'selected' : ''; ?>>Paid</option>
                        </select>
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" 
                                class="w-full px-4 py-2 bg-gradient-cafe text-white rounded-xl hover:shadow-lg transition-all duration-300">
                            <i class="fas fa-search mr-2"></i>
                            Filter Data
                        </button>
                    </div>
                </form>
                <?php if (!empty($start_date) && !empty($end_date)): ?>
                <div class="mt-4 text-center">
                    <span class="text-amber-600">
                        Menampilkan data dari <strong><?php echo $formatted_start; ?></strong> hingga <strong><?php echo $formatted_end; ?></strong>
                        <?php if (!empty($status)): ?>
                            dengan status <strong><?php echo ucfirst($status); ?></strong>
                        <?php endif; ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Summary Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="stat-card rounded-2xl p-6 animate-slide-up">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-amber-600 text-sm">Total Transaksi</p>
                            <h3 class="text-3xl font-bold text-amber-900 mt-2"><?php echo $summary_stats['total_transaksi'] ?: 0; ?></h3>
                            <p class="text-amber-500 text-sm mt-2">Dalam periode terpilih</p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center">
                            <i class="fas fa-shopping-cart text-amber-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card rounded-2xl p-6 animate-slide-up" style="animation-delay: 0.1s;">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-emerald-600 text-sm">Total Pendapatan</p>
                            <h3 class="text-3xl font-bold text-emerald-900 mt-2">Rp <?php echo number_format($summary_stats['total_pendapatan'] ?: 0, 0, ',', '.'); ?></h3>
                            <p class="text-emerald-500 text-sm mt-2 font-medium">
                                <i class="fas fa-money-bill-wave mr-1"></i>
                                Pendapatan kotor
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-emerald-100 flex items-center justify-center">
                            <i class="fas fa-coins text-emerald-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card rounded-2xl p-6 animate-slide-up" style="animation-delay: 0.2s;">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-600 text-sm">Rata-rata Transaksi</p>
                            <h3 class="text-3xl font-bold text-purple-900 mt-2">Rp <?php echo number_format($summary_stats['rata_rata_transaksi'] ?: 0, 0, ',', '.'); ?></h3>
                            <p class="text-purple-500 text-sm mt-2">Per transaksi</p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                            <i class="fas fa-calculator text-purple-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Analisis Pelanggan -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-amber-900 mb-4 heading-font">
                    <i class="fas fa-user-friends text-blue-600 mr-2"></i>
                    Analisis Pelanggan
                </h2>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Grafik Distribusi Pelanggan -->
                    <div class="chart-container">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-bold text-amber-900">
                                <i class="fas fa-chart-bar text-blue-500 mr-2"></i>
                                Distribusi Pelanggan Berdasarkan Total Belanja
                            </h3>
                        </div>
                        <canvas id="customerDistributionChart" height="250"></canvas>
                    </div>
                    
                    <!-- Grafik Pertumbuhan Pelanggan -->
                    <div class="chart-container">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-bold text-amber-900">
                                <i class="fas fa-chart-line text-green-500 mr-2"></i>
                                Pertumbuhan Pelanggan Baru
                            </h3>
                        </div>
                        <canvas id="customerGrowthChart" height="250"></canvas>
                    </div>
                </div>
                
                <!-- 10 Pelanggan Teratas -->
                <div class="bg-white rounded-2xl shadow-lg border border-amber-100 p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-amber-900">
                            <i class="fas fa-crown text-yellow-500 mr-2"></i>
                            10 Pelanggan Teratas
                        </h3>
                        <span class="text-sm text-amber-600">Berdasarkan total belanja</span>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                        <?php if (mysqli_num_rows($result_top_customers) > 0): ?>
                            <?php $rank = 1; 
                            mysqli_data_seek($result_top_customers, 0);
                            while ($customer = mysqli_fetch_assoc($result_top_customers)): 
                                $percentage = ($customer['total_belanja'] / ($summary_stats['total_pendapatan'] ?: 1)) * 100;
                            ?>
                            <div class="customer-card rounded-xl p-4 transition-all duration-300 card-hover">
                                <div class="text-center">
                                    <div class="w-16 h-16 rounded-full bg-gradient-to-br from-blue-100 to-blue-200 mx-auto mb-3 flex items-center justify-center">
                                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center text-white font-bold">
                                            #<?php echo $rank++; ?>
                                        </div>
                                    </div>
                                    <h4 class="font-bold text-amber-900 text-sm truncate"><?php echo $customer['full_name']; ?></h4>
                                    <p class="text-xs text-amber-600 mb-2">@<?php echo $customer['username']; ?></p>
                                    
                                    <div class="mt-3">
                                        <p class="font-bold text-blue-700 text-lg">Rp <?php echo number_format($customer['total_belanja'], 0, ',', '.'); ?></p>
                                        <p class="text-xs text-amber-600">
                                            <?php echo $customer['total_transaksi']; ?> transaksi
                                        </p>
                                        <p class="text-xs text-emerald-600 font-medium mt-1">
                                            Rata-rata: Rp <?php echo number_format($customer['rata_rata_belanja'], 0, ',', '.'); ?>
                                        </p>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <div class="flex justify-between text-xs text-amber-600 mb-1">
                                            <span>Kontribusi:</span>
                                            <span class="font-bold"><?php echo number_format($percentage, 1); ?>%</span>
                                        </div>
                                        <div class="w-full h-2 bg-amber-100 rounded-full overflow-hidden">
                                            <div class="h-full bg-gradient-to-r from-blue-400 to-blue-600 rounded-full" 
                                                 style="width: <?php echo min(100, $percentage); ?>%">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3 text-xs text-amber-500">
                                        <i class="fas fa-clock mr-1"></i>
                                        <?php echo date('d M', strtotime($customer['transaksi_terakhir'])); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="col-span-5 text-center py-8 text-amber-500">
                                <i class="fas fa-users text-4xl mb-3"></i>
                                <p class="text-lg">Belum ada data pelanggan</p>
                                <p class="text-sm mt-2">Pelanggan belum melakukan transaksi</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Analisis Transaksi -->
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-amber-900 mb-4 heading-font">
                    <i class="fas fa-chart-pie text-purple-600 mr-2"></i>
                    Analisis Transaksi
                </h2>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Grafik Status Transaksi -->
                    <div class="chart-container">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-bold text-amber-900">
                                <i class="fas fa-chart-pie text-purple-500 mr-2"></i>
                                Distribusi Status Transaksi
                            </h3>
                        </div>
                        <canvas id="statusChart" height="250"></canvas>
                    </div>
                    
                    <!-- Grafik Pendapatan Harian -->
                    <div class="chart-container">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-bold text-amber-900">
                                <i class="fas fa-chart-line text-orange-500 mr-2"></i>
                                Tren Pendapatan Harian
                            </h3>
                        </div>
                        <canvas id="dailyChart" height="250"></canvas>
                    </div>
                </div>
                
                <!-- Menu Terlaris -->
                <div class="bg-white rounded-2xl shadow-lg border border-amber-100 p-6 mb-8">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-amber-900">
                            <i class="fas fa-fire text-red-500 mr-2"></i>
                            Daftar Menu
                        </h3>
                        <span class="text-sm text-amber-600">Menu Items Tersedia</span>
                    </div>
                    
                    <div class="space-y-4">
                        <?php if (mysqli_num_rows($result_top_menu) > 0): ?>
                            <?php $index = 0;
                            mysqli_data_seek($result_top_menu, 0);
                            while ($menu = mysqli_fetch_assoc($result_top_menu)): 
                                $index++;
                            ?>
                            <div class="flex items-center justify-between p-3 bg-gradient-to-r from-white to-amber-50 rounded-xl hover:bg-amber-50 transition-all duration-300">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-amber-100 to-orange-100 flex items-center justify-center">
                                        <span class="text-amber-700 font-bold text-sm">#<?php echo $index; ?></span>
                                    </div>
                                    <div class="flex-1">
                                        <h4 class="font-medium text-amber-900"><?php echo $menu['item_name']; ?></h4>
                                        <div class="flex items-center space-x-2 text-sm text-amber-600">
                                            <span class="bg-amber-100 px-2 py-1 rounded text-xs"><?php echo $menu['category']; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-amber-900">Rp <?php echo number_format($menu['price'], 0, ',', '.'); ?></p>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-8 text-amber-500">
                                <i class="fas fa-utensils text-3xl mb-3"></i>
                                <p class="text-lg">Belum ada data menu</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Data Harian -->
            <div class="bg-white rounded-2xl shadow-lg border border-amber-100 p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold text-amber-900">
                        <i class="fas fa-calendar-alt text-emerald-500 mr-2"></i>
                        Ringkasan Transaksi Harian
                    </h3>
                    <span class="text-sm text-amber-600">Periode: <?php echo $formatted_start; ?> - <?php echo $formatted_end; ?></span>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-amber-50">
                            <tr>
                                <th class="py-3 px-4 text-left text-amber-700 font-semibold">Tanggal</th>
                                <th class="py-3 px-4 text-left text-amber-700 font-semibold">Jumlah Transaksi</th>
                                <th class="py-3 px-4 text-left text-amber-700 font-semibold">Total Pendapatan</th>
                                <th class="py-3 px-4 text-left text-amber-700 font-semibold">Rata-rata</th>
                                <th class="py-3 px-4 text-left text-amber-700 font-semibold">Trend</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result_daily) > 0): ?>
                                <?php mysqli_data_seek($result_daily, 0); 
                                $previous_revenue = 0;
                                ?>
                                <?php while ($daily = mysqli_fetch_assoc($result_daily)): 
                                    $trend = '';
                                    $trend_color = '';
                                    if ($previous_revenue > 0) {
                                        $change = (($daily['total_pendapatan'] - $previous_revenue) / $previous_revenue) * 100;
                                        if ($change > 10) {
                                            $trend = '↑ Naik';
                                            $trend_color = 'text-emerald-600';
                                        } elseif ($change < -10) {
                                            $trend = '↓ Turun';
                                            $trend_color = 'text-red-600';
                                        } else {
                                            $trend = '→ Stabil';
                                            $trend_color = 'text-amber-600';
                                        }
                                    }
                                    $previous_revenue = $daily['total_pendapatan'];
                                ?>
                                <tr class="border-b border-amber-100 hover:bg-amber-50/50 transition-colors duration-200">
                                    <td class="py-3 px-4">
                                        <span class="text-amber-900 font-medium"><?php echo date('d M Y', strtotime($daily['tanggal'])); ?></span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="text-amber-900 font-semibold"><?php echo $daily['jumlah_transaksi']; ?></span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="font-bold text-emerald-700">Rp <?php echo number_format($daily['total_pendapatan'], 0, ',', '.'); ?></span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="text-amber-600">Rp <?php echo number_format($daily['total_pendapatan'] / max($daily['jumlah_transaksi'], 1), 0, ',', '.'); ?></span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="font-medium <?php echo $trend_color; ?>"><?php echo $trend; ?></span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-amber-500">
                                        <i class="fas fa-calendar text-2xl mb-2"></i>
                                        <p>Belum ada data transaksi</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Data untuk grafik distribusi pelanggan
        const customerDistributionData = {
            labels: [
                <?php 
                $distribution_labels = [];
                $distribution_counts = [];
                mysqli_data_seek($result_customer_distribution, 0);
                while ($dist = mysqli_fetch_assoc($result_customer_distribution)) {
                    $distribution_labels[] = $dist['kategori_belanja'];
                    $distribution_counts[] = $dist['jumlah_pelanggan'];
                }
                echo '"' . implode('","', $distribution_labels) . '"';
                ?>
            ],
            datasets: [{
                label: 'Jumlah Pelanggan',
                data: [<?php echo implode(',', $distribution_counts); ?>],
                backgroundColor: [
                    '#8b5cf6', // Ungu
                    '#3b82f6', // Biru
                    '#10b981', // Hijau
                    '#f59e0b', // Kuning
                    '#ef4444'  // Merah
                ],
                borderWidth: 1
            }]
        };

        // Data untuk grafik pertumbuhan pelanggan
        const customerGrowthData = {
            labels: [
                <?php 
                $growth_months = [];
                $growth_counts = [];
                mysqli_data_seek($result_customer_growth, 0);
                while ($growth = mysqli_fetch_assoc($result_customer_growth)) {
                    $growth_months[] = date('M Y', strtotime($growth['bulan'] . '-01'));
                    $growth_counts[] = $growth['pelanggan_baru'];
                }
                echo '"' . implode('","', $growth_months) . '"';
                ?>
            ],
            datasets: [{
                label: 'Pelanggan Baru',
                data: [<?php echo implode(',', $growth_counts); ?>],
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        };

        // Data untuk grafik status transaksi
        const statusData = {
            labels: [
                <?php 
                $status_labels = [];
                $status_counts = [];
                $status_colors = [];
                $color_map = [
                    'pending' => '#f59e0b',
                    'completed' => '#10b981',
                    'paid' => '#3b82f6'
                ];
                mysqli_data_seek($result_status, 0);
                while ($status_row = mysqli_fetch_assoc($result_status)) {
                    $status_labels[] = ucfirst($status_row['status']);
                    $status_counts[] = $status_row['jumlah'];
                    $status_colors[] = isset($color_map[$status_row['status']]) ? $color_map[$status_row['status']] : '#6b7280';
                }
                echo '"' . implode('","', $status_labels) . '"';
                ?>
            ],
            datasets: [{
                data: [<?php echo implode(',', $status_counts); ?>],
                backgroundColor: [<?php echo '"' . implode('","', $status_colors) . '"'; ?>],
                borderWidth: 2
            }]
        };

        // Data untuk grafik pendapatan harian
        const dailyData = {
            labels: [
                <?php 
                mysqli_data_seek($result_daily, 0);
                $dates = [];
                $revenues = [];
                while ($daily = mysqli_fetch_assoc($result_daily)) {
                    $dates[] = date('d M', strtotime($daily['tanggal']));
                    $revenues[] = $daily['total_pendapatan'];
                }
                echo '"' . implode('","', $dates) . '"';
                ?>
            ],
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: [<?php echo implode(',', $revenues); ?>],
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245, 158, 11, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        };

        // Inisialisasi semua grafik
        function initCharts() {
            // Grafik Distribusi Pelanggan
            const customerDistributionCtx = document.getElementById('customerDistributionChart').getContext('2d');
            new Chart(customerDistributionCtx, {
                type: 'bar',
                data: customerDistributionData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.parsed.y + ' pelanggan';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Jumlah Pelanggan'
                            }
                        }
                    }
                }
            });

            // Grafik Pertumbuhan Pelanggan
            const customerGrowthCtx = document.getElementById('customerGrowthChart').getContext('2d');
            new Chart(customerGrowthCtx, {
                type: 'line',
                data: customerGrowthData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Jumlah Pelanggan'
                            }
                        }
                    }
                }
            });

            // Grafik Status Transaksi
            const statusCtx = document.getElementById('statusChart').getContext('2d');
            new Chart(statusCtx, {
                type: 'doughnut',
                data: statusData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20
                            }
                        }
                    }
                }
            });

            // Grafik Pendapatan Harian
            const dailyCtx = document.getElementById('dailyChart').getContext('2d');
            new Chart(dailyCtx, {
                type: 'line',
                data: dailyData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            },
                            title: {
                                display: true,
                                text: 'Pendapatan'
                            }
                        },
                        x: {
                            ticks: {
                                maxRotation: 45,
                                minRotation: 45
                            }
                        }
                    }
                }
            });
        }

        // Jalankan inisialisasi saat dokumen siap
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
            
            // Animasi untuk stat cards
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-slide-up');
                    }
                });
            }, observerOptions);
            
            document.querySelectorAll('.stat-card, .customer-card').forEach(el => {
                observer.observe(el);
            });
        });

        // Print style
        const style = document.createElement('style');
        style.innerHTML = `
            @media print {
                body * {
                    visibility: hidden;
                }
                .flex-1, .flex-1 * {
                    visibility: visible;
                }
                .flex-1 {
                    position: absolute;
                    left: 0;
                    top: 0;
                    width: 100%;
                    padding: 20px !important;
                }
                .w-64, .fixed, button, form, .floating-coffee {
                    display: none !important;
                }
                .chart-container {
                    page-break-inside: avoid;
                    height: 300px !important;
                }
                .customer-card {
                    page-break-inside: avoid;
                }
                h1, h2, h3 {
                    color: #000 !important;
                }
                .text-amber-600, .text-amber-700, .text-amber-900 {
                    color: #333 !important;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>