<?php
session_start();
require '../koneksi.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = mysqli_real_escape_string($koneksi, $_POST['full_name']);
    $phone = mysqli_real_escape_string($koneksi, $_POST['phone']);
    $user_role = mysqli_real_escape_string($koneksi, $_POST['user_role']);
    
    // Validasi
    if (empty($username)) {
        $errors[] = "Username harus diisi";
    }
    
    if (empty($password)) {
        $errors[] = "Password harus diisi";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Password dan konfirmasi password tidak cocok";
    }
    
    if (empty($full_name)) {
        $errors[] = "Nama lengkap harus diisi";
    }
    
    if (!in_array($user_role, ['admin', 'seller', 'customer'])) {
        $user_role = 'customer';
    }

    
    // Cek username sudah ada atau belum
    $check_username = "SELECT * FROM users WHERE username = '$username'";
    $result_check = mysqli_query($koneksi, $check_username);
    if (mysqli_num_rows($result_check) > 0) {
        $errors[] = "Username sudah digunakan";
    }
    
    // Jika tidak ada error, simpan ke database
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO users (username, password_hash, full_name, phone, user_role, is_active) 
                  VALUES ('$username', '$password_hash', '$full_name', '$phone', '$user_role', 1)";
        
        if (mysqli_query($koneksi, $query)) {
            $success = "Registrasi berhasil! Akun $user_role telah dibuat.";
        } else {
            $errors[] = "Terjadi kesalahan: " . mysqli_error($koneksi);
        }
    }
}
?>
<?php $selected_role = isset($_POST['user_role']) ? $_POST['user_role'] : 'customer'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Cafe Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'cafe-brown': '#5D4037',
                        'cafe-cream': '#FFF3E0',
                        'cafe-gold': '#D7CCC8',
                        'cafe-dark': '#3E2723',
                        'cafe-mocha': '#8D6E63',
                        'cafe-light': '#EFEBE9',
                        'cafe-accent': '#A1887F',
                    },
                    fontFamily: {
                        'cafe': ['"Playfair Display"', 'serif'],
                        'sans': ['"Inter"', 'system-ui', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        
        .bg-cafe-gradient {
            background: linear-gradient(135deg, #EFEBE9 0%, #D7CCC8 50%, #BCAAA4 100%);
            background-attachment: fixed;
        }
        
        .cafe-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 
                0 20px 40px rgba(93, 64, 55, 0.1),
                0 10px 20px rgba(93, 64, 55, 0.06),
                inset 0 1px 0 rgba(255, 255, 255, 0.8);
        }
        
        .cafe-left-panel {
            background: linear-gradient(135deg, #5D4037 0%, #3E2723 100%);
            position: relative;
            overflow: hidden;
        }
        
        .cafe-left-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }
        
        .btn-cafe {
            background: linear-gradient(to right, #8D6E63, #5D4037);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .btn-cafe::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }
        
        .btn-cafe:hover::before {
            left: 100%;
        }
        
        .btn-cafe:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(93, 64, 55, 0.3);
        }
        
        .input-cafe {
            border: 2px solid #D7CCC8;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
            position: relative;
        }
        
        .input-cafe:hover {
            border-color: #A1887F;
            background: rgba(255, 255, 255, 0.95);
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(93, 64, 55, 0.08);
        }
        
        .input-cafe:focus {
            border-color: #8D6E63;
            box-shadow: 0 0 0 3px rgba(141, 110, 99, 0.1);
            background: white;
            transform: translateY(-2px);
        }
        
        .input-cafe::placeholder {
            color: #A1887F;
            opacity: 0.6;
            transition: all 0.3s ease;
        }
        
        .input-cafe:hover::placeholder {
            opacity: 0.8;
            transform: translateX(3px);
        }
        
        .input-cafe:focus::placeholder {
            opacity: 0.4;
            transform: translateX(5px);
        }
        
        .input-wrapper {
            position: relative;
            transition: all 0.3s ease;
        }
        
        .input-wrapper:hover {
            transform: scale(1.01);
        }
        
        .input-wrapper.focused {
            transform: scale(1.02);
        }
        
        .input-wrapper::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            border-radius: 0.5rem;
            background: linear-gradient(45deg, #8D6E63, #D7CCC8);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: -1;
        }
        
        .input-wrapper.focused::before {
            opacity: 0.15;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #8D6E63;
            cursor: pointer;
            padding: 4px;
            transition: all 0.3s ease;
        }
        
        .password-toggle:hover {
            color: #5D4037;
            transform: translateY(-50%) scale(1.1);
        }
        
        .text-cafe-title {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        
        .text-cafe-subtitle {
            font-family: 'Playfair Display', serif;
            font-weight: 500;
            letter-spacing: -0.3px;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        
        @keyframes slideInLeft {
            from { transform: translateX(-30px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideInRight {
            from { transform: translateX(30px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes floatCoffee {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            33% { transform: translateY(-15px) rotate(2deg); }
            66% { transform: translateY(-8px) rotate(-2deg); }
        }
        
        @keyframes pulseSoft {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.05); }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }
        
        .slide-in-left {
            animation: slideInLeft 0.6s ease-out;
        }
        
        .slide-in-right {
            animation: slideInRight 0.6s ease-out;
        }
        
        .floating-coffee {
            animation: floatCoffee 5s ease-in-out infinite;
        }
        
        .pulse-soft {
            animation: pulseSoft 2.5s ease-in-out infinite;
        }
        
        .role-card {
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid #D7CCC8;
            background: transparent;
            position: relative;
            overflow: hidden;
        }
        
        .role-card::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(141, 110, 99, 0.1);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .role-card:hover {
            transform: translateY(-3px);
            border-color: #8D6E63;
            box-shadow: 0 5px 15px rgba(93, 64, 55, 0.15);
        }
        
        .role-card.active {
            border-color: #5D4037;
            border-width: 3px;
            background: rgba(93, 64, 55, 0.05);
            box-shadow: 0 5px 20px rgba(93, 64, 55, 0.2);
        }
        
        .role-card.active::before {
            width: 200%;
            height: 200%;
        }
        
        .role-card .role-icon {
            transition: all 0.3s ease;
            color: #8D6E63;
        }
        
        .role-card:hover .role-icon {
            transform: scale(1.15) rotate(5deg);
        }
        
        .role-card.active .role-icon {
            color: #5D4037;
            transform: scale(1.2);
        }
        
        .role-card .role-text {
            transition: all 0.3s ease;
            color: #8D6E63;
        }
        
        .role-card.active .role-text {
            color: #5D4037;
            font-weight: 700;
        }
        
        @keyframes ripple {
            0% {
                transform: translate(-50%, -50%) scale(0);
                opacity: 1;
            }
            100% {
                transform: translate(-50%, -50%) scale(4);
                opacity: 0;
            }
        }
        
        .role-card.clicked::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: rgba(93, 64, 55, 0.3);
            animation: ripple 0.6s ease-out;
        }
        
        .success-pulse {
            animation: successPulse 2s infinite;
        }
        
        @keyframes successPulse {
            0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); }
            100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
        }
        
        .bg-cafe-pattern {
            background-image: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%235d4037" fill-opacity="0.05"%3E%3Cpath d="M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');
        }
        
        .info-item {
            transition: all 0.3s ease;
        }
        
        .info-item:hover {
            transform: translateX(5px);
        }
    </style>
</head>
<body class="bg-cafe-gradient min-h-screen flex items-center justify-center p-4 bg-cafe-pattern">
    <!-- Floating Coffee Elements -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
        <div class="absolute top-1/4 left-10 text-cafe-accent/15 floating-coffee">
            <i class="fas fa-coffee text-5xl"></i>
        </div>
        <div class="absolute top-1/3 right-10 text-cafe-accent/15 floating-coffee" style="animation-delay: -2s;">
            <i class="fas fa-mug-hot text-4xl"></i>
        </div>
        <div class="absolute bottom-1/4 right-1/4 text-cafe-accent/10 floating-coffee" style="animation-delay: -3s;">
            <i class="fas fa-cookie-bite text-3xl"></i>
        </div>
    </div>
    
    <!-- Main Container -->
    <div class="w-full max-w-5xl relative z-10 fade-in">
        <!-- Card -->
        <div class="cafe-card rounded-2xl overflow-hidden grid md:grid-cols-2 gap-0">
            <!-- Left Panel - Info -->
            <div class="cafe-left-panel p-8 md:p-10 text-white relative slide-in-left">
                <div class="relative z-10">
                    <!-- Logo & Title -->
                    <div class="text-center mb-8">
                        <div class="inline-block p-4 bg-white/10 rounded-full mb-4 pulse-soft">
                            <i class="fas fa-mug-hot text-5xl"></i>
                        </div>
                        <h1 class="text-4xl text-cafe-title mb-2">Cafe Management</h1>
                        <p class="text-cafe-gold/80 text-sm">Sistem Manajemen Cafe Modern</p>
                    </div>
                    
                    <!-- Features -->
                    <div class="space-y-4 mb-8">
                        <div class="info-item flex items-start">
                            <div class="bg-white/10 p-3 rounded-lg mr-4">
                                <i class="fas fa-shield-alt text-xl"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold mb-1">Keamanan Terjamin</h3>
                                <p class="text-sm text-cafe-gold/70">Password terenkripsi dengan teknologi hashing</p>
                            </div>
                        </div>
                        
                        <div class="info-item flex items-start">
                            <div class="bg-white/10 p-3 rounded-lg mr-4">
                                <i class="fas fa-users text-xl"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold mb-1">Multi Role Access</h3>
                                <p class="text-sm text-cafe-gold/70">Admin, Seller, dan Customer dalam satu sistem</p>
                            </div>
                        </div>
                        
                        <div class="info-item flex items-start">
                            <div class="bg-white/10 p-3 rounded-lg mr-4">
                                <i class="fas fa-chart-line text-xl"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold mb-1">Dashboard Lengkap</h3>
                                <p class="text-sm text-cafe-gold/70">Monitoring penjualan dan inventory real-time</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quote -->
                    <div class="bg-white/5 border-l-4 border-cafe-gold p-4 rounded-r-lg">
                        <p class="text-sm italic text-cafe-gold/90">
                            <i class="fas fa-quote-left mr-2"></i>
                            Kelola cafe Anda dengan mudah dan efisien menggunakan sistem terintegrasi kami
                            <i class="fas fa-quote-right ml-2"></i>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Right Panel - Form -->
            <div class="p-8 md:p-10 slide-in-right">
                <h2 class="text-2xl font-bold text-cafe-dark mb-2 text-cafe-title">Buat Akun Baru</h2>
                <p class="text-cafe-mocha text-sm mb-6">Bergabunglah dengan kami sekarang</p>
                
                <!-- Success Message -->
                <?php if ($success): ?>
                <div class="mb-6 bg-green-50/80 border-l-4 border-green-500 rounded-lg p-4 success-pulse">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-green-500 text-xl mr-3"></i>
                        <div>
                            <p class="text-green-700 font-semibold"><?php echo $success; ?></p>
                            <a href="login.php" class="text-sm text-green-600 hover:text-green-800 mt-1 block font-medium">
                                <i class="fas fa-arrow-right mr-1"></i>Login sekarang
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                <div class="mb-6 bg-red-50/80 border-l-4 border-red-500 rounded-lg p-4">
                    <div class="flex items-start">
                        <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3 mt-0.5"></i>
                        <div class="flex-1">
                            <p class="text-red-700 font-semibold mb-2">Perhatian:</p>
                            <ul class="text-red-600 text-sm space-y-1">
                                <?php foreach ($errors as $error): ?>
                                <li><i class="fas fa-circle text-xs mr-2"></i><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Form -->
                <form method="POST" class="space-y-4">
                    <!-- Role Selection with Big Badges -->
                    <div>
                        <label class="block text-sm font-semibold text-cafe-dark mb-3">
                            <i class="fas fa-user-tag mr-2 text-cafe-mocha"></i>
                            Pilih Tipe Akun
                        </label>
                        
                        <input type="hidden" name="user_role" id="selectedRole" value="<?php echo $selected_role; ?>">
                        
                        <div class="grid grid-cols-3 gap-3">
                            <!-- Admin Badge -->
                            <div class="role-card <?php echo $selected_role === 'admin' ? 'active' : ''; ?> rounded-xl p-4 text-center" onclick="selectRole('admin', this)">
                                <div class="role-icon text-3xl mb-2">
                                    <i class="fas fa-crown"></i>
                                </div>
                                <div class="role-text text-xs font-semibold">ADMIN</div>
                            </div>
                            
                            <!-- Seller Badge -->
                            <div class="role-card <?php echo $selected_role === 'seller' ? 'active' : ''; ?> rounded-xl p-4 text-center" onclick="selectRole('seller', this)">
                                <div class="role-icon text-3xl mb-2">
                                    <i class="fas fa-store"></i>
                                </div>
                                <div class="role-text text-xs font-semibold">SELLER</div>
                            </div>
                            
                            <!-- Customer Badge -->
                            <div class="role-card <?php echo $selected_role === 'customer' ? 'active' : ''; ?> rounded-xl p-4 text-center" onclick="selectRole('customer', this)">
                                <div class="role-icon text-3xl mb-2">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="role-text text-xs font-semibold">CUSTOMER</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Username & Full Name - Grid 2 Columns -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-cafe-dark mb-2">
                                <i class="fas fa-at mr-1 text-cafe-mocha"></i>
                                Username
                            </label>
                            <div class="input-wrapper relative">
                                <input 
                                    type="text" 
                                    name="username" 
                                    value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                    placeholder="budi123"
                                    class="input-cafe w-full px-3 py-2.5 text-sm rounded-lg focus:outline-none"
                                    required
                                >
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-semibold text-cafe-dark mb-2">
                                <i class="fas fa-user-circle mr-1 text-cafe-mocha"></i>
                                Nama Lengkap
                            </label>
                            <div class="input-wrapper relative">
                                <input 
                                    type="text" 
                                    name="full_name" 
                                    value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>"
                                    placeholder="Nama lengkap"
                                    class="input-cafe w-full px-3 py-2.5 text-sm rounded-lg focus:outline-none"
                                    required
                                >
                            </div>
                        </div>
                    </div>
                    
                    <!-- Password & Confirm Password - Grid 2 Columns -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-cafe-dark mb-2">
                                <i class="fas fa-key mr-1 text-cafe-mocha"></i>
                                Password
                            </label>
                            <div class="input-wrapper relative">
                                <input 
                                    type="password" 
                                    name="password" 
                                    id="password"
                                    placeholder="Min. 6 karakter"
                                    class="input-cafe w-full pl-3 pr-10 py-2.5 text-sm rounded-lg focus:outline-none"
                                    required
                                    minlength="6"
                                >
                                <button 
                                    type="button" 
                                    class="password-toggle"
                                    onclick="togglePassword('password', 'eyeIcon1')"
                                >
                                    <i class="fas fa-eye text-sm" id="eyeIcon1"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-semibold text-cafe-dark mb-2">
                                <i class="fas fa-redo mr-1 text-cafe-mocha"></i>
                                Konfirmasi
                            </label>
                            <div class="input-wrapper relative">
                                <input 
                                    type="password" 
                                    name="confirm_password" 
                                    id="confirmPassword"
                                    placeholder="Ketik ulang"
                                    class="input-cafe w-full pl-3 pr-10 py-2.5 text-sm rounded-lg focus:outline-none"
                                    required
                                >
                                <button 
                                    type="button" 
                                    class="password-toggle"
                                    onclick="togglePassword('confirmPassword', 'eyeIcon2')"
                                >
                                    <i class="fas fa-eye text-sm" id="eyeIcon2"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Password Match Indicator -->
                    <div id="passwordMatch" class="hidden flex items-center text-xs bg-green-50 border border-green-200 rounded-lg p-2">
                        <i class="fas fa-check-circle text-green-500 mr-2"></i>
                        <span class="text-green-600 font-medium">Password cocok!</span>
                    </div>
                    <div id="passwordMismatch" class="hidden flex items-center text-xs bg-red-50 border border-red-200 rounded-lg p-2">
                        <i class="fas fa-times-circle text-red-500 mr-2"></i>
                        <span class="text-red-600 font-medium">Password tidak cocok!</span>
                    </div>
                    
                    <!-- Phone -->
                    <div>
                        <label class="block text-xs font-semibold text-cafe-dark mb-2">
                            <i class="fas fa-phone mr-1 text-cafe-mocha"></i>
                            Nomor Telepon <span class="text-gray-400">(Opsional)</span>
                        </label>
                        <div class="input-wrapper relative">
                            <input 
                                type="tel" 
                                name="phone" 
                                value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                                placeholder="08xxxxxxxxxx"
                                class="input-cafe w-full px-3 py-2.5 text-sm rounded-lg focus:outline-none"
                            >
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="pt-2">
                        <button 
                            type="submit" 
                            class="btn-cafe w-full py-3 px-4 rounded-lg text-white font-semibold"
                        >
                            <i class="fas fa-user-plus mr-2"></i>
                            Daftar Sekarang
                        </button>
                    </div>
                    
                    <!-- Login Link -->
                    <div class="text-center pt-4 border-t border-cafe-gold/20">
                        <p class="text-cafe-mocha text-sm">
                            Sudah punya akun?
                            <a href="login.php" class="text-cafe-dark hover:text-cafe-brown font-semibold ml-1 transition-colors duration-300">
                                Login disini
                            </a>
                        </p>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="text-center mt-6">
            <p class="text-cafe-mocha/70 text-sm">
                <i class="fas fa-coffee mr-1"></i>
                Cafe Management System © <?php echo date('Y'); ?>
            </p>
        </div>
    </div>

    <script>
        // Select role function with ripple animation
        function selectRole(role, element) {
            // Update hidden input
            document.getElementById('selectedRole').value = role;
            
            // Add clicked class for ripple effect
            element.classList.add('clicked');
            
            // Remove clicked class after animation
            setTimeout(() => {
                element.classList.remove('clicked');
            }, 600);
            
            // Remove active class from all cards
            document.querySelectorAll('.role-card').forEach(card => {
                card.classList.remove('active');
            });
            
            // Add active class to selected card
            element.classList.add('active');
        }
        
        // Toggle password with animation
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Password validation
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirmPassword');
            const matchElement = document.getElementById('passwordMatch');
            const mismatchElement = document.getElementById('passwordMismatch');
            
            function validatePasswords() {
                if (password.value && confirmPassword.value) {
                    if (password.value === confirmPassword.value) {
                        confirmPassword.style.borderColor = '#66BB6A';
                        confirmPassword.style.boxShadow = '0 0 0 3px rgba(102, 187, 106, 0.1)';
                        matchElement.classList.remove('hidden');
                        mismatchElement.classList.add('hidden');
                    } else {
                        confirmPassword.style.borderColor = '#f87171';
                        confirmPassword.style.boxShadow = '0 0 0 3px rgba(248, 113, 113, 0.1)';
                        matchElement.classList.add('hidden');
                        mismatchElement.classList.remove('hidden');
                    }
                } else {
                    confirmPassword.style.borderColor = '#D7CCC8';
                    confirmPassword.style.boxShadow = 'none';
                    matchElement.classList.add('hidden');
                    mismatchElement.classList.add('hidden');
                }
            }
            
            password.addEventListener('input', validatePasswords);
            confirmPassword.addEventListener('input', validatePasswords);
            
            // Add focus effect to input wrappers
            const inputs = document.querySelectorAll('.input-cafe');
            inputs.forEach(input => {
                const wrapper = input.closest('.input-wrapper');
                
                input.addEventListener('focus', function() {
                    if (wrapper) {
                        wrapper.classList.add('focused');
                    }
                });
                
                input.addEventListener('blur', function() {
                    if (wrapper) {
                        wrapper.classList.remove('focused');
                    }
                });
            });
        });
    </script>
</body>
</html>