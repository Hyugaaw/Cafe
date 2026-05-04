<?php
session_start();
require '../koneksi.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['nama'] ?? 'Pengguna');
$user_role = $_SESSION['role'] ?? '';

// Handle search/filter
$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');

// Build dynamic query safely
$sql = "SELECT m.item_id, m.item_name, m.category, m.description, m.price, m.is_available, u.user_id as seller_id, u.full_name as seller_name
        FROM menu_items m
        LEFT JOIN users u ON m.created_by = u.user_id
        WHERE m.is_available = 1";
$params = [];
$types = '';
if ($search !== '') {
    $sql .= " AND (m.item_name LIKE ? OR m.description LIKE ? OR m.category LIKE ? )";
    $like = '%' . $search . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= 'sss';
}
if ($category !== '') {
    $sql .= " AND m.category = ?";
    $params[] = $category;
    $types .= 's';
}
$sql .= " ORDER BY m.created_at DESC LIMIT 12";

$items = [];
if ($stmt = mysqli_prepare($koneksi, $sql)) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $items[] = $row;
    }
}

// Recent orders for this user (last 5)
$recent_orders = [];
$q_orders = "SELECT transaction_id, transaction_date, total_amount, status FROM transactions WHERE customer_id = ? ORDER BY transaction_date DESC LIMIT 5";
if ($s2 = mysqli_prepare($koneksi, $q_orders)) {
    mysqli_stmt_bind_param($s2, 'i', $user_id);
    mysqli_stmt_execute($s2);
    $r2 = mysqli_stmt_get_result($s2);
    while ($r = mysqli_fetch_assoc($r2)) $recent_orders[] = $r;
}

// Get categories for filter
$categories = [];
$q_cat = "SELECT DISTINCT category FROM menu_items WHERE is_available = 1 AND category IS NOT NULL ORDER BY category";
if ($res_cat = mysqli_query($koneksi, $q_cat)) {
    while ($row_cat = mysqli_fetch_assoc($res_cat)) {
        $categories[] = $row_cat['category'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jelajahi Menu - Pelanggan | Cafe</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            --coffee: #8B4513;
            --coffee-dark: #654321;
            --coffee-light: #D2691E;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f1e8 0%, #e8dcc8 50%, #f0e6d2 100%);
            color: var(--coffee-dark);
            min-height: 100vh;
        }

        .heading-font {
            font-family: 'Playfair Display', serif;
        }

        /* ===== NAVBAR ===== */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(139, 69, 19, 0.12);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
            cursor: pointer;
            text-decoration: none;
            color: var(--coffee);
        }

        .nav-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, #8B4513 0%, #D2691E 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            box-shadow: 0 4px 15px rgba(139, 69, 19, 0.25);
        }

        .nav-brand-text h1 {
            font-size: 1.3rem;
            font-weight: 700;
            margin: 0;
            font-family: 'Playfair Display', serif;
            color: var(--coffee);
        }

        .nav-brand-text p {
            font-size: 0.75rem;
            color: #999;
            margin: 0;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-links a, .nav-links span {
            padding: 0.6rem 1rem;
            text-decoration: none;
            color: var(--coffee-dark);
            font-size: 0.95rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .nav-links a:hover {
            background: linear-gradient(135deg, rgba(139, 69, 19, 0.1), rgba(210, 105, 30, 0.05));
            color: var(--coffee);
        }

        .nav-links .cta-btn {
            background: linear-gradient(135deg, #8B4513, #D2691E);
            color: white;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(139, 69, 19, 0.3);
        }

        .nav-links .cta-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(139, 69, 19, 0.4);
        }

        .user-greeting {
            color: var(--coffee-dark);
            font-size: 0.9rem;
            font-weight: 600;
        }

        /* ===== MAIN CONTAINER ===== */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* ===== HERO SECTION ===== */
        .hero {
            margin-bottom: 3rem;
            animation: fadeInDown 0.6s ease;
        }

        .hero-content {
            background: linear-gradient(135deg, rgba(139, 69, 19, 0.08) 0%, rgba(210, 105, 30, 0.04) 100%);
            padding: 3rem;
            border-radius: 20px;
            border: 1px solid rgba(139, 69, 19, 0.1);
            margin-bottom: 2rem;
        }

        .hero-content h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: var(--coffee);
            font-weight: 700;
        }

        .hero-content p {
            color: var(--coffee-dark);
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
            opacity: 0.85;
        }

        /* ===== SEARCH & FILTER ===== */
        .search-filter {
            display: grid;
            grid-template-columns: 2fr 1fr 0.8fr;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .search-filter input,
        .search-filter select,
        .search-filter button {
            padding: 0.95rem 1.2rem;
            border-radius: 12px;
            border: 2px solid rgba(139, 69, 19, 0.2);
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: white;
            color: var(--coffee-dark);
        }

        .search-filter input::placeholder {
            color: #999;
        }

        .search-filter input:focus,
        .search-filter select:focus {
            outline: none;
            border-color: var(--coffee);
            box-shadow: 0 0 0 4px rgba(139, 69, 19, 0.1);
            background: white;
        }

        .search-filter button {
            background: linear-gradient(135deg, #8B4513, #D2691E);
            color: white;
            border: none;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(139, 69, 19, 0.25);
            transition: all 0.3s ease;
        }

        .search-filter button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(139, 69, 19, 0.35);
        }

        /* ===== MAIN CONTENT GRID ===== */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        /* ===== MENU GRID ===== */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 1.5rem;
            animation: fadeInUp 0.6s ease 0.2s backwards;
        }

        .menu-item {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(139, 69, 19, 0.08);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(139, 69, 19, 0.05);
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .menu-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #8B4513, #D2691E, #CD853F);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .menu-item:hover::before {
            opacity: 1;
        }

        .menu-item:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(139, 69, 19, 0.15);
        }

        .item-header {
            padding: 1.2rem;
            background: linear-gradient(135deg, #fefce8 0%, #fffaf0 100%);
            border-bottom: 1px solid rgba(139, 69, 19, 0.08);
        }

        .item-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--coffee);
            margin-bottom: 0.4rem;
            font-family: 'Playfair Display', serif;
        }

        .item-seller {
            font-size: 0.8rem;
            color: #888;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .item-seller i {
            color: var(--coffee-light);
        }

        .item-description {
            font-size: 0.85rem;
            color: #666;
            line-height: 1.4;
            margin-bottom: 0.8rem;
        }

        .item-price {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--coffee);
            font-family: 'Playfair Display', serif;
        }

        .item-body {
            padding: 1.2rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .item-footer {
            padding: 1rem 1.2rem;
            background: white;
            border-top: 1px solid rgba(139, 69, 19, 0.05);
            display: flex;
            gap: 0.6rem;
        }

        .btn-order {
            flex: 1;
            padding: 0.8rem 1rem;
            background: linear-gradient(135deg, #8B4513, #D2691E);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
        }

        .btn-order:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(139, 69, 19, 0.3);
        }

        .btn-detail {
            flex: 1;
            padding: 0.8rem 1rem;
            background: white;
            color: var(--coffee);
            border: 2px solid var(--coffee);
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
        }

        .btn-detail:hover {
            background: linear-gradient(135deg, rgba(139, 69, 19, 0.1), rgba(210, 105, 30, 0.05));
            color: var(--coffee);
        }

        .badge-unavailable {
            padding: 0.6rem 1rem;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
        }

        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem 2rem;
            background: linear-gradient(135deg, rgba(139, 69, 19, 0.05), rgba(210, 105, 30, 0.02));
            border-radius: 16px;
            border: 2px dashed rgba(139, 69, 19, 0.2);
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--coffee-light);
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-state p {
            color: var(--coffee-dark);
            font-size: 1.1rem;
            font-weight: 500;
            opacity: 0.8;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            animation: fadeInRight 0.6s ease 0.3s backwards;
        }

        .sidebar-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(139, 69, 19, 0.08);
            border: 1px solid rgba(139, 69, 19, 0.05);
            margin-bottom: 1.5rem;
        }

        .sidebar-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            color: var(--coffee);
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .sidebar-card h3 i {
            color: var(--coffee-light);
        }

        .recent-order-item {
            padding: 1rem;
            background: linear-gradient(135deg, #fefce8 0%, #fffaf0 100%);
            border-radius: 10px;
            margin-bottom: 0.8rem;
            border-left: 4px solid var(--coffee-light);
            transition: all 0.3s ease;
        }

        .recent-order-item:hover {
            transform: translateX(4px);
            box-shadow: 0 4px 12px rgba(139, 69, 19, 0.1);
        }

        .order-id {
            font-weight: 700;
            color: var(--coffee);
            font-size: 0.95rem;
            font-family: 'Playfair Display', serif;
            margin-bottom: 0.3rem;
        }

        .order-date {
            font-size: 0.8rem;
            color: #888;
            margin-bottom: 0.4rem;
        }

        .order-amount {
            font-size: 1rem;
            font-weight: 600;
            color: var(--coffee);
        }

        .empty-orders {
            text-align: center;
            padding: 2rem 1rem;
            color: #888;
            font-style: italic;
        }

        .sidebar-btn {
            width: 100%;
            padding: 0.9rem;
            background: linear-gradient(135deg, #8B4513, #D2691E);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            margin-top: 0.8rem;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }

        .sidebar-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(139, 69, 19, 0.3);
        }

        .info-text {
            font-size: 0.9rem;
            color: #666;
            line-height: 1.6;
        }

        /* ===== ANIMATIONS ===== */
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .hero-content h2 {
                font-size: 2rem;
            }

            .menu-grid {
                grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }

            .container {
                padding: 1rem;
            }

            .hero-content {
                padding: 2rem;
            }

            .hero-content h2 {
                font-size: 1.8rem;
            }

            .search-filter {
                grid-template-columns: 1fr;
            }

            .menu-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }

            .item-footer {
                flex-direction: column;
            }

            .btn-order, .btn-detail {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .nav-brand-text h1 {
                font-size: 1.1rem;
            }

            .hero-content h2 {
                font-size: 1.5rem;
            }

            .menu-grid {
                grid-template-columns: 1fr;
            }

            .nav-links a, .nav-links span {
                padding: 0.5rem 0.8rem;
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">
                <div class="nav-brand-text">
                    <h1 class="heading-font">Cafe</h1>
                    <p>Jelajahi Menu Favorit</p>
                </div>
            </a>

            <div class="nav-links">
                <span class="user-greeting">
                    <i class="fas fa-user-circle" style="margin-right: 0.4rem; color: var(--coffee);"></i>
                    <?php echo $user_name; ?>
                </span>
                
                <?php if ($user_role === 'seller'): ?>
                    <a href="../seller/dashboard.php" title="Dashboard Penjual">
                        <i class="fas fa-chart-line" style="margin-right: 0.3rem;"></i>
                        Seller
                    </a>
                <?php endif; ?>
                
                <?php if ($user_role === 'admin'): ?>
                    <a href="../admin/dashboard.php" title="Panel Admin">
                        <i class="fas fa-cog" style="margin-right: 0.3rem;"></i>
                        Admin
                    </a>
                <?php endif; ?>
                
                <a href="index.php" class="cta-btn" title="Beranda - Halaman Aktif">
                    <i class="fas fa-home" style="margin-right: 0.3rem;"></i>
                    Beranda
                </a>

                <a href="menu.php" title="Lihat Menu Lengkap">
                    <i class="fas fa-book" style="margin-right: 0.3rem;"></i>
                    Menu
                </a>

                <a href="pesanan.php" title="Lihat Pesanan Saya">
                    <i class="fas fa-shopping-cart" style="margin-right: 0.3rem;"></i>
                    Pesanan Saya
                </a>
                
                <a href="../auth/logout.php" title="Keluar">
                    <i class="fas fa-sign-out-alt" style="margin-right: 0.3rem;"></i>
                    Keluar
                </a>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <div class="container">
        <!-- HERO SECTION -->
        <div class="hero">
            <div class="hero-content">
                <h2 class="heading-font">Temukan Rasa Favoritmu</h2>
                <p>Jelajahi menu eksklusif dari penjual terbaik kami dan nikmati pengalaman berbelanja yang menyenangkan</p>
            </div>

            <!-- SEARCH & FILTER -->
            <form method="get" class="search-filter">
                <input type="search" name="q" placeholder="Cari kopi, minuman, makanan..." value="<?php echo htmlspecialchars($search); ?>">
                
                <select name="category">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($cat === $category) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <button type="submit">
                    <i class="fas fa-search" style="margin-right: 0.3rem;"></i>
                    Cari
                </button>
            </form>
        </div>

        <!-- CONTENT GRID -->
        <div class="content-grid">
            <!-- MAIN MENU SECTION -->
            <section>
                <div class="menu-grid">
                    <?php if (count($items) === 0): ?>
                        <div class="empty-state">
                            <i class="fas fa-search"></i>
                            <p>Tidak ada menu tersedia untuk filter ini. Coba cari kata kunci lain!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($items as $it): ?>
                            <div class="menu-item">
                                <div class="item-header">
                                    <div class="item-name"><?php echo htmlspecialchars($it['item_name']); ?></div>
                                    <div class="item-seller">
                                        <i class="fas fa-store-alt"></i>
                                        <?php echo htmlspecialchars($it['seller_name'] ?? 'Penjual'); ?>
                                    </div>
                                </div>

                                <div class="item-body">
                                    <p class="item-description"><?php echo htmlspecialchars(mb_strimwidth($it['description'], 0, 100, '...')); ?></p>
                                    <div class="item-price">Rp <?php echo number_format($it['price'], 0, ',', '.'); ?></div>
                                </div>

                                <div class="item-footer">
                                    <?php if ($it['is_available']): ?>
                                        <a class="btn-order" href="pesanan.php?action=add&item_id=<?php echo (int)$it['item_id']; ?>">
                                            <i class="fas fa-plus-circle"></i>
                                            Pesan
                                        </a>
                                        <a class="btn-detail" href="menu.php?item=<?php echo (int)$it['item_id']; ?>">
                                            <i class="fas fa-info-circle"></i>
                                            Detail
                                        </a>
                                    <?php else: ?>
                                        <div class="badge-unavailable">
                                            <i class="fas fa-times-circle"></i>
                                            Habis
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- SIDEBAR -->
            <aside class="sidebar">
                <!-- RECENT ORDERS CARD -->
                <div class="sidebar-card">
                    <h3>
                        <i class="fas fa-history"></i>
                        Pesanan Terbaru
                    </h3>

                    <?php if (count($recent_orders) === 0): ?>
                        <div class="empty-orders">
                            <i class="fas fa-inbox" style="display: block; font-size: 2rem; margin-bottom: 0.5rem; opacity: 0.4;"></i>
                            Belum ada pesanan
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_orders as $r): ?>
                            <div class="recent-order-item">
                                <div class="order-id">#<?php echo (int)$r['transaction_id']; ?></div>
                                <div class="order-date">
                                    <i class="fas fa-clock" style="margin-right: 0.3rem;"></i>
                                    <?php echo date('d M H:i', strtotime($r['transaction_date'])); ?>
                                </div>
                                <div class="order-amount">Rp <?php echo number_format($r['total_amount'], 0, ',', '.'); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <a href="pesanan.php" class="sidebar-btn">
                        <i class="fas fa-list" style="margin-right: 0.3rem;"></i>
                        Lihat Semua
                    </a>
                </div>

                <!-- ACCOUNT INFO CARD -->
                <div class="sidebar-card">
                    <h3>
                        <i class="fas fa-user"></i>
                        Akun Saya
                    </h3>

                    <div class="info-text">
                        <p style="margin-bottom: 1rem;">
                            <strong>Role:</strong>
                            <span style="display: block; color: var(--coffee); font-weight: 600; margin-top: 0.3rem;">
                                <i class="fas fa-badge" style="margin-right: 0.3rem;"></i>
                                <?php 
                                    $role_label = match($user_role) {
                                        'seller' => 'Penjual',
                                        'admin' => 'Administrator',
                                        default => 'Pembeli'
                                    };
                                    echo $role_label;
                                ?>
                            </span>
                        </p>

                        <?php if ($user_role === 'seller'): ?>
                            <a href="../seller/dashboard.php" class="sidebar-btn">
                                <i class="fas fa-tachometer-alt" style="margin-right: 0.3rem;"></i>
                                Dashboard Penjual
                            </a>
                        <?php endif; ?>

                        <?php if ($user_role === 'admin'): ?>
                            <a href="../admin/dashboard.php" class="sidebar-btn">
                                <i class="fas fa-lock" style="margin-right: 0.3rem;"></i>
                                Panel Admin
                            </a>
                        <?php endif; ?>
                    </div>
                </div>


            </aside>
        </div>
    </div>

    <script>
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Add animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.menu-item').forEach(item => {
            item.style.opacity = '0';
            item.style.transform = 'translateY(20px)';
            item.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(item);
        });
    </script>
</body>
</html>