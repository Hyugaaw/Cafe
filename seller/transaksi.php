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

$query_menu = "SELECT COUNT(*) as total FROM menu_items";
$result_menu = mysqli_query($koneksi, $query_menu);
$stats_menu = mysqli_fetch_assoc($result_menu)['total'];

// Ambil semua transaksi untuk ditampilkan - hanya dari seller login
$query = "SELECT t.*, u.full_name, u.username, u.phone 
          FROM transactions t 
          JOIN users u ON t.customer_id = u.user_id 
          WHERE t.served_by = $user_id
          ORDER BY t.transaction_date DESC";
$result = mysqli_query($koneksi, $query);

// Proses update status transaksi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $transaction_id = $_POST['transaction_id'];
    $status = $_POST['status'];
    
    $query = "UPDATE transactions SET status = '$status' WHERE transaction_id = $transaction_id";
    mysqli_query($koneksi, $query);
    
    header('Location: transaksi.php?success=update');
    exit();
}

// Proses hapus transaksi
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Hapus detail transaksi terlebih dahulu
    $query_detail = "DELETE FROM transaction_details WHERE transaction_id = $id";
    mysqli_query($koneksi, $query_detail);
    
    // Hapus transaksi
    $query = "DELETE FROM transactions WHERE transaction_id = $id";
    mysqli_query($koneksi, $query);
    
    header('Location: transaksi.php?success=hapus');
    exit();
}

// Hitung statistik transaksi untuk dashboard - dari seller login
$today = date('Y-m-d');
$query_today = "SELECT COUNT(*) as total_today, SUM(total_amount) as revenue_today 
                FROM transactions 
                WHERE DATE(transaction_date) = '$today' AND status = 'completed' AND served_by = $user_id";
$result_today = mysqli_query($koneksi, $query_today);
$today_stats = mysqli_fetch_assoc($result_today);

$query_month = "SELECT COUNT(*) as total_month, SUM(total_amount) as revenue_month 
                FROM transactions 
                WHERE MONTH(transaction_date) = MONTH(CURDATE()) 
                AND YEAR(transaction_date) = YEAR(CURDATE())
                AND status = 'completed'
                AND served_by = $user_id";
$result_month = mysqli_query($koneksi, $query_month);
$month_stats = mysqli_fetch_assoc($result_month);

$query_pending = "SELECT COUNT(*) as total_pending FROM transactions WHERE status = 'pending' AND served_by = $user_id";
$result_pending = mysqli_query($koneksi, $query_pending);
$pending_stats = mysqli_fetch_assoc($result_pending);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Transaksi - Cafe Management</title>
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
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-pending {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }
        
        .status-completed {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .status-paid {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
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
                        <h2 class="text-lg font-semibold text-amber-900">Seller</h2>
                        <p class="text-sm text-amber-600">Kelola Transaksi</p>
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
                
                <a href="transaksi.php" class="sidebar-link active flex items-center space-x-3 p-3 rounded-xl text-amber-700 bg-gradient-to-r from-amber-50 to-transparent">
                    <i class="fas fa-receipt text-amber-600 w-6"></i>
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
                            <i class="fas fa-receipt text-amber-600 mr-3"></i>
                            Kelola Transaksi Cafe
                        </h1>
                        <p class="text-amber-600 mt-2">
                            Lihat dan kelola transaksi dari pelanggan
                        </p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <!-- Success Message -->
                        <?php if (isset($_GET['success'])): 
                            $messages = [
                                'update' => 'Status transaksi berhasil diperbarui!',
                                'hapus' => 'Transaksi berhasil dihapus!'
                            ];
                            if (isset($messages[$_GET['success']])): ?>
                            <div class="px-4 py-2 bg-green-100 border border-green-200 text-green-700 rounded-xl animate-slide-up">
                                <i class="fas fa-check-circle mr-2"></i>
                                <?php echo $messages[$_GET['success']]; ?>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Stats Summary -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-amber-600 text-sm">Transaksi Hari Ini</p>
                            <h3 class="text-2xl font-bold text-amber-900 mt-2"><?php echo $today_stats['total_today'] ?: 0; ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center">
                            <i class="fas fa-calendar-day text-amber-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-emerald-600 text-sm">Pendapatan Hari Ini</p>
                            <h3 class="text-2xl font-bold text-emerald-900 mt-2">Rp <?php echo number_format($today_stats['revenue_today'] ?: 0, 0, ',', '.'); ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-emerald-100 flex items-center justify-center">
                            <i class="fas fa-coins text-emerald-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-600 text-sm">Pendapatan Bulan Ini</p>
                            <h3 class="text-2xl font-bold text-purple-900 mt-2">Rp <?php echo number_format($month_stats['revenue_month'] ?: 0, 0, ',', '.'); ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                            <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-orange-600 text-sm">Menunggu Konfirmasi</p>
                            <h3 class="text-2xl font-bold text-orange-900 mt-2"><?php echo $pending_stats['total_pending'] ?: 0; ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-orange-100 flex items-center justify-center">
                            <i class="fas fa-clock text-orange-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Transaksi List -->
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-amber-100">
                <div class="p-6 border-b border-amber-100">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-bold text-amber-900">
                            <i class="fas fa-list-ul text-amber-600 mr-2"></i>
                            Daftar Transaksi Pelanggan
                        </h2>
                        <div class="flex items-center space-x-3">
                            <div class="relative">
                                <input type="text" 
                                       placeholder="Cari pelanggan..." 
                                       id="searchTransaksi"
                                       class="pl-10 pr-4 py-2 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-amber-400"></i>
                            </div>
                            <select id="filterStatus" class="px-4 py-2 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <option value="">Semua Status</option>
                                <option value="pending">Pending</option>
                                <option value="completed">Completed</option>
                                <option value="paid">Paid</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-amber-50">
                            <tr>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">No</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">ID Transaksi</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Pelanggan</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Tanggal</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Total</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Status</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="transaksiTableBody">
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr class="border-b border-amber-100 hover:bg-amber-50/50 transition-colors duration-200" 
                                    data-customer="<?php echo strtolower($row['full_name']); ?>"
                                    data-status="<?php echo htmlspecialchars($row['status']); ?>">
                                    <td class="py-4 px-6 text-amber-600 font-medium"><?php echo $no++; ?></td>
                                    <td class="py-4 px-6">
                                        <span class="font-mono text-amber-900 font-semibold">#TRX<?php echo str_pad($row['transaction_id'], 6, '0', STR_PAD_LEFT); ?></span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div>
                                            <h4 class="font-semibold text-amber-900"><?php echo htmlspecialchars($row['full_name']); ?></h4>
                                            <p class="text-sm text-amber-600">
                                                @<?php echo htmlspecialchars($row['username']); ?>
                                                <?php if (!empty($row['phone'])): ?>
                                                    <br>📞 <?php echo htmlspecialchars($row['phone']); ?>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="text-amber-900"><?php echo date('d M Y', strtotime($row['transaction_date'])); ?></span><br>
                                        <span class="text-sm text-amber-600"><?php echo date('H:i', strtotime($row['transaction_date'])); ?></span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="font-bold text-amber-900">
                                            Rp <?php echo number_format($row['total_amount'], 0, ',', '.'); ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="status-badge status-<?php echo $row['status']; ?>">
                                            <?php 
                                            $status_text = [
                                                'pending' => 'Menunggu',
                                                'completed' => 'Selesai',
                                                'paid' => 'Dibayar'
                                            ];
                                            echo $status_text[$row['status']] ?? ucfirst($row['status']); 
                                            ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="flex space-x-2">
                                            <button onclick="openStatusModal(<?php echo $row['transaction_id']; ?>, '<?php echo $row['status']; ?>')" 
                                                class="px-3 py-1 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition-colors duration-200">
                                                <i class="fas fa-edit mr-1"></i> Status
                                            </button>
                                            <button onclick="confirmDelete(<?php echo $row['transaction_id']; ?>)" 
                                                class="px-3 py-1 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors duration-200">
                                                <i class="fas fa-trash mr-1"></i> Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="py-12 text-center">
                                        <div class="text-amber-500">
                                            <i class="fas fa-receipt text-4xl mb-4"></i>
                                            <p class="text-lg">Belum ada transaksi</p>
                                            <p class="text-sm mt-2">Pelanggan belum melakukan pemesanan</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Status Update Modal -->
    <div id="statusModal" class="fixed inset-0 z-50 hidden modal-overlay">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md modal-content">
                <div class="p-6 border-b border-amber-100">
                    <h3 class="text-xl font-bold text-amber-900">
                        <i class="fas fa-edit text-amber-600 mr-2"></i>
                        Update Status Transaksi
                    </h3>
                </div>
                
                <form method="POST" class="p-6">
                    <input type="hidden" name="transaction_id" id="statusTransactionId">
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Status Transaksi
                            </label>
                            <select name="status" 
                                    id="statusSelect"
                                    required 
                                    class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <option value="pending">Menunggu</option>
                                <option value="completed">Selesai</option>
                                <option value="paid">Dibayar</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-3 mt-6 pt-6 border-t border-amber-100">
                        <button type="button" 
                                onclick="closeStatusModal()"
                                class="px-4 py-2 border border-amber-200 text-amber-700 rounded-xl hover:bg-amber-50 transition-colors duration-200">
                            Batal
                        </button>
                        <button type="submit" 
                                name="update_status"
                                class="px-4 py-2 bg-gradient-cafe text-white rounded-xl hover:shadow-lg transition-all duration-300">
                            <i class="fas fa-save mr-2"></i>
                            Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Modal functions
        function openStatusModal(id, currentStatus) {
            document.getElementById('statusTransactionId').value = id;
            document.getElementById('statusSelect').value = currentStatus;
            document.getElementById('statusModal').classList.remove('hidden');
        }
        
        function closeStatusModal() {
            document.getElementById('statusModal').classList.add('hidden');
        }
        
        // Initialize event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Search and filter functionality
            document.getElementById('searchTransaksi').addEventListener('input', filterTransaksi);
            document.getElementById('filterStatus').addEventListener('change', filterTransaksi);
        });
        
        function filterTransaksi() {
            const searchTerm = document.getElementById('searchTransaksi').value.toLowerCase();
            const filterStatus = document.getElementById('filterStatus').value;
            const rows = document.querySelectorAll('#transaksiTableBody tr');
            
            rows.forEach(row => {
                const customer = row.getAttribute('data-customer');
                const status = row.getAttribute('data-status');
                const customerMatch = customer.includes(searchTerm);
                const statusMatch = !filterStatus || status === filterStatus;
                
                if (customerMatch && statusMatch) {
                    row.classList.remove('hidden');
                } else {
                    row.classList.add('hidden');
                }
            });
        }
        
        // Delete confirmation
        function confirmDelete(id) {
            if (confirm('Apakah Anda yakin ingin menghapus transaksi ini?')) {
                window.location.href = '?hapus=' + id;
            }
        }
        
        // Close modals on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeStatusModal();
            }
        });
        
        // Close modal when clicking outside
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    if (this.id === 'statusModal') closeStatusModal();
                }
            });
        });
    </script>
</body>
</html>