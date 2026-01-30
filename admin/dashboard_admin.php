<?php
require_once '../config.php';

if(!is_logged_in() || !is_admin()) {
    redirect('login.php');
}

// Handler: Tambah produk dari dashboard
$message = '';
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $message = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle"></i> Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    } else {
        $name = clean_input($_POST['name']);
        $description = clean_input($_POST['description']);
        $price = clean_input($_POST['price']);
        $stock = clean_input($_POST['stock']);
        $category_id = clean_input($_POST['category_id']);
        $image = '';

        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $image = upload_image($_FILES['image']);
            if (!$image) {
                $message = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> Gagal upload gambar!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
            }
        }

        if($message == '') {
            $query = "INSERT INTO products (name, description, price, stock, category_id, image, created_at) VALUES ('". $name ."', '". $description ."', " . (float)$price . ", " . (int)$stock . ", " . (int)$category_id . ", '". $image ."', NOW())";
            if(mysqli_query($conn, $query)) {
                $message = '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> Produk berhasil ditambahkan!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
            } else {
                $message = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> Gagal menambahkan produk: ' . mysqli_error($conn) . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
            }
        }
    }
}

$csrf_token = generate_csrf_token();
$categories_list = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");

// Statistik
$total_products = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM products"))['total'] ?? 0;
$total_orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM orders"))['total'] ?? 0;
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='customer'"))['total'] ?? 0;
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE status='delivered'"))['total'] ?? 0;
$pending_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM orders WHERE status = 'pending'"))['c'] ?? 0;
$daily_sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE DATE(created_at) = CURDATE() AND status='delivered'"))['total'] ?? 0;
$weekly_sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE WEEK(created_at) = WEEK(CURDATE()) AND status='delivered'"))['total'] ?? 0;
$top_products = mysqli_query($conn, "SELECT p.name, SUM(oi.quantity) as sold FROM order_items oi JOIN products p ON oi.product_id = p.id GROUP BY oi.product_id ORDER BY sold DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Admin - BLESSTORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            --danger-gradient: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
            --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --dark-bg: #1a1d29;
            --card-bg: #ffffff;
            --text-primary: #2c3e50;
            --text-muted: #6c757d;
            --border-color: #e9ecef;
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.08);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.1);
            --shadow-lg: 0 8px 24px rgba(0,0,0,0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(to bottom, #f5f7fa 0%, #e9ecef 100%);
            min-height: 100vh;
            color: var(--text-primary);
        }

        /* Navbar */
        .navbar {
            background: var(--primary-gradient) !important;
            box-shadow: var(--shadow-md);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .navbar-brand i {
            font-size: 1.8rem;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white !important;
        }

        .nav-link i {
            margin-right: 0.5rem;
        }

        /* Header Section */
        .dashboard-header {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .dashboard-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .dashboard-header .lead {
            color: var(--text-muted);
            margin-bottom: 0;
        }

        /* Stats Cards */
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            height: 100%;
            border: none;
            overflow: hidden;
            position: relative;
        }

        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
        }

        .stats-card.primary::before {
            background: var(--primary-gradient);
        }

        .stats-card.success::before {
            background: var(--success-gradient);
        }

        .stats-card.warning::before {
            background: var(--warning-gradient);
        }

        .stats-card.info::before {
            background: var(--info-gradient);
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stats-card .icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            margin-bottom: 1rem;
        }

        .stats-card.primary .icon {
            background: var(--primary-gradient);
        }

        .stats-card.success .icon {
            background: var(--success-gradient);
        }

        .stats-card.warning .icon {
            background: var(--warning-gradient);
        }

        .stats-card.info .icon {
            background: var(--info-gradient);
        }

        .stats-card .label {
            font-size: 0.875rem;
            color: var(--text-muted);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stats-card .value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-top: 0.5rem;
        }

        /* Content Cards */
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            height: 100%;
            border: none;
        }

        .content-card h5 {
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .content-card h5 i {
            color: #667eea;
        }

        /* Quick Links */
        .quick-link-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            height: 100%;
            border: none;
            text-align: center;
        }

        .quick-link-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .quick-link-card .icon-wrapper {
            width: 80px;
            height: 80px;
            margin: 0 auto 1rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
        }

        .quick-link-card:nth-child(1) .icon-wrapper {
            background: var(--primary-gradient);
        }

        .quick-link-card:nth-child(2) .icon-wrapper {
            background: var(--success-gradient);
        }

        .quick-link-card:nth-child(3) .icon-wrapper {
            background: var(--info-gradient);
        }

        .quick-link-card h5 {
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .quick-link-card p {
            color: var(--text-muted);
            font-size: 0.875rem;
        }

        /* Buttons */
        .btn-gradient {
            background: var(--primary-gradient);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .btn-gradient i {
            margin-right: 0.5rem;
        }

        /* List Group */
        .list-group-item {
            border: none;
            border-bottom: 1px solid var(--border-color);
            padding: 1rem;
        }

        .list-group-item:last-child {
            border-bottom: none;
        }

        .badge {
            padding: 0.5rem 1rem;
            font-weight: 600;
            border-radius: 8px;
        }

        /* Modal */
        .modal-dialog {
            margin: 1.75rem auto;
            max-height: calc(100vh - 3.5rem);
        }

        .modal-content {
            border: none;
            border-radius: 15px;
            box-shadow: var(--shadow-lg);
            height: 100%;
            max-height: calc(100vh - 3.5rem);
            display: flex;
            flex-direction: column;
        }

        .modal-header {
            background: var(--primary-gradient);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
            flex-shrink: 0;
            border-bottom: none;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .modal-body {
            padding: 2rem;
            overflow-y: auto;
            overflow-x: hidden;
            flex: 1 1 auto;
            -webkit-overflow-scrolling: touch;
            max-height: calc(100vh - 250px);
        }

        /* Custom Scrollbar untuk Modal */
        .modal-body::-webkit-scrollbar {
            width: 10px;
        }

        .modal-body::-webkit-scrollbar-track {
            background: #f1f3f5;
            border-radius: 10px;
            margin: 5px;
        }

        .modal-body::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            border: 2px solid #f1f3f5;
        }

        .modal-body::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }

        /* Firefox scrollbar */
        .modal-body {
            scrollbar-width: thin;
            scrollbar-color: #667eea #f1f3f5;
        }

        .modal-footer {
            flex-shrink: 0;
            border-top: 2px solid var(--border-color);
            padding: 1rem 2rem;
            background: white;
            border-radius: 0 0 15px 15px;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border: 2px solid var(--border-color);
            border-radius: 10px;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
        }

        /* Alerts */
        .alert {
            border: none;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .alert i {
            margin-right: 0.5rem;
        }

        /* Responsive */
        @media (max-width: 991px) {
            .navbar-collapse {
                background: rgba(0, 0, 0, 0.1);
                border-radius: 10px;
                padding: 1rem;
                margin-top: 1rem;
            }
        }

        @media (max-width: 768px) {
            .dashboard-header {
                padding: 1.5rem;
                text-align: center;
            }

            .dashboard-header h1 {
                font-size: 1.5rem;
            }

            .stats-card .value {
                font-size: 1.5rem;
            }

            .content-card {
                margin-bottom: 1rem;
            }

            .modal-dialog {
                margin: 1rem;
                max-width: calc(100% - 2rem);
                max-height: calc(100vh - 2rem);
            }

            .modal-content {
                max-height: calc(100vh - 2rem);
            }

            .modal-body {
                padding: 1.5rem;
                max-height: calc(100vh - 220px);
            }

            .modal-footer {
                padding: 1rem 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .dashboard-header {
                padding: 1rem;
            }

            .stats-card {
                padding: 1rem;
            }

            .stats-card .icon {
                width: 50px;
                height: 50px;
                font-size: 1.5rem;
            }

            .quick-link-card .icon-wrapper {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
            }

            .modal-dialog {
                margin: 0.5rem;
                max-width: calc(100% - 1rem);
                max-height: calc(100vh - 1rem);
            }

            .modal-content {
                border-radius: 12px;
                max-height: calc(100vh - 1rem);
            }

            .modal-header {
                border-radius: 12px 12px 0 0;
                padding: 1rem 1.5rem;
            }

            .modal-body {
                padding: 1rem 1.5rem;
                max-height: calc(100vh - 180px);
            }

            .modal-footer {
                padding: 1rem 1.5rem;
                border-radius: 0 0 12px 12px;
            }

            .form-control, .form-select {
                padding: 0.65rem;
                font-size: 1rem;
            }

            .btn {
                padding: 0.65rem 1rem;
                font-size: 0.9rem;
            }

            /* Perbesar area scrollbar di mobile */
            .modal-body::-webkit-scrollbar {
                width: 12px;
            }
        }

        /* Fix untuk memastikan modal bisa scroll */
        .modal.show .modal-dialog {
            transform: none;
        }

        .modal-open {
            overflow: hidden;
        }

        .modal-open .modal {
            overflow-x: hidden;
            overflow-y: auto;
        }

        /* Loading Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-store"></i>
                <span>BLESSTORE Admin</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">
                            <i class="fas fa-box"></i>Produk
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="orders.php">
                            <i class="fas fa-shopping-cart"></i>Pesanan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users"></i>Pengguna
                        </a>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link">
                            <i class="fas fa-user-shield"></i><?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <!-- Header -->
        <div class="dashboard-header fade-in">
            <div>
                <h1><i class="fas fa-chart-line"></i> Dashboard Admin</h1>
                <p class="lead">Selamat datang, <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>! Kelola toko Anda dengan mudah.</p>
            </div>
            <div>
                <button type="button" class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    <i class="fas fa-plus-circle"></i> Tambah Produk
                </button>
            </div>
        </div>

        <?php if(isset($message) && $message != ''): ?>
            <div class="fade-in"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="row g-3 g-md-4 mb-4 fade-in">
            <div class="col-6 col-lg-3">
                <div class="stats-card primary">
                    <div class="icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="label">Total Produk</div>
                    <div class="value"><?php echo number_format($total_products); ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stats-card success">
                    <div class="icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="label">Total Pesanan</div>
                    <div class="value"><?php echo number_format($total_orders); ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stats-card warning">
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="label">Total Pelanggan</div>
                    <div class="value"><?php echo number_format($total_users); ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stats-card info">
                    <div class="icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="label">Total Pendapatan</div>
                    <div class="value" style="font-size: 1.3rem;"><?php echo format_rupiah($total_revenue ? $total_revenue : 0); ?></div>
                </div>
            </div>
        </div>

        <!-- Content Section -->
        <div class="row g-3 g-md-4 mb-4 fade-in">
            <div class="col-lg-6">
                <div class="content-card">
                    <h5><i class="fas fa-bell"></i> Pesanan Masuk</h5>
                    <?php if($pending_count > 0): ?>
                        <div class="alert alert-warning" role="alert">
                            <i class="fas fa-exclamation-triangle"></i>
                            Terdapat <strong><?php echo $pending_count; ?></strong> pesanan yang perlu diproses!
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success" role="alert">
                            <i class="fas fa-check-circle"></i>
                            Tidak ada pesanan pending. Semua pesanan sudah diproses!
                        </div>
                    <?php endif; ?>
                    <a href="orders.php" class="btn btn-gradient w-100 mt-3">
                        <i class="fas fa-arrow-right"></i> Kelola Pesanan
                    </a>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="content-card">
                    <h5><i class="fas fa-chart-bar"></i> Laporan Penjualan</h5>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <small class="text-muted d-block mb-1">Hari Ini</small>
                                <strong class="h5 text-primary"><?php echo format_rupiah($daily_sales); ?></strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <small class="text-muted d-block mb-1">Minggu Ini</small>
                                <strong class="h5 text-success"><?php echo format_rupiah($weekly_sales); ?></strong>
                            </div>
                        </div>
                    </div>

                    <h6 class="mb-3"><i class="fas fa-trophy"></i> Top 5 Produk Terlaris</h6>
                    <ul class="list-group">
                        <?php 
                        $rank = 1;
                        while($top = mysqli_fetch_assoc($top_products)): 
                        ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><strong>#<?php echo $rank++; ?></strong> <?php echo htmlspecialchars($top['name']); ?></span>
                                <span class="badge bg-primary"><?php echo $top['sold']; ?> terjual</span>
                            </li>
                        <?php endwhile; ?>
                        <?php if($rank == 1): ?>
                            <li class="list-group-item text-center text-muted">
                                <i class="fas fa-info-circle"></i> Belum ada data penjualan
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="row g-3 g-md-4 fade-in">
            <div class="col-md-4">
                <div class="quick-link-card">
                    <div class="icon-wrapper">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <h5>Kelola Produk</h5>
                    <p>Tambahkan, edit, atau hapus produk di toko Anda</p>
                    <a href="products.php" class="btn btn-gradient w-100">
                        <i class="fas fa-arrow-right"></i> Buka Halaman
                    </a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="quick-link-card">
                    <div class="icon-wrapper">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <h5>Kelola Pesanan</h5>
                    <p>Lihat dan update status pesanan dari pelanggan</p>
                    <a href="orders.php" class="btn btn-gradient w-100">
                        <i class="fas fa-arrow-right"></i> Buka Halaman
                    </a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="quick-link-card">
                    <div class="icon-wrapper">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <h5>Kelola Pengguna</h5>
                    <p>Lihat daftar pelanggan yang terdaftar</p>
                    <a href="users.php" class="btn btn-gradient w-100">
                        <i class="fas fa-arrow-right"></i> Buka Halaman
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Tambah Produk -->
    <div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="addProductModalLabel">
                            <i class="fas fa-plus-circle"></i> Tambah Produk Baru
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-tag"></i> Nama Produk</label>
                            <input type="text" name="name" class="form-control" placeholder="Masukkan nama produk" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-align-left"></i> Deskripsi</label>
                            <textarea name="description" class="form-control" rows="4" placeholder="Jelaskan detail produk..."></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><i class="fas fa-money-bill"></i> Harga</label>
                                <input type="number" name="price" step="0.01" class="form-control" placeholder="0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><i class="fas fa-boxes"></i> Stok</label>
                                <input type="number" name="stock" class="form-control" placeholder="0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><i class="fas fa-list"></i> Kategori</label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">Pilih kategori</option>
                                    <?php while($c = mysqli_fetch_assoc($categories_list)): ?>
                                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-image"></i> Gambar Produk</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <small class="text-muted">Format: JPG, PNG, GIF (Max: 2MB)</small>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Batal
                        </button>
                        <button type="submit" name="add_product" class="btn btn-gradient">
                            <i class="fas fa-save"></i> Simpan Produk
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>