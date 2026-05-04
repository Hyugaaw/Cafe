<?php
session_start();
require '../koneksi.php';

// Cek apakah sudah login dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header('Location: ../auth/login.php');
    exit();
}

// Proses tambah menu
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $harga = mysqli_real_escape_string($koneksi, $_POST['harga']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    
    $query = "INSERT INTO menu_items (item_name, category, price, description, created_by) 
              VALUES ('$nama', '$kategori', '$harga', '$deskripsi', {$_SESSION['user_id']})";
    mysqli_query($koneksi, $query);
    
    // Redirect untuk menghindari resubmit
    header('Location: menu.php?success=tambah');
    exit();
}

// Proses edit menu
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $id = $_POST['id'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $harga = mysqli_real_escape_string($koneksi, $_POST['harga']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $tersedia = isset($_POST['tersedia']) ? 1 : 0;
    
    $query = "UPDATE menu_items SET 
              item_name = '$nama',
              category = '$kategori',
              price = '$harga',
              description = '$deskripsi',
              is_available = $tersedia
              WHERE item_id = $id";
    mysqli_query($koneksi, $query);
    
    header('Location: menu.php?success=edit');
    exit();
}

// Proses hapus menu
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $query = "DELETE FROM menu_items WHERE item_id = $id";
    mysqli_query($koneksi, $query);
    
    header('Location: menu.php?success=hapus');
    exit();
}

// AMBIL STATISTIK UNTUK BADGE SIDEBAR (ditambahkan)
$user_id = $_SESSION['user_id'];

$query_transaksi = "SELECT COUNT(*) as total FROM transactions WHERE status = 'completed' AND served_by = $user_id";
$result_transaksi = mysqli_query($koneksi, $query_transaksi);
$stats_transaksi = mysqli_fetch_assoc($result_transaksi)['total'];

$query_pengguna = "SELECT COUNT(*) as total FROM users";
$result_pengguna = mysqli_query($koneksi, $query_pengguna);
$stats_pengguna = mysqli_fetch_assoc($result_pengguna)['total'];

// Ambil data menu - hanya yang dibuat oleh seller login
$query = "SELECT * FROM menu_items WHERE created_by = $user_id ORDER BY category, item_name";
$result = mysqli_query($koneksi, $query);

// Ambil kategori unik untuk filter - hanya dari seller login
$kategori_query = "SELECT DISTINCT category FROM menu_items WHERE created_by = $user_id ORDER BY category";
$kategori_result = mysqli_query($koneksi, $kategori_query);
$kategori_list = [];
while ($row = mysqli_fetch_assoc($kategori_result)) {
    $kategori_list[] = $row['category'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu - Cafe Management</title>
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
        
        .status-available {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .status-unavailable {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }
        
        .category-badge {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: white;
        }
        
        .price-tag {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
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
                        <p class="text-sm text-amber-600">Kelola Menu</p>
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
                
                <a href="menu.php" class="sidebar-link active flex items-center space-x-3 p-3 rounded-xl text-amber-700 bg-gradient-to-r from-amber-50 to-transparent">
                    <i class="fas fa-utensils text-amber-600 w-6"></i>
                    <span class="font-medium">Kelola Menu</span>
                </a>
                
                <a href="transaksi.php" class="sidebar-link flex items-center space-x-3 p-3 rounded-xl text-gray-700 hover:text-amber-700">
                    <i class="fas fa-receipt text-gray-500 w-6"></i>
                    <span class="font-medium">Transaksi</span>
                </a>
                
                <!-- Tambahkan menu Laporan untuk konsistensi -->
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
                            <i class="fas fa-utensils text-amber-600 mr-3"></i>
                            Kelola Menu Cafe
                        </h1>
                        <p class="text-amber-600 mt-2">
                            Kelola daftar menu, kategori, dan harga
                        </p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <!-- Success Message -->
                        <?php if (isset($_GET['success'])): 
                            $messages = [
                                'tambah' => 'Menu berhasil ditambahkan!',
                                'edit' => 'Menu berhasil diperbarui!',
                                'hapus' => 'Menu berhasil dihapus!'
                            ];
                            if (isset($messages[$_GET['success']])): ?>
                            <div class="px-4 py-2 bg-green-100 border border-green-200 text-green-700 rounded-xl animate-slide-up">
                                <i class="fas fa-check-circle mr-2"></i>
                                <?php echo $messages[$_GET['success']]; ?>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <button onclick="openAddModal()" class="px-4 py-2 bg-gradient-cafe text-white rounded-xl hover:shadow-lg transition-all duration-300 flex items-center space-x-2">
                            <i class="fas fa-plus"></i>
                            <span>Tambah Menu</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Stats Summary -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-amber-600 text-sm">Total Menu</p>
                            <?php
                            $total_query = "SELECT COUNT(*) as total FROM menu_items WHERE created_by = $user_id";
                            $total_result = mysqli_query($koneksi, $total_query);
                            $total = mysqli_fetch_assoc($total_result)['total'];
                            ?>
                            <h3 class="text-2xl font-bold text-amber-900 mt-2"><?php echo $total; ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center">
                            <i class="fas fa-utensils text-amber-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-emerald-600 text-sm">Menu Tersedia</p>
                            <?php
                            $available_query = "SELECT COUNT(*) as total FROM menu_items WHERE is_available = 1 AND created_by = $user_id";
                            $available_result = mysqli_query($koneksi, $available_query);
                            $available = mysqli_fetch_assoc($available_result)['total'];
                            ?>
                            <h3 class="text-2xl font-bold text-emerald-900 mt-2"><?php echo $available; ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-emerald-100 flex items-center justify-center">
                            <i class="fas fa-check-circle text-emerald-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-600 text-sm">Kategori</p>
                            <?php
                            $kategori_count = count($kategori_list);
                            ?>
                            <h3 class="text-2xl font-bold text-purple-900 mt-2"><?php echo $kategori_count; ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                            <i class="fas fa-tags text-purple-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-orange-600 text-sm">Harga Rata-rata</p>
                            <?php
                            $avg_query = "SELECT AVG(price) as avg_price FROM menu_items WHERE created_by = $user_id";
                            $avg_result = mysqli_query($koneksi, $avg_query);
                            $avg_row = mysqli_fetch_assoc($avg_result);
                            $avg_price = isset($avg_row['avg_price']) && $avg_row['avg_price'] !== null ? $avg_row['avg_price'] : 0;
                            ?>
                            <h3 class="text-2xl font-bold text-orange-900 mt-2">Rp <?php echo number_format($avg_price, 0, ',', '.'); ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-orange-100 flex items-center justify-center">
                            <i class="fas fa-coins text-orange-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Menu List -->
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-amber-100">
                <div class="p-6 border-b border-amber-100">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-bold text-amber-900">
                            <i class="fas fa-list-ul text-amber-600 mr-2"></i>
                            Daftar Menu
                        </h2>
                        <div class="flex items-center space-x-3">
                            <div class="relative">
                                <input type="text" 
                                       placeholder="Cari menu..." 
                                       id="searchMenu"
                                       class="pl-10 pr-4 py-2 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-amber-400"></i>
                            </div>
                            <select id="filterKategori" class="px-4 py-2 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($kategori_list as $kategori): ?>
                                <option value="<?php echo htmlspecialchars($kategori); ?>"><?php echo htmlspecialchars($kategori); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-amber-50">
                            <tr>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">No</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Menu</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Kategori</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Harga</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Status</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="menuTableBody">
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr class="border-b border-amber-100 hover:bg-amber-50/50 transition-colors duration-200" 
                                    data-name="<?php echo strtolower($row['item_name']); ?>"
                                    data-category="<?php echo htmlspecialchars($row['category']); ?>">
                                    <td class="py-4 px-6 text-amber-600 font-medium"><?php echo $no++; ?></td>
                                    <td class="py-4 px-6">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 rounded-lg bg-gradient-cafe flex items-center justify-center">
                                                <i class="fas fa-utensil-spoon text-white"></i>
                                            </div>
                                            <div>
                                                <h4 class="font-semibold text-amber-900"><?php echo htmlspecialchars($row['item_name']); ?></h4>
                                                <p class="text-sm text-amber-600"><?php echo htmlspecialchars($row['description'] ?: 'Tidak ada deskripsi'); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="category-badge status-badge"><?php echo htmlspecialchars($row['category']); ?></span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="price-tag status-badge font-bold">
                                            Rp <?php echo number_format($row['price'], 0, ',', '.'); ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="status-badge <?php echo $row['is_available'] ? 'status-available' : 'status-unavailable'; ?>">
                                            <?php echo $row['is_available'] ? 'Tersedia' : 'Tidak Tersedia'; ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="flex space-x-2">
                                            <button onclick="openEditModal(
                                                <?php echo $row['item_id']; ?>,
                                                '<?php echo addslashes($row['item_name']); ?>',
                                                '<?php echo addslashes($row['category']); ?>',
                                                <?php echo $row['price']; ?>,
                                                '<?php echo addslashes($row['description']); ?>',
                                                <?php echo $row['is_available']; ?>
                                            )" 
                                                class="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors duration-200">
                                                <i class="fas fa-edit mr-1"></i> Edit
                                            </button>
                                            <button onclick="confirmDelete(<?php echo $row['item_id']; ?>)" 
                                                class="px-3 py-1 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors duration-200">
                                                <i class="fas fa-trash mr-1"></i> Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="py-12 text-center">
                                        <div class="text-amber-500">
                                            <i class="fas fa-utensils text-4xl mb-4"></i>
                                            <p class="text-lg">Belum ada menu</p>
                                            <p class="text-sm mt-2">Tambahkan menu pertama Anda!</p>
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
    
    <!-- Add Modal -->
    <div id="addModal" class="fixed inset-0 z-50 hidden modal-overlay">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md modal-content">
                <div class="p-6 border-b border-amber-100">
                    <h3 class="text-xl font-bold text-amber-900">
                        <i class="fas fa-plus-circle text-amber-600 mr-2"></i>
                        Tambah Menu Baru
                    </h3>
                </div>
                
                <form method="POST" class="p-6">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Nama Menu
                            </label>
                            <input type="text" 
                                   name="nama" 
                                   required 
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                                   placeholder="Contoh: Espresso">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Kategori
                            </label>
                            <div class="flex items-center space-x-2">
                                <input type="text" 
                                       name="kategori" 
                                       id="kategoriInput"
                                       required 
                                       class="flex-1 px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                                       placeholder="Contoh: Kopi Panas">
                                <button type="button" 
                                        onclick="showKategoriSuggestions()"
                                        class="px-4 py-3 bg-amber-100 text-amber-700 rounded-xl hover:bg-amber-200">
                                    <i class="fas fa-list"></i>
                                </button>
                            </div>
                            <div id="kategoriSuggestions" class="hidden mt-2 p-3 bg-amber-50 rounded-xl border border-amber-200">
                                <p class="text-sm text-amber-600 mb-2">Kategori yang sudah ada:</p>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($kategori_list as $kategori): ?>
                                    <button type="button" 
                                            onclick="selectKategori('<?php echo htmlspecialchars($kategori); ?>')"
                                            class="px-3 py-1 bg-amber-100 text-amber-700 rounded-lg hover:bg-amber-200 text-sm">
                                        <?php echo htmlspecialchars($kategori); ?>
                                    </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Harga (Rp)
                            </label>
                            <input type="number" 
                                   name="harga" 
                                   required 
                                   min="0"
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                                   placeholder="Contoh: 25000">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Deskripsi
                            </label>
                            <textarea name="deskripsi" 
                                      rows="3"
                                      class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                                      placeholder="Deskripsi singkat menu"></textarea>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-3 mt-6 pt-6 border-t border-amber-100">
                        <button type="button" 
                                onclick="closeAddModal()"
                                class="px-4 py-2 border border-amber-200 text-amber-700 rounded-xl hover:bg-amber-50 transition-colors duration-200">
                            Batal
                        </button>
                        <button type="submit" 
                                name="tambah"
                                class="px-4 py-2 bg-gradient-cafe text-white rounded-xl hover:shadow-lg transition-all duration-300">
                            <i class="fas fa-save mr-2"></i>
                            Simpan Menu
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 z-50 hidden modal-overlay">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md modal-content">
                <div class="p-6 border-b border-amber-100">
                    <h3 class="text-xl font-bold text-amber-900">
                        <i class="fas fa-edit text-amber-600 mr-2"></i>
                        Edit Menu
                    </h3>
                </div>
                
                <form method="POST" class="p-6">
                    <input type="hidden" name="id" id="editId">
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Nama Menu
                            </label>
                            <input type="text" 
                                   name="nama" 
                                   id="editNama"
                                   required 
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Kategori
                            </label>
                            <input type="text" 
                                   name="kategori" 
                                   id="editKategori"
                                   required 
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Harga (Rp)
                            </label>
                            <input type="number" 
                                   name="harga" 
                                   id="editHarga"
                                   required 
                                   min="0"
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Deskripsi
                            </label>
                            <textarea name="deskripsi" 
                                      id="editDeskripsi"
                                      rows="3"
                                      class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"></textarea>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" 
                                   name="tersedia" 
                                   id="editTersedia"
                                   class="w-4 h-4 text-amber-600 border-amber-300 rounded focus:ring-amber-500">
                            <label for="editTersedia" class="ml-2 text-sm text-amber-700">
                                Menu tersedia untuk dipesan
                            </label>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-3 mt-6 pt-6 border-t border-amber-100">
                        <button type="button" 
                                onclick="closeEditModal()"
                                class="px-4 py-2 border border-amber-200 text-amber-700 rounded-xl hover:bg-amber-50 transition-colors duration-200">
                            Batal
                        </button>
                        <button type="submit" 
                                name="edit"
                                class="px-4 py-2 bg-gradient-cafe text-white rounded-xl hover:shadow-lg transition-all duration-300">
                            <i class="fas fa-save mr-2"></i>
                            Update Menu
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Modal functions
        function openAddModal() {
            document.getElementById('addModal').classList.remove('hidden');
        }
        
        function closeAddModal() {
            document.getElementById('addModal').classList.add('hidden');
            document.getElementById('kategoriSuggestions').classList.add('hidden');
        }
        
        function openEditModal(id, nama, kategori, harga, deskripsi, tersedia) {
            document.getElementById('editId').value = id;
            document.getElementById('editNama').value = nama;
            document.getElementById('editKategori').value = kategori;
            document.getElementById('editHarga').value = harga;
            document.getElementById('editDeskripsi').value = deskripsi;
            document.getElementById('editTersedia').checked = tersedia == 1;
            document.getElementById('editModal').classList.remove('hidden');
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }
        
        function showKategoriSuggestions() {
            const suggestions = document.getElementById('kategoriSuggestions');
            suggestions.classList.toggle('hidden');
        }
        
        function selectKategori(kategori) {
            document.getElementById('kategoriInput').value = kategori;
            document.getElementById('kategoriSuggestions').classList.add('hidden');
        }
        
        // Search and filter functionality
        document.getElementById('searchMenu').addEventListener('input', function(e) {
            filterMenu();
        });
        
        document.getElementById('filterKategori').addEventListener('change', function(e) {
            filterMenu();
        });
        
        function filterMenu() {
            const searchTerm = document.getElementById('searchMenu').value.toLowerCase();
            const filterCategory = document.getElementById('filterKategori').value;
            const rows = document.querySelectorAll('#menuTableBody tr');
            
            rows.forEach(row => {
                const name = row.getAttribute('data-name');
                const category = row.getAttribute('data-category');
                const nameMatch = name.includes(searchTerm);
                const categoryMatch = !filterCategory || category === filterCategory;
                
                if (nameMatch && categoryMatch) {
                    row.classList.remove('hidden');
                } else {
                    row.classList.add('hidden');
                }
            });
        }
        
        // Delete confirmation
        function confirmDelete(id) {
            if (confirm('Apakah Anda yakin ingin menghapus menu ini?')) {
                window.location.href = '?hapus=' + id;
            }
        }
        
        // Close modals on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAddModal();
                closeEditModal();
            }
        });
        
        // Close modal when clicking outside
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    if (this.id === 'addModal') closeAddModal();
                    if (this.id === 'editModal') closeEditModal();
                }
            });
        });
    </script>
</body>
</html>