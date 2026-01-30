<?php
require_once 'config.php';

if(!isset($_GET['id'])) {
    redirect('products.php');
}

$id = clean_input($_GET['id']);
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.id = $id";
$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) == 0) {
    redirect('products.php');
}

$product = mysqli_fetch_assoc($result);

// Tambah ke keranjang
$message = '';
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    if(!is_user()) {
        redirect('login_user.php');
    }
    
    $user_id = $_SESSION['user_id'];
    $product_id = $id;
    $quantity = clean_input($_POST['quantity']);
    
    // Cek apakah produk sudah ada di keranjang
    $check_cart = mysqli_query($conn, "SELECT * FROM cart WHERE user_id = $user_id AND product_id = $product_id");
    
    if(mysqli_num_rows($check_cart) > 0) {
        // Update quantity
        mysqli_query($conn, "UPDATE cart SET quantity = quantity + $quantity WHERE user_id = $user_id AND product_id = $product_id");
        $message = '<div class="alert alert-success">Jumlah produk di keranjang berhasil diupdate!</div>';
    } else {
        // Insert baru
        mysqli_query($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, $quantity)");
        $message = '<div class="alert alert-success">Produk berhasil ditambahkan ke keranjang!</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> - BLESSTORE</title>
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
        .product-image {
            height: 500px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            color: white;
            font-size: 8rem;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            position: relative;
        }
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 20px;
            border-radius: 12px;
            background: white;
        }
        @media (max-width: 768px) {
            .product-image {
                height: 350px;
            }
            .product-image img {
                padding: 15px;
            }
        }
        .product-info {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        .product-info h1 {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
        }
        .product-info h2 {
            font-size: 1.8rem;
            color: #e74c3c !important;
            font-weight: 600;
        }
        .product-description {
            color: #555;
            line-height: 1.6;
            margin: 20px 0;
        }
        @media (max-width: 768px) {
            .product-info {
                position: static;
                margin-top: 20px;
            }
        }
        .btn-add-cart {
            background: linear-gradient(135deg, #27ae60, #229954);
            border: none;
            color: white;
            padding: 15px 30px;
            font-size: 1.1rem;
            border-radius: 10px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
        }
        .btn-add-cart:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(39, 174, 96, 0.4);
            color: white;
        }
        .btn-back {
            background: linear-gradient(135deg, #3498db, #2980b9);
            border: none;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        .btn-back:hover {
            transform: translateX(-5px);
            color: white;
        }
        .quantity-input {
            max-width: 100px;
            text-align: center;
        }
        .product-meta {
            display: flex;
            gap: 20px;
            margin: 20px 0;
            padding: 15px 0;
            border-top: 1px solid #ecf0f1;
            border-bottom: 1px solid #ecf0f1;
        }
        .product-meta-item {
            flex: 1;
        }
        .product-meta-item .label {
            font-size: 0.85rem;
            color: #7f8c8d;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .product-meta-item .value {
            font-size: 1.1rem;
            color: #2c3e50;
            font-weight: 600;
        }
        .badge {
            font-size: 1rem;
            padding: 8px 12px;
        }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-store"></i> BLESSTORE</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="products.php">Produk</a></li>
                    <?php if(is_user()): ?>
                        <li class="nav-item"><a class="nav-link" href="cart.php">Keranjang</a></li>
                        <li class="nav-item"><a class="nav-link" href="orders.php">Pesanan</a></li>                        <li class="nav-item"><span class="nav-link"><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></span></li>                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login_user.php">Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <?php echo $message; ?>
        
        <div class="row">
            <div class="col-md-6">
                <div class="product-image">
                    <?php if(!empty($product['image']) && file_exists(__DIR__ . '/' . $product['image'])): ?>
                        <img src="<?php echo BASE_URL . $product['image']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <?php else: ?>
                        <i class="fas fa-tshirt"></i>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-6">
                <div class="product-info">
                    <a href="products.php" class="btn btn-back btn-sm mb-3">
                        <i class="fas fa-arrow-left"></i> Kembali ke Produk
                    </a>
                    
                    <span class="badge bg-success mb-3"><?php echo htmlspecialchars($product['category_name']); ?></span>
                    
                    <h1 class="mb-2"><?php echo htmlspecialchars($product['name']); ?></h1>
                    
                    <h2 class="mb-3"><?php echo format_rupiah($product['price']); ?></h2>
                    
                    <div class="product-meta">
                        <div class="product-meta-item">
                            <div class="label"><i class="fas fa-box"></i> Stok</div>
                            <div class="value">
                                <?php if($product['stock'] > 0): ?>
                                    <span class="badge bg-success"><?php echo $product['stock']; ?> unit</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Habis</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="product-meta-item">
                            <div class="label"><i class="fas fa-eye"></i> Rating</div>
                            <div class="value"><i class="fas fa-star text-warning"></i> 4.8/5</div>
                        </div>
                        <div class="product-meta-item">
                            <div class="label"><i class="fas fa-shopping-cart"></i> Terjual</div>
                            <div class="value">120+ pcs</div>
                        </div>
                    </div>
                    
                    <div class="product-description mb-4">
                        <p><?php echo htmlspecialchars($product['description']); ?></p>
                    </div>
                    
                    <?php if($product['stock'] > 0): ?>
                        <form method="POST" action="">
                            <div class="mb-4">
                                <label class="form-label"><strong><i class="fas fa-plus-circle"></i> Jumlah Pembelian:</strong></label>
                                <div class="input-group">
                                    <button type="button" class="btn btn-outline-secondary" id="decreaseQty">−</button>
                                    <input type="number" name="quantity" id="quantity" class="form-control quantity-input" value="1" min="1" max="<?php echo $product['stock']; ?>" required>
                                    <button type="button" class="btn btn-outline-secondary" id="increaseQty">+</button>
                                </div>
                            </div>
                            <button type="submit" name="add_to_cart" class="btn btn-add-cart mb-3">
                                <i class="fas fa-shopping-cart"></i> Tambahkan ke Keranjang
                            </button>
                        </form>
                                <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                            </button>
                        </form>
                    <?php else: ?>
                        <button class="btn btn-secondary w-100" disabled>
                            <i class="fas fa-times"></i> Stok Habis
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Quantity controls
        const qtyInput = document.getElementById('quantity');
        const increaseBtn = document.getElementById('increaseQty');
        const decreaseBtn = document.getElementById('decreaseQty');
        const maxStock = parseInt(qtyInput.max);

        increaseBtn.addEventListener('click', function() {
            let currentQty = parseInt(qtyInput.value);
            if (currentQty < maxStock) {
                qtyInput.value = currentQty + 1;
            }
        });

        decreaseBtn.addEventListener('click', function() {
            let currentQty = parseInt(qtyInput.value);
            if (currentQty > 1) {
                qtyInput.value = currentQty - 1;
            }
        });
    </script>
</body>
</html>