<?php
require_once 'config.php';
require_customer_login();

$user_id = $_SESSION['user_id'];
$message = '';

// Fetch cart items
$cart_query = "SELECT c.*, p.name, p.price, p.image FROM cart c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.user_id = $user_id";
$cart_result = mysqli_query($conn, $cart_query);

if(!$cart_result || mysqli_num_rows($cart_result) == 0) {
    redirect('cart.php');
}

// Fetch user data
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_query);

// Calculate total and build items array
$total = 0;
$items_array = array();
$cart_data = array();

while($item = mysqli_fetch_assoc($cart_result)) {
    $subtotal = $item['price'] * $item['quantity'];
    $total += $subtotal;
    $items_array[] = array(
        'product_id' => $item['product_id'],
        'name' => $item['name'],
        'price' => $item['price'],
        'quantity' => $item['quantity'],
        'image' => $item['image']
    );
    $cart_data[] = $item;
}

// Handle POST - create order
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['csrf_token'])) {
    // Verify CSRF token
    if(!verify_csrf_token($_POST['csrf_token'])) {
        $message = '<div class="alert alert-danger">Token tidak valid. Silakan coba lagi.</div>';
    } else {
        $full_name = clean_input($_POST['full_name']);
        $phone = clean_input($_POST['phone']);
        $address = clean_input($_POST['address']);
        $city = clean_input($_POST['city']);
        $postal_code = clean_input($_POST['postal_code']);
        $payment_method = isset($_POST['payment_method']) ? clean_input($_POST['payment_method']) : 'qris';
        $shipping_method = isset($_POST['shipping_method']) ? clean_input($_POST['shipping_method']) : 'standard';
        
        // Shipping cost mapping
        $shipping_costs = array(
            'standard' => 25000,    // 3-5 hari
            'express' => 50000,     // 1-2 hari
            'same_day' => 100000    // Hari yang sama (untuk area tertentu)
        );
        
        $shipping_fee = isset($shipping_costs[$shipping_method]) ? $shipping_costs[$shipping_method] : 25000;
        $order_total = $total + $shipping_fee;
        
        $shipping_address = "$address, $city, $postal_code";

        // Pastikan kolom pembayaran dan pengiriman ada
        ensure_order_payment_columns();
        ensure_shipping_columns();
        
        // Mulai transaksi
        mysqli_begin_transaction($conn);
        
        try {
            // Create order with shipping method and fee
            $payment_reference = '';
            $order_query = "INSERT INTO orders (user_id, total_amount, shipping_address, status, payment_method, payment_status, payment_reference, shipping_method, shipping_cost) 
                            VALUES ($user_id, $order_total, '$shipping_address', 'pending', '$payment_method', 'pending', '$payment_reference', '$shipping_method', $shipping_fee)";
            
            if(!mysqli_query($conn, $order_query)) {
                throw new Exception("Error creating order: " . mysqli_error($conn));
            }
            $order_id = mysqli_insert_id($conn);
            
            // Insert order items dan update stok
            foreach($items_array as $item) {
                $product_id = $item['product_id'];
                $quantity = $item['quantity'];
                $price = $item['price'];
                
                $item_query = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                                     VALUES ($order_id, $product_id, $quantity, $price)";
                if(!mysqli_query($conn, $item_query)) {
                    throw new Exception("Error inserting order item: " . mysqli_error($conn));
                }
                
                $stock_query = "UPDATE products SET stock = stock - $quantity WHERE id = $product_id";
                if(!mysqli_query($conn, $stock_query)) {
                    throw new Exception("Error updating stock: " . mysqli_error($conn));
                }
            }
            
            // Hapus keranjang
            mysqli_query($conn, "DELETE FROM cart WHERE user_id = $user_id");

            // Generate payment reference based on method
            if($payment_method === 'briva') {
                $payment_reference = defined('BRIVA_ACCOUNT') && BRIVA_ACCOUNT ? BRIVA_ACCOUNT : generate_briva_va($user_id, $order_id);
            } elseif($payment_method === 'qris') {
                if(defined('QRIS_IMAGE') && QRIS_IMAGE && file_exists(__DIR__ . '/' . QRIS_IMAGE)) {
                    $payment_reference = QRIS_IMAGE;
                } else {
                    $payload = "BLESSTORE|ORDER:$order_id|AMOUNT:$order_total";
                    $payment_reference = $payload;
                }
            } elseif($payment_method === 'dana') {
                $payment_reference = defined('DANA_MERCHANT') && DANA_MERCHANT ? DANA_MERCHANT : 'MERCHANT:unknown';
            } elseif($payment_method === 'shopeepay') {
                $payment_reference = defined('SHOPEEPAY_MERCHANT') && SHOPEEPAY_MERCHANT ? SHOPEEPAY_MERCHANT : 'MERCHANT:unknown';
            }

            // Update order with payment reference
            $update_query = "UPDATE orders SET payment_reference = '". mysqli_real_escape_string($conn, $payment_reference) ."', payment_method = '$payment_method' WHERE id = $order_id";
            if(!mysqli_query($conn, $update_query)) {
                throw new Exception("Error updating payment reference: " . mysqli_error($conn));
            }
            
            // Commit transaksi
            mysqli_commit($conn);
            
            $_SESSION['order_success'] = "Pesanan berhasil dibuat dengan nomor order #$order_id";
            $_SESSION['last_payment'] = ['order_id' => $order_id, 'method' => $payment_method, 'reference' => $payment_reference, 'amount' => $order_total];
            redirect('payment.php?order_id=' . $order_id);
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            // Log error untuk debugging (uncomment untuk development)
            // error_log("Checkout error: " . $e->getMessage());
            // error_log("MySQL error: " . mysqli_error($conn));
            $message = '<div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> Terjadi kesalahan saat memproses pesanan. 
                <br><small>Silakan coba lagi atau hubungi customer service jika masalah berlanjut.</small>
            </div>';
        }
    }
}
?>
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - BLESSTORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #27ae60, #229954);
            --danger-gradient: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .navbar {
            background: var(--primary-gradient);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
        }
        .nav-link {
            color: rgba(255,255,255,0.9) !important;
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            color: white !important;
        }

        .checkout-header {
            background: var(--success-gradient);
            color: white;
            padding: 50px 0;
            text-align: center;
            margin-bottom: 40px;
        }
        .checkout-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .checkout-form {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            border: 1px solid #ecf0f1;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--primary-gradient);
            display: inline-block;
        }

        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 2px solid #ecf0f1;
            padding: 12px 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
        }

        /* Shipping Method Cards */
        .shipping-method-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 15px;
            margin: 20px 0 30px 0;
        }

        .shipping-card {
            position: relative;
            cursor: pointer;
        }

        .shipping-card input[type="radio"] {
            display: none;
        }

        .shipping-card-content {
            border: 2px solid #ecf0f1;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            background: white;
            transition: all 0.3s ease;
            position: relative;
        }

        .shipping-card input[type="radio"]:checked + .shipping-card-content {
            border-color: #667eea;
            background: linear-gradient(135deg, #667eea15, #764ba215);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        }

        .shipping-card-content i {
            font-size: 2rem;
            color: #667eea;
            margin-bottom: 10px;
        }

        .shipping-card-content h5 {
            margin: 10px 0 5px 0;
            font-weight: 700;
            color: #2c3e50;
        }

        .shipping-card-content .description {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 10px;
        }

        .shipping-card-content .price {
            font-size: 1.2rem;
            font-weight: 700;
            color: #27ae60;
        }

        /* Payment Method Cards */
        .payment-method-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0 30px 0;
        }

        .payment-card {
            position: relative;
            cursor: pointer;
        }

        .payment-card input[type="radio"] {
            display: none;
        }

        .payment-card-content {
            border: 2px solid #ecf0f1;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            background: white;
            transition: all 0.3s ease;
        }

        .payment-card input[type="radio"]:checked + .payment-card-content {
            border-color: #27ae60;
            background: linear-gradient(135deg, #27ae6015, #22995415);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.2);
        }

        .payment-card-content i {
            font-size: 2rem;
            color: #27ae60;
            margin-bottom: 10px;
        }

        .payment-card-content h5 {
            margin: 10px 0 5px 0;
            font-weight: 700;
            color: #2c3e50;
            font-size: 0.95rem;
        }

        .payment-card-content .desc {
            font-size: 0.75rem;
            color: #7f8c8d;
        }

        .order-summary {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border: 1px solid #ecf0f1;
            position: sticky;
            top: 20px;
        }

        .order-item {
            padding: 15px 0;
            border-bottom: 1px solid #ecf0f1;
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .order-item-img {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            object-fit: cover;
            background: #ecf0f1;
            flex-shrink: 0;
        }

        .order-item-info {
            flex: 1;
        }

        .order-item-info h6 {
            margin: 0 0 5px 0;
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.95rem;
        }

        .order-item-info small {
            color: #7f8c8d;
        }

        .order-item-price {
            font-weight: 700;
            color: #2c3e50;
            white-space: nowrap;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #ecf0f1;
        }

        .summary-row.total {
            margin-top: 20px;
            margin-bottom: 0;
            padding-top: 20px;
            padding-bottom: 0;
            border-top: 2px solid #667eea;
            border-bottom: none;
            font-size: 1.2rem;
            font-weight: 700;
        }

        .summary-row.total .value {
            color: #e74c3c;
        }

        .btn-place-order {
            background: var(--success-gradient);
            border: none;
            color: white;
            padding: 15px;
            font-size: 1.1rem;
            border-radius: 10px;
            width: 100%;
            font-weight: 700;
            margin-top: 20px;
            transition: all 0.3s ease;
        }
        .btn-place-order:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(39, 174, 96, 0.3);
            color: white;
        }

        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .step {
            flex: 1;
            min-width: 120px;
            text-align: center;
            padding: 15px;
            position: relative;
        }

        .step.active {
            color: #667eea;
            font-weight: 700;
        }

        .step-number {
            width: 45px;
            height: 45px;
            background: #ecf0f1;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            font-weight: 700;
            color: #2c3e50;
        }

        .step.active .step-number {
            background: var(--primary-gradient);
            color: white;
        }

        @media (max-width: 768px) {
            .checkout-header h1 {
                font-size: 1.8rem;
            }
            .checkout-form, .order-summary {
                padding: 20px;
            }
            .shipping-method-group, .payment-method-group {
                grid-template-columns: 1fr;
            }
            .order-summary {
                position: static;
                margin-top: 30px;
            }
            .step {
                min-width: 100px;
                padding: 10px;
                font-size: 0.9rem;
            }
        }
            width: 100%;
        }
        .btn-place-order:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.4);
        }
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .step {
            flex: 1;
            text-align: center;
            padding: 10px;
            position: relative;
        }
        .step.active {
            color: #27ae60;
            font-weight: bold;
        }
        .step-number {
            width: 40px;
            height: 40px;
            background: #ecf0f1;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }
        .step.active .step-number {
            background: #27ae60;
            color: white;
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
                    <li class="nav-item"><a class="nav-link" href="cart.php">Keranjang</a></li>
                    <li class="nav-item"><span class="nav-link"><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></span></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="checkout-header">
        <h1><i class="fas fa-credit-card"></i> Checkout</h1>
        <p class="lead">Lengkapi data pengiriman Anda</p>
    </div>

    <div class="container my-5">
        <?php echo $message; ?>
        
        <div class="step-indicator">
            <div class="step">
                <div class="step-number">1</div>
                <div>Keranjang</div>
            </div>
            <div class="step active">
                <div class="step-number">2</div>
                <div>Checkout</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div>Selesai</div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-7">
                <div class="checkout-form">
                    <h4 class="mb-4"><i class="fas fa-user"></i> Informasi Pengiriman</h4>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        
                        <div class="mb-4">
                            <h4 class="section-title"><i class="fas fa-map-marker-alt"></i> Alamat Pengiriman</h4>
                            
                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap *</label>
                                <input type="text" name="full_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">No. Telepon *</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Alamat Lengkap *</label>
                                <textarea name="address" class="form-control" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Kota *</label>
                                    <input type="text" name="city" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kode Pos *</label>
                                    <input type="text" name="postal_code" class="form-control" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h4 class="section-title"><i class="fas fa-truck"></i> Metode Pengiriman</h4>
                            <p class="text-muted mb-3">Pilih metode pengiriman yang sesuai dengan kebutuhan Anda</p>
                            
                            <div class="shipping-method-group">
                                <label class="shipping-card">
                                    <input type="radio" name="shipping_method" value="standard" checked>
                                    <div class="shipping-card-content">
                                        <i class="fas fa-box"></i>
                                        <h5>Standar</h5>
                                        <div class="description">3-5 hari kerja</div>
                                        <div class="price" data-cost="25000">Rp 25.000</div>
                                    </div>
                                </label>

                                <label class="shipping-card">
                                    <input type="radio" name="shipping_method" value="express">
                                    <div class="shipping-card-content">
                                        <i class="fas fa-bolt"></i>
                                        <h5>Express</h5>
                                        <div class="description">1-2 hari kerja</div>
                                        <div class="price" data-cost="50000">Rp 50.000</div>
                                    </div>
                                </label>

                                <label class="shipping-card">
                                    <input type="radio" name="shipping_method" value="same_day">
                                    <div class="shipping-card-content">
                                        <i class="fas fa-rocket"></i>
                                        <h5>Same Day</h5>
                                        <div class="description">Hari yang sama</div>
                                        <div class="price" data-cost="100000">Rp 100.000</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h4 class="section-title"><i class="fas fa-credit-card"></i> Metode Pembayaran</h4>
                            <p class="text-muted mb-3">Pilih metode pembayaran yang tersedia</p>
                            
                            <div class="payment-method-group">
                                <label class="payment-card">
                                    <input type="radio" name="payment_method" value="qris" checked>
                                    <div class="payment-card-content">
                                        <i class="fas fa-qrcode"></i>
                                        <h5>QRIS</h5>
                                        <div class="desc">Scan QR Code</div>
                                    </div>
                                </label>

                                <label class="payment-card">
                                    <input type="radio" name="payment_method" value="briva">
                                    <div class="payment-card-content">
                                        <i class="fas fa-bank"></i>
                                        <h5>BRIVA</h5>
                                        <div class="desc">Virtual Account</div>
                                    </div>
                                </label>

                                <label class="payment-card">
                                    <input type="radio" name="payment_method" value="dana">
                                    <div class="payment-card-content">
                                        <i class="fas fa-wallet"></i>
                                        <h5>DANA</h5>
                                        <div class="desc">E-Wallet</div>
                                    </div>
                                </label>

                                <label class="payment-card">
                                    <input type="radio" name="payment_method" value="shopeepay">
                                    <div class="payment-card-content">
                                        <i class="fas fa-mobile-alt"></i>
                                        <h5>ShopeePay</h5>
                                        <div class="desc">E-Wallet</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-place-order">
                            <i class="fas fa-check-circle"></i> Buat Pesanan
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-md-5">
                <div class="order-summary">
                    <h4 class="mb-4"><i class="fas fa-receipt"></i> Ringkasan Pesanan</h4>
                    
                    <?php foreach($items_array as $item): 
                        $subtotal = $item['price'] * $item['quantity'];
                    ?>
                        <div class="order-item">
                            <?php if($item['image'] && file_exists($item['image'])): ?>
                                <img src="<?php echo BASE_URL . htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="order-item-img">
                            <?php else: ?>
                                <div class="order-item-img">
                                    <i class="fas fa-image" style="font-size: 2rem; color: #bdc3c7;"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="order-item-info">
                                <h6><?php echo htmlspecialchars($item['name']); ?></h6>
                                <small><?php echo format_rupiah($item['price']); ?> × <?php echo $item['quantity']; ?></small>
                            </div>
                            
                            <div class="order-item-price"><?php echo format_rupiah($subtotal); ?></div>
                        </div>
                    <?php endforeach; ?>

                    <div class="mt-3">
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span class="value" id="subtotal"><?php echo format_rupiah($total); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Ongkos Kirim</span>
                            <span class="value" id="shipping-cost">Rp 25.000</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total Pembayaran</span>
                            <span class="value" id="total-price"><?php echo format_rupiah($total + 25000); ?></span>
                        </div>
                    </div>

                    <div class="alert alert-info mt-4 mb-0">
                        <small>
                            <i class="fas fa-info-circle"></i> 
                            Pesanan Anda aman dan akan diproses setelah konfirmasi pembayaran.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Real-time shipping cost calculation
        const subtotalValue = <?php echo $total; ?>;
        const shippingMethods = document.querySelectorAll('input[name="shipping_method"]');
        const shippingCostDisplay = document.getElementById('shipping-cost');
        const totalPriceDisplay = document.getElementById('total-price');

        function updateTotal() {
            const selectedMethod = document.querySelector('input[name="shipping_method"]:checked');
            const shippingCard = selectedMethod.closest('.shipping-card').querySelector('.price');
            const shippingCost = parseInt(shippingCard.dataset.cost);
            
            const totalAmount = subtotalValue + shippingCost;
            
            shippingCostDisplay.textContent = 'Rp ' + shippingCost.toLocaleString('id-ID');
            totalPriceDisplay.textContent = 'Rp ' + totalAmount.toLocaleString('id-ID');
        }

        shippingMethods.forEach(method => {
            method.addEventListener('change', updateTotal);
        });

        // Initialize with default value
        updateTotal();
    </script>
</body>
</html>