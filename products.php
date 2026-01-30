<?php
require_once 'config.php';

// Filter berdasarkan kategori
$where = "";
if(isset($_GET['category']) && $_GET['category'] != '') {
    $category_id = clean_input($_GET['category']);
    $where = "WHERE p.category_id = $category_id";
}

// Search
if(isset($_GET['search']) && $_GET['search'] != '') {
    $search = clean_input($_GET['search']);
    $where = $where == "" ? "WHERE" : $where . " AND";
    $where .= " p.name LIKE '%$search%'";
}

// Ambil semua produk
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          $where
          ORDER BY p.created_at DESC";
$products = mysqli_query($conn, $query);

// Ambil semua kategori
$categories = mysqli_query($conn, "SELECT * FROM categories");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Produk - BLESSTORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    * {
        box-sizing: border-box;
    }

    body {
        background-color: #f5f7fa;
    }

    .navbar {
        background: linear-gradient(135deg, #2c3e50, #3498db);
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .navbar-brand {
        font-weight: bold;
        font-size: 1.8rem;
        color: white !important;
    }

    .nav-link {
        color: rgba(255, 255, 255, 0.9) !important;
        transition: color 0.3s;
    }

    .nav-link:hover,
    .nav-link.active {
        color: white !important;
    }

    .products-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 50px 0 40px;
        text-align: center;
        margin-bottom: 30px;
    }

    .products-header h1 {
        margin-bottom: 10px;
        font-weight: 700;
    }

    .filter-sidebar {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        margin-bottom: 20px;
    }

    @media (min-width: 768px) {
        .filter-sidebar {
            position: sticky;
            top: 20px;
        }
    }

    .filter-sidebar h5 {
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 15px;
        font-size: 1.1rem;
    }

    .category-item {
        display: block;
        padding: 10px 15px;
        margin-bottom: 6px;
        background: #f8f9fa;
        border-radius: 8px;
        color: #2c3e50;
        text-decoration: none;
        transition: all 0.3s ease;
        font-size: 0.95rem;
    }

    .category-item:hover {
        background: #e9ecef;
        color: #667eea;
        transform: translateX(3px);
    }

    .category-item.active {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        font-weight: 500;
    }

    .category-item i {
        margin-right: 8px;
        width: 20px;
        text-align: center;
    }

    .search-box {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .search-box h5 {
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 15px;
        font-size: 1.1rem;
    }

    .search-box input {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 10px 15px;
        transition: border-color 0.3s;
    }

    .search-box input:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
    }

    .product-card {
        border: none;
        border-radius: 12px;
        overflow: hidden;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        background: white;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
    }

    .product-img-wrapper {
        position: relative;
        width: 100%;
        padding-top: 100%; /* Aspect ratio 1:1 */
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        overflow: hidden;
    }

    .product-img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
    }

    .product-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .product-img i {
        font-size: 3.5rem;
        opacity: 0.9;
    }

    .card-body {
        padding: 20px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .card-body .badge {
        font-size: 0.75rem;
        padding: 5px 10px;
        font-weight: 500;
        margin-bottom: 10px;
        align-self: flex-start;
    }

    .card-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 8px;
        line-height: 1.4;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .card-text {
        font-size: 0.875rem;
        color: #6c757d;
        margin-bottom: 15px;
        flex: 1;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .product-price {
        font-size: 1.3rem;
        font-weight: 700;
        color: #667eea;
        margin-bottom: 15px;
    }

    .btn-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        border-radius: 8px;
        padding: 10px 20px;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .empty-state i {
        font-size: 5rem;
        color: #bdc3c7;
        margin-bottom: 20px;
    }

    .empty-state h3 {
        color: #2c3e50;
        margin-bottom: 10px;
    }

    /* Responsive adjustments */
    @media (max-width: 767px) {
        .products-header {
            padding: 40px 0 30px;
        }

        .products-header h1 {
            font-size: 1.8rem;
        }

        .filter-sidebar,
        .search-box {
            padding: 15px;
        }

        .navbar-brand {
            font-size: 1.5rem;
        }

        .product-img i {
            font-size: 2.5rem;
        }
    }

    @media (min-width: 576px) and (max-width: 767px) {
        .col-sm-6 {
            flex: 0 0 50%;
            max-width: 50%;
        }
    }
    </style>
</head>

<body>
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

    <div class="products-header">
        <div class="container">
            <h1><i class="fas fa-shopping-bag"></i> Semua Produk</h1>
            <p class="lead mb-0">Temukan pakaian favorit Anda</p>
        </div>
    </div>

    <div class="container mb-5">
        <div class="row">
            <!-- Sidebar Filter -->
            <div class="col-lg-3 col-md-4">
                <div class="search-box">
                    <h5><i class="fas fa-search"></i> Cari Produk</h5>
                    <form method="GET" action="">
                        <?php if(isset($_GET['category'])): ?>
                        <input type="hidden" name="category" value="<?php echo $_GET['category']; ?>">
                        <?php endif; ?>
                        <input type="text" name="search" class="form-control" placeholder="Cari produk..."
                            value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                        <button type="submit" class="btn btn-primary w-100 mt-3">
                            <i class="fas fa-search"></i> Cari
                        </button>
                    </form>
                </div>

                <div class="filter-sidebar">
                    <h5><i class="fas fa-filter"></i> Filter Kategori</h5>
                    <a href="products.php"
                        class="category-item <?php echo !isset($_GET['category']) ? 'active' : ''; ?>">
                        <i class="fas fa-th"></i> Semua Produk
                    </a>
                    <?php while($cat = mysqli_fetch_assoc($categories)): ?>
                    <a href="products.php?category=<?php echo $cat['id']; ?>"
                        class="category-item <?php echo (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'active' : ''; ?>">
                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($cat['name']); ?>
                    </a>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Product Grid -->
            <div class="col-lg-9 col-md-8">
                <div class="row g-3 g-md-4">
                    <?php if(mysqli_num_rows($products) > 0): ?>
                    <?php while($product = mysqli_fetch_assoc($products)): ?>
                    <div class="col-lg-4 col-md-6 col-sm-6">
                        <div class="card product-card">
                            <div class="product-img-wrapper">
                                <div class="product-img">
                                    <?php if($product['image'] && file_exists($product['image'])): ?>
                                    <img src="<?php echo BASE_URL . htmlspecialchars($product['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                    <div style="display: flex; align-items: center; justify-content: center; height: 100%; background: #ecf0f1;">
                                        <i class="fas fa-image" style="font-size: 2rem; color: #bdc3c7;"></i>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <span class="badge bg-primary"><?php echo htmlspecialchars($product['category_name']); ?></span>
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="card-text">
                                    <?php echo htmlspecialchars(substr($product['description'], 0, 60)); ?>...
                                </p>
                                <div class="product-price">
                                    Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                </div>
                                <a href="product_detail.php?id=<?php echo $product['id']; ?>"
                                    class="btn btn-primary w-100">
                                    <i class="fas fa-eye"></i> Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <div class="col-12">
                        <div class="empty-state">
                            <i class="fas fa-box-open"></i>
                            <h3>Produk Tidak Ditemukan</h3>
                            <p class="text-muted mb-4">Coba kata kunci lain atau lihat kategori lainnya</p>
                            <a href="products.php" class="btn btn-primary">
                                <i class="fas fa-redo"></i> Lihat Semua Produk
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>