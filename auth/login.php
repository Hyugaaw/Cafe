<?php
session_start();
require '../koneksi.php';

$error = '';

// ===========================================
// FUNGSI LOG AKTIVITAS (disalin dari dashboard.php)
// ===========================================
function logActivity($user_id, $action, $description = '', $meta = []) {
    global $koneksi;
    
    // Jangan catat aktivitas jika user belum login (user_id = 0)
    if ($user_id == 0) {
        return true;
    }
    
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
// PROSES LOGIN
// ===========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = $_POST['password'];
    
    $query = "SELECT * FROM users WHERE username = '$username' AND is_active = 1";
    $result = mysqli_query($koneksi, $query);
    
    if ($user = mysqli_fetch_assoc($result)) {
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama'] = $user['full_name'];
            $_SESSION['role'] = $user['user_role'];
            $_SESSION['phone'] = $user['phone'];
            
            // ===========================================
            // CATAT LOG LOGIN BERHASIL
            // ===========================================
            logActivity(
                $user['user_id'], 
                'Login ke Sistem', 
                'Pengguna berhasil login ke sistem Cafe Management',
                [
                    'ip' => $_SERVER['REMOTE_ADDR'],
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                    'username' => $username,
                    'role' => $user['user_role']
                ]
            );
            
            // ===========================================
            // CATAT LOG AKSES DASHBOARD BERDASARKAN ROLE
            // ===========================================
            // Log tambahan untuk menandai akses halaman pertama setelah login
            logActivity(
                $user['user_id'], 
                'Akses Halaman Awal', 
                'Mengakses halaman utama setelah login',
                [
                    'target_page' => $user['user_role'] . '_dashboard',
                    'role' => $user['user_role']
                ]
            );
            
            // Redirect berdasarkan role
            switch ($user['user_role']) {
                case 'admin':
                    header('Location: ../admin/dashboard.php');
                    break;
                case 'seller':
                    header('Location: ../seller/dashboard.php');
                    break;
                case 'customer':
                    header('Location: ../customers/index.php');
                    break;
                default:
                    header('Location: ../index.php');
            }
            exit();
        }
    }
    
    // ===========================================
    // CATAT LOG PERCOBAAN LOGIN GAGAL
    // ===========================================
    // Cari user berdasarkan username saja (untuk log gagal)
    $query_failed = "SELECT user_id FROM users WHERE username = '$username'";
    $result_failed = mysqli_query($koneksi, $query_failed);
    $failed_user = mysqli_fetch_assoc($result_failed);
    
    if ($failed_user) {
        // Jika username ditemukan tapi password salah
        logActivity(
            $failed_user['user_id'], 
            'Percobaan Login Gagal', 
            'Password salah untuk username: ' . $username,
            [
                'ip' => $_SERVER['REMOTE_ADDR'],
                'reason' => 'password_mismatch',
                'username' => $username
            ]
        );
    } else {
        // Jika username tidak ditemukan
        // Catat dengan user_id = 0 atau null untuk login yang tidak diketahui
        logActivity(
            0, 
            'Percobaan Login Gagal', 
            'Username tidak ditemukan: ' . $username,
            [
                'ip' => $_SERVER['REMOTE_ADDR'],
                'reason' => 'username_not_found',
                'username' => $username
            ]
        );
    }
    
    $error = 'Username atau password salah!';
}

// ===========================================
// CATAT LOG AKSES HALAMAN LOGIN (jika belum login)
// ===========================================
if (!isset($_SESSION['user_id'])) {
    logActivity(
        0, 
        'Akses Halaman Login', 
        'Pengguna mengakses halaman login',
        [
            'ip' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]
    );
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Cafe Management</title>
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
                    animation: {
                        'fade-in': 'fadeIn 0.5s ease-in-out',
                        'slide-up': 'slideUp 0.6s ease-out',
                        'pulse-soft': 'pulseSoft 2s ease-in-out infinite',
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' },
                        },
                        slideUp: {
                            '0%': { transform: 'translateY(10px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' },
                        },
                        pulseSoft: {
                            '0%, 100%': { opacity: '1' },
                            '50%': { opacity: '0.8' },
                        },
                    },
                    backgroundImage: {
                        'cafe-pattern': "url('data:image/svg+xml,%3Csvg width=\"60\" height=\"60\" viewBox=\"0 0 60 60\" xmlns=\"http://www.w3.org/2000/svg\"%3E%3Cg fill=\"none\" fill-rule=\"evenodd\"%3E%3Cg fill=\"%235d4037\" fill-opacity=\"0.05\"%3E%3Cpath d=\"M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')",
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
        
        .cafe-header {
            background: linear-gradient(135deg, #5D4037 0%, #3E2723 100%);
            position: relative;
            overflow: hidden;
        }
        
        .cafe-header::before {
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
        }
        
        .input-cafe:focus {
            border-color: #8D6E63;
            box-shadow: 0 0 0 3px rgba(141, 110, 99, 0.1);
            background: white;
        }
        
        .password-container {
            position: relative;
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
            transition: color 0.3s ease;
        }
        
        .password-toggle:hover {
            color: #5D4037;
        }
        
        .role-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .role-admin {
            background: linear-gradient(135deg, #5D4037, #3E2723);
            color: white;
        }
        
        .role-seller {
            background: linear-gradient(135deg, #8D6E63, #5D4037);
            color: white;
        }
        
        .role-customer {
            background: linear-gradient(135deg, #D7CCC8, #BCAAA4);
            color: #3E2723;
        }
        
        .floating-coffee {
            animation: floatCoffee 6s ease-in-out infinite;
        }
        
        @keyframes floatCoffee {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(3deg); }
            66% { transform: translateY(-10px) rotate(-3deg); }
        }
        
        .pulse-soft {
            animation: pulseSoft 3s ease-in-out infinite;
        }
        
        @keyframes pulseSoft {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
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
    </style>
</head>
<body class="bg-cafe-gradient min-h-screen flex items-center justify-center p-4 bg-cafe-pattern">
    <!-- Floating Coffee Elements -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
        <div class="absolute top-1/4 left-10 text-cafe-accent/20 floating-coffee">
            <i class="fas fa-coffee text-6xl"></i>
        </div>
        <div class="absolute top-1/3 right-10 text-cafe-accent/15 floating-coffee" style="animation-delay: -2s;">
            <i class="fas fa-mug-hot text-5xl"></i>
        </div>
        <div class="absolute bottom-1/4 left-1/4 text-cafe-accent/10 floating-coffee" style="animation-delay: -4s;">
            <i class="fas fa-bean text-4xl"></i>
        </div>
    </div>
    
    <div class="w-full max-w-md relative z-10 animate-fade-in">
        <div class="cafe-card rounded-2xl overflow-hidden mb-6 animate-slide-up">
            <div class="cafe-header p-8 text-center text-white">
                <div class="inline-block p-4 bg-white/10 rounded-full mb-4 pulse-soft">
                    <i class="fas fa-mug-hot text-4xl"></i>
                </div>
                <h1 class="text-3xl text-cafe-title mb-2"> Cafe</h1>
                <p class="text-cafe-gold/80">Management System</p>
            </div>
            
            <div class="p-8">
                <?php if ($error): ?>
                <div class="mb-6 bg-red-50/80 border-l-4 border-red-400 p-4 rounded-lg animate-slide-up">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle text-red-500 mr-3 text-lg"></i>
                        <div>
                            <p class="text-red-700 font-medium">Login Gagal</p>
                            <p class="text-red-600 text-sm mt-1"><?php echo $error; ?></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Info Selamat Datang -->
                <div class="mb-6 bg-cafe-cream/50 border border-cafe-gold/30 rounded-lg p-4 animate-slide-up" style="animation-delay: 0.1s;">
                    <div class="flex items-center justify-center">
                        <i class="fas fa-hand-wave text-cafe-mocha mr-3 text-lg"></i>
                        <p class="text-cafe-dark font-semibold text-base">Selamat Datang Di Halaman Login</p>
                    </div>
                </div>
                
                <form method="POST" class="space-y-6">
                    <div class="animate-slide-up" style="animation-delay: 0.2s;">
                        <label class="block text-sm font-medium text-cafe-dark mb-2">
                            <i class="fas fa-user mr-2 text-cafe-mocha"></i>
                            Username
                        </label>
                        <div class="relative">
                            <input 
                                type="text" 
                                name="username" 
                                required 
                                placeholder="contoh: prabowo"
                                value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                class="input-cafe w-full px-4 py-3 pl-10 rounded-lg focus:outline-none transition-all duration-300"
                            >
                            <i class="fas fa-user absolute left-3 top-1/2 transform -translate-y-1/2 text-cafe-accent/60"></i>
                        </div>
                    </div>
                    
                    <div class="animate-slide-up" style="animation-delay: 0.3s;">
                        <label class="block text-sm font-medium text-cafe-dark mb-2">
                            <i class="fas fa-key mr-2 text-cafe-mocha"></i>
                            Password
                        </label>
                        <div class="password-container">
                            <input 
                                type="password" 
                                name="password" 
                                id="password"
                                required 
                                placeholder="••••••••"
                                class="input-cafe w-full px-4 py-3 pl-10 rounded-lg focus:outline-none transition-all duration-300"
                            >
                            <i class="fas fa-lock absolute left-3 top-1/2 transform -translate-y-1/2 text-cafe-accent/60"></i>
                            <button type="button" id="togglePassword" class="password-toggle">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-cafe w-full py-3.5 px-4 rounded-lg text-white font-semibold text-lg animate-slide-up" style="animation-delay: 0.4s;">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Masuk ke Sistem
                    </button>
                    
                    <div class="text-center pt-6 border-t border-cafe-gold/20 animate-slide-up" style="animation-delay: 0.5s;">
                        <p class="text-cafe-mocha text-sm">
                            <i class="fas fa-question-circle mr-1"></i>
                            Belum memiliki akun?
                            <a href="register.php" class="text-cafe-dark hover:text-cafe-brown font-semibold ml-1 transition-colors duration-300">
                                Klik disini
                            </a>
                        </p>
                        <p class="text-cafe-accent/70 text-xs mt-2">
                            <i class="fas fa-shield-alt mr-1"></i>
                            Sistem aman dengan password hashing
                        </p>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- System Info -->
        <div class="text-center">
            <p class="text-cafe-mocha/70 text-sm">
                <i class="fas fa-coffee-beans mr-1"></i>
                Cafe Management System ©
            </p>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const eyeIcon = togglePassword.querySelector('i');
            
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Toggle eye icon
                if (type === 'text') {
                    eyeIcon.classList.remove('fa-eye');
                    eyeIcon.classList.add('fa-eye-slash');
                    togglePassword.style.color = '#5D4037';
                } else {
                    eyeIcon.classList.remove('fa-eye-slash');
                    eyeIcon.classList.add('fa-eye');
                    togglePassword.style.color = '#8D6E63';
                }
            });
            
            // Add focus effects to inputs
            const inputs = document.querySelectorAll('input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('ring-2', 'ring-cafe-accent/20');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('ring-2', 'ring-cafe-accent/20');
                });
            });
            
            // Auto-hide demo info after 10 seconds
            setTimeout(() => {
                const demoInfo = document.querySelector('.bg-cafe-cream\\/50');
                if (demoInfo) {
                    demoInfo.style.opacity = '0';
                    demoInfo.style.transition = 'opacity 1s ease';
                    setTimeout(() => {
                        demoInfo.style.display = 'none';
                    }, 1000);
                }
            }, 10000);
        });
    </script>
</body>
</html>