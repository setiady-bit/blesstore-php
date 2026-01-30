<?php
require_once 'config.php';

// Ambil produk terbaru
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          ORDER BY p.created_at DESC LIMIT 8";
$products = mysqli_query($conn, $query);

// Ambil semua kategori
$categories = mysqli_query($conn, "SELECT * FROM categories");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BLESSTORE - Toko Pakaian Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    :root {
        --primary-color: #2c3e50;
        --secondary-color: #e74c3c;
        --accent-color: #3498db;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .navbar {
        background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
        padding: 1rem 0;
    }

    .navbar-brand {
        font-weight: bold;
        font-size: 1.8rem;
        color: white !important;
        letter-spacing: 2px;
    }

    .nav-link {
        color: rgba(255, 255, 255, 0.9) !important;
        transition: all 0.3s;
    }

    .nav-link:hover {
        color: white !important;
        transform: translateY(-2px);
    }

    .hero-section {
        background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
        color: white;
        padding: 60px 0;
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .hero-section h1 {
        font-size: 2rem;
        font-weight: bold;
        margin-bottom: 10px;
    }

    .hero-section p.lead {
        font-size: 1.125rem;
        margin-bottom: 1rem;
    }

    .hero-buttons {
        display: flex;
        gap: 10px;
        justify-content: center;
        margin-top: 0.75rem;
        flex-wrap: wrap;
    }
    .hero-buttons .btn {
        width: 100%;
    }
    @media (min-width: 768px) {
        .hero-section { padding: 100px 0; }
        .hero-section h1 { font-size: 3rem; margin-bottom: 20px; }
        .hero-buttons .btn { width: auto; }
    }

    .product-card {
        border: none;
        border-radius: 15px;
        overflow: hidden;
        transition: all 0.3s;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.08);
        margin-bottom: 30px;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .product-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 20px rgba(0, 0, 0, 0.12);
    }

    .product-image {
        height: 200px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        overflow: hidden;
    }

    .product-image img {
        max-height: 100%;
        width: auto;
        object-fit: contain;
    }

    .badge-custom {
        background-color: var(--secondary-color);
    }

    .btn-primary-custom {
        background: linear-gradient(135deg, var(--secondary-color), #c0392b);
        border: none;
        transition: all 0.3s;
    }

    .btn-primary-custom:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 10px rgba(231, 76, 60, 0.4);
    }

    .category-badge {
        display: inline-block;
        padding: 10px 20px;
        margin: 5px;
        background: white;
        border-radius: 25px;
        color: var(--primary-color);
        text-decoration: none;
        transition: all 0.3s;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .category-badge:hover {
        background: var(--accent-color);
        color: white;
        transform: translateY(-3px);
        box-shadow: 0 4px 10px rgba(52, 152, 219, 0.4);
    }

    footer {
        background-color: var(--primary-color);
        color: white;
        padding: 30px 0;
        margin-top: 50px;
    }

    .cart-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background: var(--secondary-color);
        color: white;
        border-radius: 50%;
        padding: 2px 6px;
        font-size: 0.7rem;
    }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-store"></i> BLESSTORE
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php"><i class="fas fa-home"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php"><i class="fas fa-shopping-bag"></i> Produk</a>
                    </li>
                    <?php if(is_admin()): ?>
                        <!-- Admin navbar -->
                        <li class="nav-item">
                            <a class="nav-link" href="admin/"><i class="fas fa-cog"></i> Dashboard Admin</a>
                        </li>
                        <li class="nav-item">
                            <span class="nav-link"><i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </li>
                    <?php elseif(is_logged_in()): ?>
                        <!-- Customer navbar -->
                        <li class="nav-item">
                            <a class="nav-link position-relative" href="cart.php">
                                <i class="fas fa-shopping-cart"></i> Keranjang
                                <?php
                                    $cart_count = mysqli_fetch_assoc(mysqli_query($conn, 
                                        "SELECT COUNT(*) as total FROM cart WHERE user_id = {$_SESSION['user_id']}"));
                                    if($cart_count['total'] > 0):
                                    ?>
                                <span class="cart-badge"><?php echo $cart_count['total']; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php"><i class="fas fa-box"></i> Pesanan</a>
                        </li>
                        <li class="nav-item">
                            <span class="nav-link"><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login_user.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php"><i class="fas fa-user-plus"></i> Register</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8 text-center text-md-start">
                    <h1><i class="fas fa-tshirt"></i> Selamat Datang di BLESSTORE</h1>
                    <p class="lead">Koleksi Pakaian Terlengkap dengan Kualitas Terbaik</p>
                </div>
                <div class="col-md-4 text-center text-md-end mt-3 mt-md-0">
                    <div class="hero-buttons">
                        <a href="products.php" class="btn btn-light btn-lg"><i class="fas fa-arrow-right"></i> Belanja Sekarang</a>
                        <?php if(!is_logged_in()): ?>
                        <a href="login_user.php" class="btn btn-outline-light btn-lg"><i class="fas fa-sign-in-alt"></i> Login</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="mb-4 text-center">Kategori Produk</h2>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <?php while($cat = mysqli_fetch_assoc($categories)): ?>
                <a href="products.php?category=<?php echo $cat['id']; ?>" class="category-badge">
                    <i class="fas fa-tag"></i> <?php echo $cat['name']; ?>
                </a>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- Products -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Produk Terbaru</h2>
            <div class="row g-4">
                <?php while($product = mysqli_fetch_assoc($products)): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card product-card h-100">
                        <div class="product-image">
                            <?php if($product['image']): ?>
                            <img src="<?php echo $product['image']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                            <i class="fas fa-tshirt fa-3x"></i>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <span class="badge badge-custom mb-2"><?php echo $product['category_name']; ?></span>
                            <h5 class="card-title"><?php echo $product['name']; ?></h5>
                            <p class="card-text text-muted small flex-grow-1"><?php echo substr($product['description'], 0, 70); ?>...</p>
                            <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="btn btn-primary-custom w-100 mt-3">
                                <i class="fas fa-eye"></i> Lihat Detail
                            </a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="text-center mt-4">
                <a href="products.php" class="btn btn-primary-custom btn-lg">
                    <i class="fas fa-th"></i> Lihat Semua Produk
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container text-center">
            <h4><i class="fas fa-store"></i> BLESSTORE</h4>
            <p class="mb-2">Toko Pakaian Online Terpercaya</p>
            <div class="mt-3">
                <a href="#" class="text-white mx-2"><i class="fab fa-facebook fa-2x"></i></a>
                <a href="#" class="text-white mx-2"><i class="fab fa-instagram fa-2x"></i></a>
                <a href="#" class="text-white mx-2"><i class="fab fa-twitter fa-2x"></i></a>
            </div>
            <?php if(!is_logged_in()): ?>
            <p class="mb-2"><a href="admin/login.php" class="text-white text-decoration-underline">Admin Login</a></p>
            <?php endif; ?>
            <p class="mt-3 mb-0">&copy; 2024 BLESSTORE. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>