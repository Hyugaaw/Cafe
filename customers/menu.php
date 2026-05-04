<?php
session_start();
require '../koneksi.php';

if (!isset($_SESSION['user_id'])) {
		header('Location: ../auth/login.php');
		exit();
}

$user_name = htmlspecialchars($_SESSION['nama'] ?? 'Pengguna');
$user_role = $_SESSION['role'] ?? '';

$current_page = basename($_SERVER['PHP_SELF']);

$item_id = isset($_GET['item']) ? (int)$_GET['item'] : 0;

if ($item_id) {
		// Fetch single item
		$q = "SELECT m.*, u.full_name as seller_name FROM menu_items m LEFT JOIN users u ON m.created_by = u.user_id WHERE m.item_id = ? LIMIT 1";
		$item = null;
		if ($st = mysqli_prepare($koneksi, $q)) {
				mysqli_stmt_bind_param($st, 'i', $item_id);
				mysqli_stmt_execute($st);
				$res = mysqli_stmt_get_result($st);
				$item = mysqli_fetch_assoc($res);
		}
}

// List items (simple)
$items = [];
$q2 = "SELECT m.item_id, m.item_name, m.category, m.description, m.price, m.is_available, u.full_name as seller_name FROM menu_items m LEFT JOIN users u ON m.created_by = u.user_id WHERE m.is_available = 1 ORDER BY m.created_at DESC";
$r2 = mysqli_query($koneksi, $q2);
while ($row = mysqli_fetch_assoc($r2)) $items[] = $row;
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Menu Lengkap - Cafe</title>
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

		.nav-links a.active {
			background: linear-gradient(135deg, rgba(139, 69, 19, 0.12), rgba(210,105,30,0.06));
			color: var(--coffee);
			font-weight: 700;
			box-shadow: inset 0 -3px 0 rgba(0,0,0,0.03);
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
			max-width: 1400px;
			margin: 0 auto;
			padding: 2rem;
		}

		/* ===== HEADER SECTION ===== */
		.page-header {
			margin-bottom: 2rem;
			animation: fadeInDown 0.6s ease;
		}

		.header-content {
			background: linear-gradient(135deg, rgba(139, 69, 19, 0.08) 0%, rgba(210, 105, 30, 0.04) 100%);
			padding: 2rem;
			border-radius: 20px;
			border: 1px solid rgba(139, 69, 19, 0.1);
		}

		.header-content h2 {
			font-family: 'Playfair Display', serif;
			font-size: 2rem;
			margin-bottom: 0.5rem;
			color: var(--coffee);
			font-weight: 700;
		}

		.header-content p {
			color: var(--coffee-dark);
			font-size: 1rem;
			opacity: 0.85;
		}

		/* ===== DETAIL ITEM SECTION ===== */
		.detail-container {
			background: white;
			border-radius: 20px;
			padding: 2rem;
			margin-bottom: 2rem;
			box-shadow: 0 4px 15px rgba(139, 69, 19, 0.08);
			border: 1px solid rgba(139, 69, 19, 0.05);
			animation: fadeInUp 0.6s ease;
		}

		.detail-wrapper {
			display: grid;
			grid-template-columns: 1fr 400px;
			gap: 2rem;
			align-items: start;
		}

		.detail-content h3 {
			font-family: 'Playfair Display', serif;
			font-size: 2rem;
			color: var(--coffee);
			margin-bottom: 1rem;
			font-weight: 700;
		}

		.detail-meta {
			display: flex;
			flex-wrap: wrap;
			gap: 1rem;
			margin-bottom: 1.5rem;
			font-size: 0.95rem;
		}

		.meta-item {
			display: flex;
			align-items: center;
			gap: 0.4rem;
			color: var(--coffee-dark);
		}

		.meta-item i {
			color: var(--coffee-light);
		}

		.meta-label {
			color: #666;
			font-weight: 500;
		}

		.meta-value {
			color: var(--coffee);
			font-weight: 600;
		}

		.detail-description {
			color: #666;
			line-height: 1.8;
			margin-bottom: 1.5rem;
			font-size: 0.95rem;
		}

		.detail-price {
			font-family: 'Playfair Display', serif;
			font-size: 2.2rem;
			color: var(--coffee);
			font-weight: 700;
			margin-bottom: 1.5rem;
		}

		.detail-actions {
			display: flex;
			gap: 1rem;
		}

		.btn-order-detail {
			flex: 1;
			padding: 1rem;
			background: linear-gradient(135deg, #8B4513, #D2691E);
			color: white;
			border: none;
			border-radius: 12px;
			font-weight: 600;
			cursor: pointer;
			font-size: 1rem;
			transition: all 0.3s ease;
			text-decoration: none;
			text-align: center;
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 0.6rem;
		}

		.btn-order-detail:hover {
			transform: translateY(-2px);
			box-shadow: 0 8px 25px rgba(139, 69, 19, 0.3);
		}

		.btn-back {
			flex: 1;
			padding: 1rem;
			background: white;
			color: var(--coffee);
			border: 2px solid var(--coffee);
			border-radius: 12px;
			font-weight: 600;
			cursor: pointer;
			font-size: 1rem;
			transition: all 0.3s ease;
			text-decoration: none;
			text-align: center;
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 0.6rem;
		}

		.btn-back:hover {
			background: linear-gradient(135deg, rgba(139, 69, 19, 0.1), rgba(210, 105, 30, 0.05));
			color: var(--coffee);
		}

		.badge-unavailable-detail {
			padding: 1rem;
			background: linear-gradient(135deg, #ef4444, #dc2626);
			color: white;
			border-radius: 12px;
			font-size: 1rem;
			font-weight: 600;
			text-align: center;
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 0.6rem;
		}

		.seller-info {
			background: linear-gradient(135deg, #fefce8 0%, #fffaf0 100%);
			padding: 1.5rem;
			border-radius: 12px;
			border: 1px solid rgba(139, 69, 19, 0.1);
		}

		.seller-info h4 {
			font-family: 'Playfair Display', serif;
			color: var(--coffee);
			margin-bottom: 0.8rem;
			font-size: 1.1rem;
		}

		.seller-name {
			display: flex;
			align-items: center;
			gap: 0.5rem;
			color: var(--coffee-dark);
			font-weight: 600;
			margin-bottom: 1rem;
		}

		.seller-name i {
			color: var(--coffee-light);
		}

		/* ===== MENU GRID ===== */
		.menu-section {
			margin-top: 2rem;
		}

		.section-title {
			font-family: 'Playfair Display', serif;
			font-size: 1.8rem;
			color: var(--coffee);
			margin-bottom: 1.5rem;
			display: flex;
			align-items: center;
			gap: 0.8rem;
		}

		.section-title i {
			color: var(--coffee-light);
		}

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

		/* ===== RESPONSIVE ===== */
		@media (max-width: 1024px) {
			.detail-wrapper {
				grid-template-columns: 1fr;
			}

			.detail-content h3 {
				font-size: 1.6rem;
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

			.header-content {
				padding: 1.5rem;
			}

			.header-content h2 {
				font-size: 1.5rem;
			}

			.detail-container {
				padding: 1.5rem;
			}

			.detail-content h3 {
				font-size: 1.4rem;
			}

			.detail-actions {
				flex-direction: column;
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

			.header-content h2 {
				font-size: 1.3rem;
			}

			.detail-content h3 {
				font-size: 1.2rem;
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
				
				<a href="index.php" title="Kembali ke Beranda">
					<i class="fas fa-home" style="margin-right: 0.3rem;"></i>
					Beranda
				</a>

				<a href="menu.php" class="<?php echo $current_page === 'menu.php' ? 'cta-btn' : ''; ?>" title="Lihat Menu">
					<i class="fas fa-utensils" style="margin-right: 0.3rem;"></i>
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
		<!-- PAGE HEADER -->
		<div class="page-header">
			<div class="header-content">
				<h2 class="heading-font">Menu Lengkap Kami</h2>
				<p>Temukan berbagai pilihan kopi, minuman, dan makanan terbaik dari penjual pilihan kami</p>
			</div>
		</div>

		<!-- DETAIL ITEM SECTION -->
		<?php if ($item_id && $item): ?>
			<div class="detail-container">
				<div class="detail-wrapper">
					<div class="detail-content">
						<h3 class="heading-font"><?php echo htmlspecialchars($item['item_name']); ?></h3>
						
						<div class="detail-meta">
							<div class="meta-item">
								<i class="fas fa-tag"></i>
								<span class="meta-label">Kategori:</span>
								<span class="meta-value"><?php echo htmlspecialchars($item['category']); ?></span>
							</div>
							<div class="meta-item">
								<i class="fas fa-store-alt"></i>
								<span class="meta-label">Penjual:</span>
								<span class="meta-value"><?php echo htmlspecialchars($item['seller_name'] ?? 'Penjual'); ?></span>
							</div>
						</div>

						<div class="detail-price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></div>

						<div class="detail-description">
							<?php echo nl2br(htmlspecialchars($item['description'])); ?>
						</div>

						<div class="detail-actions">
							<?php if ($item['is_available']): ?>
								<a class="btn-order-detail" href="pesanan.php?action=add&item_id=<?php echo (int)$item['item_id']; ?>">
									<i class="fas fa-shopping-cart"></i>
									Pesan Sekarang
								</a>
								<a class="btn-back" href="menu.php">
									<i class="fas fa-arrow-left"></i>
									Kembali ke Menu
								</a>
							<?php else: ?>
								<div class="badge-unavailable-detail">
									<i class="fas fa-times-circle"></i>
									Stok Habis - Tidak Dapat Dipesan
								</div>
							<?php endif; ?>
						</div>
					</div>

					<div class="seller-info">
						<h4>
							<i class="fas fa-info-circle" style="margin-right: 0.6rem;"></i>
							Informasi Penjual
						</h4>
						<div class="seller-name">
							<i class="fas fa-user"></i>
							<?php echo htmlspecialchars($item['seller_name'] ?? 'Penjual'); ?>
						</div>
						<div style="background: white; padding: 1rem; border-radius: 8px; text-align: center; color: var(--coffee-dark); font-size: 0.9rem;">
							<i class="fas fa-star" style="color: #fbbf24; margin-right: 0.3rem;"></i>
							Terpercaya & Berkualitas
						</div>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<!-- MENU GRID SECTION -->
		<?php if (count($items) > 0): ?>
			<div class="menu-section">
				<h2 class="section-title">
					<i class="fas fa-book"></i>
					Semua Menu
				</h2>

				<div class="menu-grid">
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
								<div style="margin-bottom: 0.6rem;">
									<span style="display: inline-block; font-size: 0.8rem; background: rgba(139, 69, 19, 0.1); color: var(--coffee); padding: 0.3rem 0.8rem; border-radius: 6px; margin-bottom: 0.6rem;">
										<?php echo htmlspecialchars($it['category']); ?>
									</span>
								</div>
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
				</div>
			</div>
		<?php endif; ?>
	</div>

	<script>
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
