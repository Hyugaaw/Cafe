<?php
session_start();
require '../koneksi.php';

// Cek apakah sudah login dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

// ===========================================
// AMBIL STATISTIK PENGGUNA
// ===========================================
$query_total = "SELECT COUNT(*) as total FROM users";
$result_total = mysqli_query($koneksi, $query_total);
$stats_pengguna = mysqli_fetch_assoc($result_total)['total'];

$query_admin = "SELECT COUNT(*) as total_admin FROM users WHERE user_role = 'admin'";
$result_admin = mysqli_query($koneksi, $query_admin);
$admin_stats = mysqli_fetch_assoc($result_admin);

$query_seller = "SELECT COUNT(*) as total_seller FROM users WHERE user_role = 'seller'";
$result_seller = mysqli_query($koneksi, $query_seller);
$seller_stats = mysqli_fetch_assoc($result_seller);

$query_customer = "SELECT COUNT(*) as total_customer FROM users WHERE user_role = 'customer'";
$result_customer = mysqli_query($koneksi, $query_customer);
$customer_stats = mysqli_fetch_assoc($result_customer);

// ===========================================
// AMBIL SEMUA PENGGUNA UNTUK DITAMPILKAN
// ===========================================
$query = "SELECT * FROM users ORDER BY created_at DESC";
$result = mysqli_query($koneksi, $query);

// ===========================================
// PROSES TAMBAH PENGGUNA
// ===========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    $full_name = mysqli_real_escape_string($koneksi, $_POST['full_name']);
    $phone = mysqli_real_escape_string($koneksi, $_POST['phone']);
    $user_role = mysqli_real_escape_string($koneksi, $_POST['user_role']);
    
    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    $query = "INSERT INTO users (username, password_hash, full_name, phone, user_role, created_at) 
              VALUES ('$username', '$password_hash', '$full_name', '$phone', '$user_role', NOW())";
    
    if (mysqli_query($koneksi, $query)) {
        $new_user_id = mysqli_insert_id($koneksi);
        
        header('Location: pengguna.php?success=tambah&id=' . $new_user_id);
        exit();
    } else {
        header('Location: pengguna.php?error=tambah_gagal');
        exit();
    }
}

// ===========================================
// PROSES EDIT PENGGUNA
// ===========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $user_id = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $full_name = mysqli_real_escape_string($koneksi, $_POST['full_name']);
    $phone = mysqli_real_escape_string($koneksi, $_POST['phone']);
    $user_role = mysqli_real_escape_string($koneksi, $_POST['user_role']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Gunakan prepared statement untuk menghindari masalah dan memastikan update berhasil
    if (!empty($_POST['password'])) {
        $password = $_POST['password'];
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $query = "UPDATE users SET username = ?, password_hash = ?, full_name = ?, phone = ?, user_role = ?, is_active = ? WHERE user_id = ?";
        $stmt = mysqli_prepare($koneksi, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sssssii', $username, $password_hash, $full_name, $phone, $user_role, $is_active, $user_id);
            $ok = mysqli_stmt_execute($stmt);
        } else {
            $ok = false;
        }
    } else {
        $query = "UPDATE users SET username = ?, full_name = ?, phone = ?, user_role = ?, is_active = ? WHERE user_id = ?";
        $stmt = mysqli_prepare($koneksi, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssssii', $username, $full_name, $phone, $user_role, $is_active, $user_id);
            $ok = mysqli_stmt_execute($stmt);
        } else {
            $ok = false;
        }
    }

    if ($ok) {
        header('Location: pengguna.php?success=edit&id=' . $user_id);
        exit();
    } else {
        $err = mysqli_error($koneksi);
        header('Location: pengguna.php?error=edit_gagal&msg=' . urlencode($err));
        exit();
    }
}

// ===========================================
// PROSES HAPUS PENGGUNA
// ===========================================
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Cek apakah pengguna ini admin yang sedang login
    if ($id == $_SESSION['user_id']) {
        header('Location: pengguna.php?error=self_delete');
        exit();
    }
    
    $query = "DELETE FROM users WHERE user_id = $id";
    
    if (mysqli_query($koneksi, $query)) {
        header('Location: pengguna.php?success=hapus');
        exit();
    } else {
        header('Location: pengguna.php?error=hapus_gagal');
        exit();
    }
}

// ===========================================
// PROSES RESET PASSWORD (jika ada fitur khusus)
// ===========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $user_id = isset($_POST['reset_user_id']) ? (int) $_POST['reset_user_id'] : 0;
    $new_password = $_POST['new_password'];

    // Hash password baru
    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

    $query = "UPDATE users SET password_hash = ? WHERE user_id = ?";
    $stmt = mysqli_prepare($koneksi, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'si', $password_hash, $user_id);
        $ok = mysqli_stmt_execute($stmt);
    } else {
        $ok = false;
    }

    if ($ok) {
        header('Location: pengguna.php?success=reset_password&id=' . $user_id);
        exit();
    } else {
        $err = mysqli_error($koneksi);
        header('Location: pengguna.php?error=reset_gagal&msg=' . urlencode($err));
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - Cafe Management</title>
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
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-active {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .status-inactive {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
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
                        <h2 class="text-lg font-semibold text-amber-900">Admin</h2>
                        <p class="text-sm text-amber-600">Kelola Pengguna</p>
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
                        <p class="text-sm text-amber-100">Administrator</p>
                    </div>
                </div>
            </div>
            
            <!-- Navigation -->
            <div class="p-4 space-y-2">
                <a href="dashboard.php" class="sidebar-link flex items-center space-x-3 p-3 rounded-xl text-gray-700 hover:text-amber-700">
                    <i class="fas fa-chart-line text-gray-500 w-6"></i>
                    <span class="font-medium">Dashboard</span>
                </a>
                
                <a href="pengguna.php" class="sidebar-link active flex items-center space-x-3 p-3 rounded-xl text-amber-700 bg-gradient-to-r from-amber-50 to-transparent">
                    <i class="fas fa-users text-amber-600 w-6"></i>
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
                            <i class="fas fa-users text-amber-600 mr-3"></i>
                            Kelola Pengguna Cafe
                        </h1>
                        <p class="text-amber-600 mt-2">
                            Kelola akun admin, seller, dan pelanggan
                        </p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <!-- Success Message -->
                        <?php if (isset($_GET['success'])): 
                            $messages = [
                                'tambah' => 'Pengguna berhasil ditambahkan!',
                                'edit' => 'Pengguna berhasil diperbarui!',
                                'hapus' => 'Pengguna berhasil dihapus!'
                            ];
                            if (isset($messages[$_GET['success']])): ?>
                            <div class="px-4 py-2 bg-green-100 border border-green-200 text-green-700 rounded-xl animate-slide-up">
                                <i class="fas fa-check-circle mr-2"></i>
                                <?php echo $messages[$_GET['success']]; ?>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <!-- Error Messages -->
                        <?php if (isset($_GET['error'])): 
                            $error_messages = [
                                'self_delete' => 'Tidak dapat menghapus akun sendiri!'
                            ];
                            if (isset($error_messages[$_GET['error']])): ?>
                            <div class="px-4 py-2 bg-red-100 border border-red-200 text-red-700 rounded-xl animate-slide-up">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <?php echo $error_messages[$_GET['error']]; ?>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <button onclick="openAddModal()" class="px-4 py-2 bg-gradient-cafe text-white rounded-xl hover:shadow-lg transition-all duration-300 flex items-center space-x-2">
                            <i class="fas fa-plus"></i>
                            <span>Tambah Pengguna</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Stats Summary -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-amber-600 text-sm">Total Pengguna</p>
                            <h3 class="text-2xl font-bold text-amber-900 mt-2"><?php echo $stats_pengguna; ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center">
                            <i class="fas fa-users text-amber-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-600 text-sm">Admin</p>
                            <h3 class="text-2xl font-bold text-purple-900 mt-2"><?php echo $admin_stats['total_admin']; ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                            <i class="fas fa-crown text-purple-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-orange-600 text-sm">Seller</p>
                            <h3 class="text-2xl font-bold text-orange-900 mt-2"><?php echo $seller_stats['total_seller']; ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-orange-100 flex items-center justify-center">
                            <i class="fas fa-briefcase text-orange-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-amber-100 card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-emerald-600 text-sm">Pelanggan</p>
                            <h3 class="text-2xl font-bold text-emerald-900 mt-2"><?php echo $customer_stats['total_customer']; ?></h3>
                        </div>
                        <div class="w-12 h-12 rounded-full bg-emerald-100 flex items-center justify-center">
                            <i class="fas fa-user-friends text-emerald-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pengguna List -->
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-amber-100">
                <div class="p-6 border-b border-amber-100">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-bold text-amber-900">
                            <i class="fas fa-list-ul text-amber-600 mr-2"></i>
                            Daftar Pengguna
                        </h2>
                        <div class="flex items-center space-x-3">
                            <div class="relative">
                                <input type="text" 
                                       placeholder="Cari pengguna..." 
                                       id="searchPengguna"
                                       class="pl-10 pr-4 py-2 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-amber-400"></i>
                            </div>
                            <select id="filterRole" class="px-4 py-2 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <option value="">Semua Role</option>
                                <option value="admin">Admin</option>
                                <option value="seller">Seller</option>
                                <option value="customer">Customer</option>
                            </select>
                            <select id="filterStatusUser" class="px-4 py-2 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <option value="">Semua Status</option>
                                <option value="active">Aktif</option>
                                <option value="inactive">Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-amber-50">
                            <tr>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">No</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Pengguna</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Role</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Status</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Bergabung</th>
                                <th class="py-4 px-6 text-left text-amber-700 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="penggunaTableBody">
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr class="border-b border-amber-100 hover:bg-amber-50/50 transition-colors duration-200" 
                                    data-name="<?php echo strtolower($row['full_name'] . ' ' . $row['username']); ?>"
                                    data-role="<?php echo htmlspecialchars($row['user_role']); ?>"
                                    data-status="<?php echo $row['is_active'] ? 'active' : 'inactive'; ?>">
                                    <td class="py-4 px-6 text-amber-600 font-medium"><?php echo $no++; ?></td>
                                    <td class="py-4 px-6">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 rounded-lg bg-gradient-cafe flex items-center justify-center">
                                                <i class="fas fa-user text-white"></i>
                                            </div>
                                            <div>
                                                <h4 class="font-semibold text-amber-900"><?php echo htmlspecialchars($row['full_name']); ?></h4>
                                                <p class="text-sm text-amber-600">
                                                    @<?php echo htmlspecialchars($row['username']); ?>
                                                    <?php if (!empty($row['phone'])): ?>
                                                        <br>📞 <?php echo htmlspecialchars($row['phone']); ?>
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="role-badge role-<?php echo $row['user_role']; ?>">
                                            <?php 
                                                if ($row['user_role'] == 'admin') echo 'Admin';
                                                elseif ($row['user_role'] == 'seller') echo 'Seller';
                                                else echo 'Customer';
                                            ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="status-badge status-<?php echo $row['is_active'] ? 'active' : 'inactive'; ?>">
                                            <?php echo $row['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="text-amber-900"><?php echo date('d M Y', strtotime($row['created_at'])); ?></span><br>
                                        <span class="text-sm text-amber-600"><?php echo date('H:i', strtotime($row['created_at'])); ?></span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="flex space-x-2">
                                            <button onclick="openEditModal(
                                                <?php echo $row['user_id']; ?>,
                                                '<?php echo addslashes($row['username']); ?>',
                                                '<?php echo addslashes($row['full_name']); ?>',
                                                '<?php echo addslashes($row['phone']); ?>',
                                                '<?php echo addslashes($row['user_role']); ?>',
                                                <?php echo $row['is_active']; ?>
                                            )" 
                                                class="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors duration-200">
                                                <i class="fas fa-edit mr-1"></i> Edit
                                            </button>
                                            <button onclick="confirmDelete(<?php echo $row['user_id']; ?>, '<?php echo addslashes($row['full_name']); ?>')" 
                                                class="px-3 py-1 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors duration-200"
                                                <?php echo ($row['user_id'] == $_SESSION['user_id']) ? 'disabled title="Tidak dapat menghapus akun sendiri"' : ''; ?>>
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
                                            <i class="fas fa-users text-4xl mb-4"></i>
                                            <p class="text-lg">Belum ada pengguna</p>
                                            <p class="text-sm mt-2">Tambahkan pengguna pertama Anda!</p>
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
                        Tambah Pengguna Baru
                    </h3>
                </div>
                
                <form method="POST" class="p-6">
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
                                onclick="closeAddModal()"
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
    
    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 z-50 hidden modal-overlay">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md modal-content">
                <div class="p-6 border-b border-amber-100">
                    <h3 class="text-xl font-bold text-amber-900">
                        <i class="fas fa-edit text-amber-600 mr-2"></i>
                        Edit Pengguna
                    </h3>
                </div>
                
                <form method="POST" class="p-6">
                    <input type="hidden" name="user_id" id="editUserId">
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Username
                            </label>
                            <input type="text" 
                                   name="username" 
                                   id="editUsername"
                                   required 
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Password (Biarkan kosong jika tidak diubah)
                            </label>
                            <input type="password" 
                                   name="password" 
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                                   placeholder="Minimal 6 karakter">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Nama Lengkap
                            </label>
                            <input type="text" 
                                   name="full_name" 
                                   id="editFullName"
                                   required 
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Nomor Telepon
                            </label>
                            <input type="text" 
                                   name="phone" 
                                   id="editPhone"
                                   class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                                   placeholder="Contoh: 081234567890">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-amber-700 mb-2">
                                Role
                            </label>
                            <select name="user_role" 
                                    id="editUserRole"
                                    required 
                                    class="w-full px-4 py-3 border border-amber-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <option value="customer">Pelanggan</option>
                                <option value="admin">Administrator</option>
                                <option value="seller">Seller</option>
                            </select>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" 
                                   name="is_active" 
                                   id="editIsActive"
                                   class="w-4 h-4 text-amber-600 border-amber-300 rounded focus:ring-amber-500">
                            <label for="editIsActive" class="ml-2 text-sm text-amber-700">
                                Akun aktif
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
                            Update Pengguna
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
        }
        
        function openEditModal(id, username, full_name, phone, user_role, is_active) {
            document.getElementById('editUserId').value = id;
            document.getElementById('editUsername').value = username;
            document.getElementById('editFullName').value = full_name;
            document.getElementById('editPhone').value = phone;
            document.getElementById('editUserRole').value = user_role;
            document.getElementById('editIsActive').checked = is_active == 1;
            document.getElementById('editModal').classList.remove('hidden');
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }
        
        // Search and filter functionality
        document.getElementById('searchPengguna').addEventListener('input', function(e) {
            filterPengguna();
        });
        
        document.getElementById('filterRole').addEventListener('change', function(e) {
            filterPengguna();
        });
        
        document.getElementById('filterStatusUser').addEventListener('change', function(e) {
            filterPengguna();
        });
        
        function filterPengguna() {
            const searchTerm = document.getElementById('searchPengguna').value.toLowerCase();
            const filterRole = document.getElementById('filterRole').value;
            const filterStatus = document.getElementById('filterStatusUser').value;
            const rows = document.querySelectorAll('#penggunaTableBody tr');
            
            rows.forEach(row => {
                const name = row.getAttribute('data-name');
                const role = row.getAttribute('data-role');
                const status = row.getAttribute('data-status');
                const nameMatch = name.includes(searchTerm);
                const roleMatch = !filterRole || role === filterRole;
                const statusMatch = !filterStatus || status === filterStatus;
                
                if (nameMatch && roleMatch && statusMatch) {
                    row.classList.remove('hidden');
                } else {
                    row.classList.add('hidden');
                }
            });
        }
        
        // Delete confirmation
        function confirmDelete(id, name) {
            if (confirm(`Apakah Anda yakin ingin menghapus pengguna "${name}"?\n\nPerhatian: Aksi ini tidak dapat dibatalkan.`)) {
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
