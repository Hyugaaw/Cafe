<?php
session_start();
require '../koneksi.php';

// Cek apakah sudah login dan role seller
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header('Location: ../auth/login.php');
    exit();
}

// ===========================================
// AMBIL STATISTIK UNTUK DASHBOARD - FILTER PER SELLER YANG LOGIN
// ===========================================
$stats = [];
$user_id = $_SESSION['user_id'];

// Menu items yang dibuat oleh seller login
$query_menu = "SELECT COUNT(*) as total FROM menu_items WHERE created_by = $user_id";
$result_menu = mysqli_query($koneksi, $query_menu);
$stats['menu'] = mysqli_fetch_assoc($result_menu)['total'];

// Transaksi yang dilayani oleh seller login
$query_transaksi = "SELECT COUNT(*) as total, SUM(total_amount) as pendapatan FROM transactions WHERE status = 'completed' AND served_by = $user_id";
$result_transaksi = mysqli_query($koneksi, $query_transaksi);
$transaksi_data = mysqli_fetch_assoc($result_transaksi);
$stats['transaksi'] = $transaksi_data['total'];
$stats['pendapatan'] = $transaksi_data['pendapatan'] ? $transaksi_data['pendapatan'] : 0;

// Ambil total transaksi berdasarkan status
$query_status = "SELECT status, COUNT(*) as total FROM transactions WHERE served_by = $user_id GROUP BY status";
$result_status = mysqli_query($koneksi, $query_status);
$status_stats = [];
while ($row = mysqli_fetch_assoc($result_status)) {
    $status_stats[$row['status']] = $row['total'];
}

// ===========================================
// AMBIL TRANSAKSI TERBARU - TRANSAKSI DARI SELLER YANG LOGIN
// ===========================================
$query_terbaru = "SELECT t.transaction_id, u.full_name, t.total_amount, t.status, t.transaction_date 
                  FROM transactions t 
                  JOIN users u ON t.customer_id = u.user_id 
                  WHERE t.served_by = $user_id
                  ORDER BY t.transaction_date DESC 
                  LIMIT 5";
$result_terbaru = mysqli_query($koneksi, $query_terbaru);
$transaksi_terbaru = [];
while ($row = mysqli_fetch_assoc($result_terbaru)) {
    $transaksi_terbaru[] = $row;
}

// ===========================================
// PROSES TAMBAH MENU (jika ada form di dashboard)
// ===========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_menu'])) {
    $item_name = mysqli_real_escape_string($koneksi, $_POST['item_name']);
    $category = mysqli_real_escape_string($koneksi, $_POST['category']);
    $description = mysqli_real_escape_string($koneksi, $_POST['description']);
    $price = mysqli_real_escape_string($koneksi, $_POST['price']);
    
    $query = "INSERT INTO menu_items (item_name, category, description, price, created_by, created_at) 
              VALUES ('$item_name', '$category', '$description', '$price', $user_id, NOW())";
    
    if (mysqli_query($koneksi, $query)) {
        $new_item_id = mysqli_insert_id($koneksi);
        
        header('Location: dashboard.php?success=tambah_menu&id=' . $new_item_id);
        exit();
    }
}

// ===========================================
// PROSES UPDATE STATUS MENU
// ===========================================
if (isset($_GET['toggle_menu'])) {
    $item_id = mysqli_real_escape_string($koneksi, $_GET['toggle_menu']);
    
    // Cek apakah menu milik seller yang login
    $check_query = "SELECT item_name, is_available FROM menu_items WHERE item_id = $item_id AND created_by = $user_id";
    $check_result = mysqli_query($koneksi, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $menu_data = mysqli_fetch_assoc($check_result);
        $new_status = $menu_data['is_available'] ? 0 : 1;
        
        $query = "UPDATE menu_items SET is_available = $new_status WHERE item_id = $item_id AND created_by = $user_id";
        
        if (mysqli_query($koneksi, $query)) {
            header('Location: dashboard.php?success=toggle_menu&id=' . $item_id);
            exit();
        }
    }
}

// ===========================================
// PROSES UPDATE STATUS TRANSAKSI
// ===========================================
if (isset($_GET['update_transaksi'])) {
    $transaction_id = mysqli_real_escape_string($koneksi, $_GET['update_transaksi']);
    $new_status = mysqli_real_escape_string($koneksi, $_GET['status']);
    
    // Cek apakah transaksi dilayani oleh seller yang login
    $check_query = "SELECT total_amount FROM transactions WHERE transaction_id = $transaction_id AND served_by = $user_id";
    $check_result = mysqli_query($koneksi, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $query = "UPDATE transactions SET status = '$new_status' WHERE transaction_id = $transaction_id";
        
        if (mysqli_query($koneksi, $query)) {
            header('Location: dashboard.php?success=update_transaksi&id=' . $transaction_id);
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Seller - Cafe Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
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
        
        .bg-gradient-card {
            background: linear-gradient(135deg, rgba(139, 69, 19, 0.1) 0%, rgba(244, 164, 96, 0.05) 100%);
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
        
        .chart-container {
            background: linear-gradient(135deg, #fff 0%, #fefce8 100%);
            border: 1px solid rgba(234, 179, 8, 0.2);
            border-radius: 1rem;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-completed {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .status-pending {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }
        
        .status-paid {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
        }
        
        .floating-coffee {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-amber-50 to-yellow-50 min-h-screen">
    <!-- Floating Coffee Elements -->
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
                        <h2 class="text-lg font-semibold text-amber-900"> Seller</h2>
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
                        <h3 class="font-semibold"><?php echo $_SESSION['nama']; ?></h3>
                        <p class="text-sm text-amber-100">Seller</p>
                    </div>
                </div>
            </div>
            
            <!-- Navigation -->
            <div class="p-4 space-y-2">
                <a href="dashboard.php" class="sidebar-link active flex items-center space-x-3 p-3 rounded-xl text-amber-700 bg-gradient-to-r from-amber-50 to-transparent">
                    <i class="fas fa-chart-line text-amber-600 w-6"></i>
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
                
                <a href="laporan.php" class="sidebar-link flex items-center space-x-3 p-3 rounded-xl text-gray-700 hover:text-amber-700">
                    <i class="fas fa-chart-bar text-gray-500 w-6"></i>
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
                            <i class="fas fa-mug-hot text-amber-600 mr-3"></i>
                            Dashboard Cafe
                        </h1>
                        <p class="text-amber-600 mt-2">
                            Selamat datang, <?php echo $_SESSION['nama']; ?>! 
                            <span class="text-amber-400">|</span> 
                            <span id="currentTime" class="font-medium"></span>
                        </p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <a href="menu.php?action=add" class="px-4 py-2 bg-gradient-cafe text-white rounded-xl hover:shadow-lg transition-all duration-300 flex items-center space-x-2">
                            <i class="fas fa-plus"></i>
                            <span>Tambah Menu</span>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <!-- Menu Card -->
                <div class="stat-card rounded-2xl p-6 animate-slide-up" style="animation-delay: 0.1s;">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-amber-600 text-sm font-medium">Total Menu</p>
                            <h3 class="text-3xl font-bold text-amber-900 mt-2"><?php echo $stats['menu']; ?></h3>
                            <p class="text-amber-500 text-sm mt-2">Item tersedia</p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-amber-100 to-amber-200 flex items-center justify-center">
                            <i class="fas fa-utensils text-amber-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-amber-100">
                        <a href="menu.php" class="text-amber-600 hover:text-amber-800 text-sm font-medium flex items-center">
                            Lihat semua menu
                            <i class="fas fa-arrow-right ml-2"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Transaksi Card -->
                <div class="stat-card rounded-2xl p-6 animate-slide-up" style="animation-delay: 0.2s;">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-amber-600 text-sm font-medium">Total Transaksi</p>
                            <h3 class="text-3xl font-bold text-amber-900 mt-2"><?php echo $stats['transaksi']; ?></h3>
                            <p class="text-amber-500 text-sm mt-2">Selesai hari ini</p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-emerald-100 to-emerald-200 flex items-center justify-center">
                            <i class="fas fa-receipt text-emerald-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-amber-100">
                        <a href="transaksi.php" class="text-amber-600 hover:text-amber-800 text-sm font-medium flex items-center">
                            Lihat transaksi
                            <i class="fas fa-arrow-right ml-2"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Pendapatan Card -->
                <div class="stat-card rounded-2xl p-6 animate-slide-up" style="animation-delay: 0.3s;">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-amber-600 text-sm font-medium">Pendapatan</p>
                            <h3 class="text-3xl font-bold text-amber-900 mt-2">Rp <?php echo number_format($stats['pendapatan'], 0, ',', '.'); ?></h3>
                            <p class="text-emerald-500 text-sm mt-2 font-medium">
                                <i class="fas fa-arrow-up mr-1"></i>
                                Total pendapatan
                            </p>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-cyan-100 to-cyan-200 flex items-center justify-center animate-pulse-gold">
                            <i class="fas fa-coins text-cyan-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-amber-100">
                        <a href="laporan.php" class="text-amber-600 hover:text-amber-800 text-sm font-medium flex items-center">
                            Lihat laporan
                            <i class="fas fa-arrow-right ml-2"></i>
                        </a>
                    </div>
                </div>
                
            </div>
            
            <!-- Charts and Tables Section -->
            <div class="grid grid-cols-1 gap-6 mb-8">
                <!-- Transaksi Terbaru -->
                <div class="menu-card rounded-2xl p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-xl font-bold text-amber-900">
                            <i class="fas fa-history text-amber-600 mr-2"></i>
                            Transaksi Terbaru
                        </h3>
                        <a href="transaksi.php" class="text-sm text-amber-600 hover:text-amber-800">
                            Lihat semua →
                        </a>
                    </div>
                    
                    <div class="space-y-4">
                        <?php if (!empty($transaksi_terbaru)): ?>
                            <?php foreach ($transaksi_terbaru as $transaksi): ?>
                            <div class="flex items-center justify-between p-3 bg-gradient-to-r from-white to-amber-50 rounded-xl hover:bg-amber-50 transition-all duration-300">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 rounded-full bg-gradient-cafe/10 flex items-center justify-center">
                                        <i class="fas fa-receipt text-amber-600"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-medium text-amber-900"><?php echo $transaksi['full_name']; ?></h4>
                                        <p class="text-sm text-amber-600">
                                            <?php echo date('d M H:i', strtotime($transaksi['transaction_date'])); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-amber-900">Rp <?php echo number_format($transaksi['total_amount'], 0, ',', '.'); ?></p>
                                    <span class="status-badge status-<?php echo $transaksi['status']; ?>">
                                        <?php echo ucfirst($transaksi['status']); ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-8 text-amber-500">
                                <i class="fas fa-receipt text-3xl mb-3"></i>
                                <p>Belum ada transaksi</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="menu-card rounded-2xl p-6">
                <h3 class="text-xl font-bold text-amber-900 mb-6">
                    <i class="fas fa-bolt text-yellow-500 mr-2"></i>
                    Quick Actions
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="menu.php?action=add" class="bg-gradient-to-br from-amber-50 to-amber-100 border border-amber-200 rounded-xl p-4 text-center hover:shadow-lg transition-all duration-300 group">
                        <div class="w-12 h-12 rounded-full bg-gradient-cafe mx-auto mb-3 flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
                            <i class="fas fa-plus text-white"></i>
                        </div>
                        <h4 class="font-medium text-amber-900">Tambah Menu</h4>
                        <p class="text-sm text-amber-600 mt-1">Menu baru</p>
                    </a>
                    
                    <a href="transaksi.php?action=create" class="bg-gradient-to-br from-emerald-50 to-emerald-100 border border-emerald-200 rounded-xl p-4 text-center hover:shadow-lg transition-all duration-300 group">
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-emerald-400 to-emerald-600 mx-auto mb-3 flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
                            <i class="fas fa-cash-register text-white"></i>
                        </div>
                        <h4 class="font-medium text-emerald-900">Transaksi Baru</h4>
                        <p class="text-sm text-emerald-600 mt-1">Pesanan baru</p>
                    </a>
                    
                    <a href="laporan.php" class="bg-gradient-to-br from-blue-50 to-blue-100 border border-blue-200 rounded-xl p-4 text-center hover:shadow-lg transition-all duration-300 group">
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 mx-auto mb-3 flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
                            <i class="fas fa-chart-pie text-white"></i>
                        </div>
                        <h4 class="font-medium text-blue-900">Laporan</h4>
                        <p class="text-sm text-blue-600 mt-1">Analisis data</p>
                    </a>
                    
                </div>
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
        
        // Initialize time and update every second
        updateTime();
        setInterval(updateTime, 1000);
        
        // Add hover effects to stat cards
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-5px)';
            });
            
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0)';
            });
        });
        
        // Initialize animations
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
        
        // Observe elements for animation
        document.querySelectorAll('.stat-card, .menu-card').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>