<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['user_id'])) {
	header('Location: ../auth/login.php');
	exit();
}

$user_id = (int)$_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['nama'] ?? 'Pengguna');
$user_role = $_SESSION['role'] ?? '';

// Initialize cart in session
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Add item to cart via GET action=add&item_id=..
if (isset($_GET['action']) && $_GET['action'] === 'add' && isset($_GET['item_id'])) {
	$iid = (int)$_GET['item_id'];
	if ($iid > 0) {
		if (!isset($_SESSION['cart'][$iid])) $_SESSION['cart'][$iid] = 0;
		$_SESSION['cart'][$iid]++;
	}
	header('Location: pesanan.php');
	exit();
}

// Remove item
if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['item_id'])) {
	$iid = (int)$_GET['item_id'];
	unset($_SESSION['cart'][$iid]);
	header('Location: pesanan.php');
	exit();
}

// Place order
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
	// Build items list and total
	$cart = $_SESSION['cart'] ?? [];
	if (empty($cart)) {
		$message = 'Keranjang kosong.';
	} else {
		// Fetch prices and seller info for items in cart
		$ids = array_map('intval', array_keys($cart));
		$placeholders = implode(',', array_fill(0, count($ids), '?'));
		$types = str_repeat('i', count($ids));
		$sql = "SELECT item_id, price, created_by FROM menu_items WHERE item_id IN ($placeholders)";
		$stmt = mysqli_prepare($koneksi, $sql);
		if ($stmt) {
			mysqli_stmt_bind_param($stmt, $types, ...$ids);
			mysqli_stmt_execute($stmt);
			$res = mysqli_stmt_get_result($stmt);
			$prices = [];
			$sellers = [];
			while ($r = mysqli_fetch_assoc($res)) {
				$prices[$r['item_id']] = $r['price'];
				$sellers[$r['item_id']] = $r['created_by'];
			}

			// Determine served_by (prefer seller of first item)
			$served_by = null;
			foreach ($ids as $iid) {
				if (!empty($sellers[$iid])) { $served_by = (int)$sellers[$iid]; break; }
			}

			// Calculate total
			$total = 0;
			foreach ($cart as $iid => $qty) {
				$p = $prices[$iid] ?? 0;
				$total += $p * $qty;
			}

			// Insert transaction with optional served_by
			$note = mysqli_real_escape_string($koneksi, $_POST['note'] ?? '');
			if ($served_by !== null) {
				$ins = "INSERT INTO transactions (customer_id, served_by, total_amount, status, transaction_date, notes) VALUES (?, ?, ?, 'pending', NOW(), ?)";
				$st2 = mysqli_prepare($koneksi, $ins);
				if ($st2) {
					mysqli_stmt_bind_param($st2, 'iids', $user_id, $served_by, $total, $note);
					if (mysqli_stmt_execute($st2)) {
						$trans_id = mysqli_insert_id($koneksi);
						$_SESSION['cart'] = [];
						$message = 'Pesanan berhasil dibuat. ID: #'.$trans_id;
					} else {
						$message = 'Gagal membuat pesanan.';
					}
				} else {
					$message = 'Gagal menyiapkan transaksi.';
				}
			} else {
				// No seller found, insert without served_by
				$ins = "INSERT INTO transactions (customer_id, total_amount, status, transaction_date, notes) VALUES (?, ?, 'pending', NOW(), ?)";
				$st2 = mysqli_prepare($koneksi, $ins);
				if ($st2) {
					mysqli_stmt_bind_param($st2, 'ids', $user_id, $total, $note);
					if (mysqli_stmt_execute($st2)) {
						$trans_id = mysqli_insert_id($koneksi);
						$_SESSION['cart'] = [];
						$message = 'Pesanan berhasil dibuat. ID: #'.$trans_id;
					} else {
						$message = 'Gagal membuat pesanan.';
					}
				} else {
					$message = 'Gagal menyiapkan transaksi.';
				}
			}
		} else {
			$message = 'Gagal mengambil data menu.';
		}
	}
}
// Fetch cart items details
$cart_items = [];
if (!empty($_SESSION['cart'])) {
	$ids = array_map('intval', array_keys($_SESSION['cart']));
	$placeholders = implode(',', array_fill(0, count($ids), '?'));
	$types = str_repeat('i', count($ids));
	$sql = "SELECT item_id, item_name, price FROM menu_items WHERE item_id IN ($placeholders)";
	$stmt = mysqli_prepare($koneksi, $sql);
	mysqli_stmt_bind_param($stmt, $types, ...$ids);
	mysqli_stmt_execute($stmt);
	$res = mysqli_stmt_get_result($stmt);
	while ($r = mysqli_fetch_assoc($res)) $cart_items[$r['item_id']] = $r;
}

// Fetch recent transactions
$recent = [];
$q = "SELECT transaction_id, transaction_date, total_amount, status FROM transactions WHERE customer_id = ? ORDER BY transaction_date DESC LIMIT 10";
if ($s = mysqli_prepare($koneksi, $q)) {
	mysqli_stmt_bind_param($s, 'i', $user_id);
	mysqli_stmt_execute($s);
	$r = mysqli_stmt_get_result($s);
	while ($row = mysqli_fetch_assoc($r)) $recent[] = $row;
}
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Pesanan Saya - Cafe</title>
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

		/* ===== CONTAINER ===== */
		.container {
			max-width: 1200px;
			margin: 0 auto;
			padding: 2rem;
		}

		/* ===== PAGE HEADER ===== */
		.page-header {
			margin-bottom: 2rem;
			animation: fadeInDown 0.6s ease;
		}

		.header-title {
			font-family: 'Playfair Display', serif;
			font-size: 2rem;
			color: var(--coffee);
			margin-bottom: 0.5rem;
			font-weight: 700;
			display: flex;
			align-items: center;
			gap: 0.8rem;
		}

		.header-title i {
			color: var(--coffee-light);
		}

		.header-subtitle {
			color: var(--coffee-dark);
			font-size: 1rem;
			opacity: 0.85;
		}

		/* ===== CONTENT GRID ===== */
		.content-grid {
			display: grid;
			grid-template-columns: 1fr 350px;
			gap: 2rem;
			margin-bottom: 2rem;
		}

		/* ===== CARD STYLES ===== */
		.card {
			background: white;
			border-radius: 20px;
			padding: 2rem;
			box-shadow: 0 4px 15px rgba(139, 69, 19, 0.08);
			border: 1px solid rgba(139, 69, 19, 0.05);
			animation: fadeInUp 0.6s ease;
		}

		.card h3 {
			font-family: 'Playfair Display', serif;
			font-size: 1.5rem;
			color: var(--coffee);
			margin-bottom: 1.5rem;
			display: flex;
			align-items: center;
			gap: 0.6rem;
		}

		.card h3 i {
			color: var(--coffee-light);
		}

		/* ===== CART TABLE ===== */
		.cart-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 1.5rem;
		}

		.cart-table thead {
			background: linear-gradient(135deg, rgba(139, 69, 19, 0.08), rgba(210, 105, 30, 0.04));
			border-bottom: 2px solid rgba(139, 69, 19, 0.15);
		}

		.cart-table th {
			padding: 1rem 0.8rem;
			text-align: left;
			font-weight: 600;
			color: var(--coffee);
			font-size: 0.95rem;
		}

		.cart-table td {
			padding: 1.2rem 0.8rem;
			border-bottom: 1px solid rgba(139, 69, 19, 0.08);
			color: var(--coffee-dark);
		}

		.cart-table tbody tr:hover {
			background: linear-gradient(135deg, rgba(139, 69, 19, 0.03), rgba(210, 105, 30, 0.01));
		}

		.cart-table tfoot {
			background: linear-gradient(135deg, rgba(139, 69, 19, 0.08), rgba(210, 105, 30, 0.04));
			border-top: 2px solid rgba(139, 69, 19, 0.15);
			font-weight: 700;
			color: var(--coffee);
		}

		.cart-table tfoot td {
			padding: 1rem 0.8rem;
		}

		.item-name {
			font-weight: 600;
			color: var(--coffee);
			font-size: 1rem;
		}

		.item-price, .item-subtotal {
			color: var(--coffee);
			font-weight: 600;
			font-size: 1rem;
		}

		.item-qty {
			text-align: center;
			min-width: 50px;
			font-weight: 600;
		}

		/* ===== BUTTONS ===== */
		.btn-remove {
			padding: 0.6rem 1rem;
			background: linear-gradient(135deg, #ef4444, #dc2626);
			color: white;
			border: none;
			border-radius: 8px;
			font-weight: 600;
			cursor: pointer;
			font-size: 0.85rem;
			transition: all 0.3s ease;
			text-decoration: none;
			display: inline-flex;
			align-items: center;
			gap: 0.4rem;
		}

		.btn-remove:hover {
			transform: translateY(-2px);
			box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
		}

		.btn-place-order {
			width: 100%;
			padding: 1rem;
			background: linear-gradient(135deg, #8B4513, #D2691E);
			color: white;
			border: none;
			border-radius: 12px;
			font-weight: 700;
			font-size: 1rem;
			cursor: pointer;
			transition: all 0.3s ease;
			box-shadow: 0 4px 15px rgba(139, 69, 19, 0.25);
		}

		.btn-place-order:hover {
			transform: translateY(-2px);
			box-shadow: 0 6px 20px rgba(139, 69, 19, 0.4);
		}

		.btn-place-order:disabled {
			background: #ccc;
			cursor: not-allowed;
			box-shadow: none;
		}

		/* ===== FORMS ===== */
		.form-group {
			margin-bottom: 1.5rem;
		}

		.form-group label {
			display: block;
			margin-bottom: 0.6rem;
			color: var(--coffee-dark);
			font-weight: 600;
			font-size: 0.95rem;
		}

		.form-group textarea {
			width: 100%;
			padding: 1rem;
			border: 2px solid rgba(139, 69, 19, 0.2);
			border-radius: 12px;
			font-family: 'Inter', sans-serif;
			font-size: 0.95rem;
			color: var(--coffee-dark);
			resize: vertical;
			transition: all 0.3s ease;
		}

		.form-group textarea:focus {
			outline: none;
			border-color: var(--coffee);
			box-shadow: 0 0 0 4px rgba(139, 69, 19, 0.1);
		}

		/* ===== EMPTY STATE ===== */
		.empty-state {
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
			margin-bottom: 1.5rem;
			opacity: 0.8;
		}

		.empty-state a {
			display: inline-block;
			padding: 0.8rem 2rem;
			background: linear-gradient(135deg, #8B4513, #D2691E);
			color: white;
			border-radius: 10px;
			text-decoration: none;
			font-weight: 600;
			transition: all 0.3s ease;
		}

		.empty-state a:hover {
			transform: translateY(-2px);
			box-shadow: 0 6px 20px rgba(139, 69, 19, 0.3);
		}

		/* ===== SUCCESS MESSAGE ===== */
		.success-message {
			padding: 1rem 1.5rem;
			background: linear-gradient(135deg, #10b981, #059669);
			color: white;
			border-radius: 12px;
			margin-top: 1rem;
			display: flex;
			align-items: center;
			gap: 0.8rem;
			animation: slideInUp 0.4s ease;
		}

		.success-message i {
			font-size: 1.3rem;
		}

		/* ===== SIDEBAR ===== */
		.sidebar {
			animation: fadeInRight 0.6s ease 0.2s backwards;
		}

		.sidebar-card {
			background: white;
			border-radius: 16px;
			padding: 1.5rem;
			box-shadow: 0 4px 15px rgba(139, 69, 19, 0.08);
			border: 1px solid rgba(139, 69, 19, 0.05);
		}

		.sidebar-card h4 {
			font-family: 'Playfair Display', serif;
			font-size: 1.2rem;
			color: var(--coffee);
			margin-bottom: 1rem;
			display: flex;
			align-items: center;
			gap: 0.5rem;
		}

		.sidebar-card h4 i {
			color: var(--coffee-light);
		}

		.order-summary {
			background: linear-gradient(135deg, #fefce8 0%, #fffaf0 100%);
			padding: 1.5rem;
			border-radius: 12px;
			border: 1px solid rgba(139, 69, 19, 0.1);
			margin-bottom: 1.5rem;
		}

		.summary-row {
			display: flex;
			justify-content: space-between;
			align-items: center;
			padding: 0.8rem 0;
			color: var(--coffee-dark);
			font-size: 0.95rem;
		}

		.summary-row:not(:last-child) {
			border-bottom: 1px solid rgba(139, 69, 19, 0.1);
		}

		.summary-label {
			font-weight: 500;
		}

		.summary-value {
			font-weight: 600;
			color: var(--coffee);
		}

		.summary-total {
			padding-top: 1rem;
			border-top: 2px solid rgba(139, 69, 19, 0.15);
			font-size: 1.1rem;
		}

		/* ===== HISTORY TABLE ===== */
		.history-table {
			width: 100%;
			border-collapse: collapse;
			margin-top: 1rem;
		}

		.history-table thead {
			background: linear-gradient(135deg, rgba(139, 69, 19, 0.08), rgba(210, 105, 30, 0.04));
			border-bottom: 2px solid rgba(139, 69, 19, 0.15);
		}

		.history-table th {
			padding: 1rem 0.8rem;
			text-align: left;
			font-weight: 600;
			color: var(--coffee);
			font-size: 0.95rem;
		}

		.history-table td {
			padding: 1rem 0.8rem;
			border-bottom: 1px solid rgba(139, 69, 19, 0.08);
			color: var(--coffee-dark);
		}

		.history-table tbody tr:hover {
			background: linear-gradient(135deg, rgba(139, 69, 19, 0.03), rgba(210, 105, 30, 0.01));
		}

		.status-badge {
			display: inline-block;
			padding: 0.5rem 1rem;
			border-radius: 20px;
			font-weight: 600;
			font-size: 0.85rem;
		}

		.status-pending {
			background: linear-gradient(135deg, #f59e0b, #d97706);
			color: white;
		}

		.status-paid {
			background: linear-gradient(135deg, #3b82f6, #1d4ed8);
			color: white;
		}

		.status-completed {
			background: linear-gradient(135deg, #10b981, #059669);
			color: white;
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

		@keyframes slideInUp {
			from {
				opacity: 0;
				transform: translateY(10px);
			}
			to {
				opacity: 1;
				transform: translateY(0);
			}
		}

		/* ===== RESPONSIVE ===== */
		@media (max-width: 1024px) {
			.content-grid {
				grid-template-columns: 1fr;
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

			.card {
				padding: 1.5rem;
			}

			.header-title {
				font-size: 1.5rem;
			}

			.cart-table th,
			.cart-table td {
				padding: 0.8rem 0.5rem;
				font-size: 0.9rem;
			}

			.history-table th,
			.history-table td {
				padding: 0.8rem 0.5rem;
				font-size: 0.9rem;
			}
		}

		@media (max-width: 480px) {
			.nav-brand-text h1 {
				font-size: 1.1rem;
			}

			.header-title {
				font-size: 1.3rem;
			}

			.card {
				padding: 1.2rem;
			}

			.cart-table {
				font-size: 0.85rem;
			}

			.cart-table th,
			.cart-table td {
				padding: 0.6rem 0.4rem;
			}

			.btn-remove {
				padding: 0.5rem 0.8rem;
				font-size: 0.75rem;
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
				
				<a href="index.php" title="Kembali ke Beranda">
					<i class="fas fa-home" style="margin-right: 0.3rem;"></i>
					Beranda
				</a>
				
				<a href="menu.php" title="Lihat Menu">
					<i class="fas fa-book" style="margin-right: 0.3rem;"></i>
					Menu
				</a>
				
				<a href="pesanan.php" class="cta-btn" title="Pesanan Saya - Halaman Aktif">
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
		<!-- PAGE HEADER -->
		<div class="page-header">
			<h2 class="header-title">
				<i class="fas fa-shopping-cart"></i>
				Pesanan Saya
			</h2>
			<p class="header-subtitle">Kelola keranjang belanja dan riwayat pesanan Anda</p>
		</div>

		<!-- CONTENT GRID -->
		<div class="content-grid">
			<!-- MAIN SECTION -->
			<section>
				<!-- CART SECTION -->
				<div class="card">
					<h3>
						<i class="fas fa-basket-shopping"></i>
						Keranjang Belanja
					</h3>

					<?php if (empty($_SESSION['cart'])): ?>
						<div class="empty-state">
							<i class="fas fa-inbox"></i>
							<p>Keranjang Anda kosong</p>
							<a href="menu.php">
								<i class="fas fa-plus-circle" style="margin-right: 0.3rem;"></i>
								Mulai Berbelanja
							</a>
						</div>
					<?php else: ?>
						<form method="post">
							<table class="cart-table">
								<thead>
									<tr>
										<th>Produk</th>
										<th>Harga</th>
										<th>Qty</th>
										<th>Subtotal</th>
										<th></th>
									</tr>
								</thead>
								<tbody>
									<?php 
										$total = 0;
										foreach ($_SESSION['cart'] as $iid => $qty): 
											$it = $cart_items[$iid] ?? null; 
											if (!$it) continue; 
											$sub = $it['price'] * $qty; 
											$total += $sub;
									?>
										<tr>
											<td><span class="item-name"><?php echo htmlspecialchars($it['item_name']); ?></span></td>
											<td><span class="item-price">Rp <?php echo number_format($it['price'], 0, ',', '.'); ?></span></td>
											<td><span class="item-qty"><?php echo (int)$qty; ?></span></td>
											<td><span class="item-subtotal">Rp <?php echo number_format($sub, 0, ',', '.'); ?></span></td>
											<td>
												<a class="btn-remove" href="pesanan.php?action=remove&item_id=<?php echo (int)$iid; ?>">
													<i class="fas fa-trash-alt"></i>
													Hapus
												</a>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
								<tfoot>
									<tr>
										<td colspan="3" style="text-align: right; padding-right: 1rem;">Total Harga</td>
										<td colspan="2" style="font-size: 1.2rem; padding: 1rem 0.8rem;">Rp <?php echo number_format($total, 0, ',', '.'); ?></td>
									</tr>
								</tfoot>
							</table>

							<button class="btn-place-order" name="place_order" type="submit">
								<i class="fas fa-check-circle" style="margin-right: 0.5rem;"></i>
								Konfirmasi Pesanan
							</button>

							<?php if ($message): ?>
								<div class="success-message">
									<i class="fas fa-check-circle"></i>
									<?php echo htmlspecialchars($message); ?>
								</div>
							<?php endif; ?>
						</form>
					<?php endif; ?>
				</div>

				<!-- HISTORY SECTION -->
				<div class="card" style="margin-top: 2rem;">
					<h3>
						<i class="fas fa-history"></i>
						Riwayat Pesanan
					</h3>

					<?php if (empty($recent)): ?>
						<div class="empty-state" style="padding: 2rem;">
							<i class="fas fa-inbox" style="font-size: 2.5rem;"></i>
							<p>Belum ada riwayat pesanan</p>
						</div>
					<?php else: ?>
						<table class="history-table">
							<thead>
								<tr>
									<th>ID Pesanan</th>
									<th>Tanggal</th>
									<th>Total</th>
									<th>Status</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($recent as $r): ?>
									<tr>
										<td>
											<span style="font-weight: 600; color: var(--coffee);">
												#<?php echo (int)$r['transaction_id']; ?>
											</span>
										</td>
										<td><?php echo date('d M Y, H:i', strtotime($r['transaction_date'])); ?></td>
										<td>
											<span class="item-price">
												Rp <?php echo number_format($r['total_amount'], 0, ',', '.'); ?>
											</span>
										</td>
										<td>
											<?php 
												$status_class = 'status-pending';
												$status_label = 'Menunggu';
												if ($r['status'] === 'paid') {
													$status_class = 'status-paid';
													$status_label = 'Dibayar';
												} elseif ($r['status'] === 'completed') {
													$status_class = 'status-completed';
													$status_label = 'Selesai';
												}
											?>
											<span class="status-badge <?php echo $status_class; ?>">
												<?php echo $status_label; ?>
											</span>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			</section>

			<!-- SIDEBAR -->
			<aside class="sidebar">
				<!-- ORDER SUMMARY -->
				<?php if (!empty($_SESSION['cart'])): ?>
					<div class="sidebar-card">
						<h4>
							<i class="fas fa-calculator"></i>
							Ringkasan Pesanan
						</h4>

						<div class="order-summary">
							<?php 
								$item_count = count($_SESSION['cart']);
								$total_items = array_sum($_SESSION['cart']);
								$total_price = 0;
								foreach ($_SESSION['cart'] as $iid => $qty) {
									$it = $cart_items[$iid] ?? null;
									if ($it) $total_price += $it['price'] * $qty;
								}
							?>
							<div class="summary-row">
								<span class="summary-label">Jumlah Item</span>
								<span class="summary-value"><?php echo $item_count; ?> jenis</span>
							</div>
							<div class="summary-row">
								<span class="summary-label">Jumlah Pesanan</span>
								<span class="summary-value"><?php echo $total_items; ?> porsi</span>
							</div>
							<div class="summary-row summary-total">
								<span class="summary-label">Total Harga</span>
								<span class="summary-value">Rp <?php echo number_format($total_price, 0, ',', '.'); ?></span>
							</div>
						</div>
					</div>
				<?php endif; ?>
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
	</script>
</body>
</html>
