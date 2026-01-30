<?php
require_once 'config.php';

require_customer_login();

$user_id = $_SESSION['user_id'];

// Hapus item dari keranjang
if(isset($_GET['remove'])) {
    $cart_id = clean_input($_GET['remove']);
    mysqli_query($conn, "DELETE FROM cart WHERE id = $cart_id AND user_id = $user_id");
    redirect('cart.php');
}

// Update quantity
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_cart'])) {
    foreach($_POST['quantity'] as $cart_id => $qty) {
        $qty = clean_input($qty);
        mysqli_query($conn, "UPDATE cart SET quantity = $qty WHERE id = $cart_id AND user_id = $user_id");
    }
    redirect('cart.php');
}

// Ambil data keranjang
$query = "SELECT c.*, p.name, p.price, p.stock, p.image 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = $user_id";
$cart_items = mysqli_query($conn, $query);

$total = 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - BLESSTORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .navbar {
            background: linear-gradient(135deg, #2c3e50, #3498db);
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.8rem;
            color: white !important;
        }
        .nav-link {
            color: rgba(255,255,255,0.9) !important;
        }
        .cart-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
            text-align: center;
        }
        .cart-item {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .product-img-small {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
        }
        .summary-box {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            position: sticky;
            top: 20px;
        }
        .btn-checkout {
            background: linear-gradient(135deg, #27ae60, #229954);
            border: none;
            color: white;
            padding: 15px;
            font-size: 1.1rem;
            border-radius: 10px;
            width: 100%;
        }
        .btn-checkout:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.4);
        }
        .btn-remove {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            border: none;
            color: white;
        }
        .empty-cart {
            text-align: center;
            padding: 100px 0;
        }
        .empty-cart i {
            font-size: 5rem;
            color: #bdc3c7;
            margin-bottom: 20px;
        }
        .cart-item {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            border: 1px solid #ecf0f1;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        .cart-item:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .cart-item-image {
            width: 120px;
            height: 120px;
            border-radius: 10px;
            object-fit: cover;
            background: #f5f7fa;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .cart-item-info h5 {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        .cart-item-info .price {
            color: #27ae60;
            font-weight: 600;
            font-size: 1.1rem;
        }
        .cart-item-qty input {
            max-width: 80px;
            text-align: center;
            border-radius: 8px;
            border: 2px solid #ecf0f1;
        }
        .cart-item-qty input:focus {
            border-color: #3498db;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.2);
        }
        .cart-item-subtotal {
            color: #e74c3c;
            font-weight: 700;
            font-size: 1.2rem;
        }
        @media (max-width: 768px) {
            .cart-item {
                padding: 15px;
            }
            .cart-item-image {
                width: 100px;
                height: 100px;
                margin-bottom: 10px;
            }
            .row {
                gap: 10px;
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

    <div class="cart-header">
        <h1><i class="fas fa-shopping-cart"></i> Keranjang Belanja</h1>
        <p class="lead">Kelola produk yang ingin Anda beli</p>
    </div>

    <div class="container my-5">
        <?php if(mysqli_num_rows($cart_items) > 0): ?>
            <div class="row">
                <div class="col-md-8">
                    <form method="POST" action="">
                        <?php while($item = mysqli_fetch_assoc($cart_items)): 
                            $subtotal = $item['price'] * $item['quantity'];
                            $total += $subtotal;
                        ?>
                            <div class="cart-item">
                                <div class="row g-3 align-items-center">
                                    <div class="col-12 col-sm-3">
                                        <?php if($item['image'] && file_exists($item['image'])): ?>
                                            <img src="<?php echo BASE_URL . $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="cart-item-image w-100" style="width: 120px !important; height: 120px !important;">
                                        <?php else: ?>
                                            <div class="cart-item-image w-100" style="background: #ecf0f1;">
                                                <i class="fas fa-image" style="font-size: 3rem; color: #bdc3c7;"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-12 col-sm-5">
                                        <div class="cart-item-info">
                                            <h5><?php echo htmlspecialchars($item['name']); ?></h5>
                                            <p class="price mb-2"><i class="fas fa-tag"></i> <?php echo format_rupiah($item['price']); ?>/pcs</p>
                                            <small class="text-muted">Stok tersedia: <span class="badge bg-info"><?php echo $item['stock']; ?></span></small>
                                        </div>
                                    </div>
                                    <div class="col-6 col-sm-2">
                                        <label class="form-label small d-block mb-2">Jumlah</label>
                                        <div class="cart-item-qty">
                                            <input type="number" name="quantity[<?php echo $item['id']; ?>]" 
                                                   class="form-control form-control-sm" value="<?php echo $item['quantity']; ?>" 
                                                   min="1" max="<?php echo $item['stock']; ?>">
                                        </div>
                                    </div>
                                    <div class="col-6 col-sm-2 text-end">
                                        <label class="form-label small d-block mb-2">Subtotal</label>
                                        <div class="cart-item-subtotal"><?php echo format_rupiah($subtotal); ?></div>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-12">
                                        <a href="cart.php?remove=<?php echo $item['id']; ?>" 
                                           class="btn btn-remove btn-sm"
                                           onclick="return confirm('Hapus item ini dari keranjang?')">
                                            <i class="fas fa-trash-alt"></i> Hapus dari Keranjang
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        
                        <div class="mt-4 d-flex gap-2 flex-wrap">
                            <button type="submit" name="update_cart" class="btn btn-primary flex-grow-1">
                                <i class="fas fa-sync"></i> Update Keranjang
                            </button>
                            <a href="products.php" class="btn btn-outline-primary flex-grow-1">
                                <i class="fas fa-shopping-bag"></i> Lanjut Belanja
                            </a>
                        </div>
                    </form>
                </div>

                <div class="col-md-4">
                    <div class="summary-box">
                        <h4 class="mb-4"><i class="fas fa-receipt"></i> Ringkasan Belanja</h4>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <span>Subtotal</span>
                            <strong><?php echo format_rupiah($total); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span>Ongkos Kirim</span>
                            <strong class="text-success"><i class="fas fa-check"></i> Gratis</strong>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <h5>Total Pembayaran</h5>
                            <h5 class="text-danger"><?php echo format_rupiah($total); ?></h5>
                        </div>
                        
                        <a href="checkout.php" class="btn btn-checkout w-100">
                            <i class="fas fa-check-circle"></i> Lanjut ke Checkout
                        </a>
                        
                        <a href="products.php" class="btn btn-outline-secondary mt-2 w-100">
                            <i class="fas fa-arrow-left"></i> Lanjut Belanja
                        </a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h3>Keranjang Belanja Kosong</h3>
                <p class="text-muted">Belum ada produk di keranjang Anda</p>
                <a href="products.php" class="btn btn-primary btn-lg mt-3">
                    <i class="fas fa-shopping-bag"></i> Mulai Belanja
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>