<?php
require_once 'config.php';

require_customer_login();

$user_id = $_SESSION['user_id'];

// Ambil riwayat pesanan
$orders_query = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC";
$orders = mysqli_query($conn, $orders_query);

$success_message = '';
if(isset($_SESSION['order_success'])) {
    $success_message = $_SESSION['order_success'];
    unset($_SESSION['order_success']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - BLESSTORE</title>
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
        .orders-header {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            padding: 60px 0;
            text-align: center;
        }
        .order-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }
        .order-id {
            font-size: 1.2rem;
            font-weight: bold;
            color: #2c3e50;
        }
        .badge-pending {
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }
        .badge-processing {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }
        .badge-shipped {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
        }
        .badge-delivered {
            background: linear-gradient(135deg, #27ae60, #229954);
        }
        .badge-cancelled {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
        .order-item-row {
            padding: 10px 0;
            border-bottom: 1px solid #ecf0f1;
        }
        .btn-detail {
            background: linear-gradient(135deg, #3498db, #2980b9);
            border: none;
            color: white;
        }
        .empty-orders {
            text-align: center;
            padding: 100px 0;
        }
        .empty-orders i {
            font-size: 5rem;
            color: #bdc3c7;
            margin-bottom: 20px;
        }
        /* Notification toast styles */
        .notification-toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            border-left: 4px solid #27ae60;
            border-radius: 5px;
            padding: 15px 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 9999;
            min-width: 300px;
            animation: slideIn 0.3s ease-in-out;
        }
        @keyframes slideIn {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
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

    <div class="orders-header">
        <h1><i class="fas fa-box"></i> Riwayat Pesanan</h1>
        <p class="lead">Pantau status pesanan Anda</p>
    </div>

    <div class="container my-5">
        <?php if($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if(mysqli_num_rows($orders) > 0): ?>
            <?php while($order = mysqli_fetch_assoc($orders)): 
                // Ambil detail items
                $order_id = $order['id'];
                $items_query = "SELECT oi.*, p.name 
                               FROM order_items oi 
                               JOIN products p ON oi.product_id = p.id 
                               WHERE oi.order_id = $order_id";
                $items = mysqli_query($conn, $items_query);
                
                // Status badge class
                $status_class = 'badge-' . $order['status'];
                $status_text = [
                    'pending' => 'Menunggu Konfirmasi',
                    'processing' => 'Diproses',
                    'shipped' => 'Dikirim',
                    'delivered' => 'Selesai',
                    'cancelled' => 'Dibatalkan'
                ];
            ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <div class="order-id">
                                <i class="fas fa-receipt"></i> Order #<?php echo $order['id']; ?>
                            </div>
                            <small class="text-muted">
                                <i class="far fa-calendar"></i> 
                                <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?>
                            </small>
                        </div>
                        <span class="badge <?php echo $status_class; ?> fs-6">
                            <?php echo $status_text[$order['status']]; ?>
                        </span>
                    </div>

                    <div class="mb-3">
                        <strong><i class="fas fa-map-marker-alt"></i> Alamat Pengiriman:</strong><br>
                        <span class="text-muted"><?php echo $order['shipping_address']; ?></span>
                    </div>

                    <div class="mb-3">
                        <strong><i class="fas fa-list"></i> Item Pesanan:</strong>
                        <?php while($item = mysqli_fetch_assoc($items)): ?>
                            <div class="order-item-row">
                                <div class="d-flex justify-content-between">
                                    <span><?php echo $item['name']; ?> (x<?php echo $item['quantity']; ?>)</span>
                                    <strong><?php echo format_rupiah($item['price'] * $item['quantity']); ?></strong>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">
                                Total: <span class="text-danger"><?php echo format_rupiah($order['total_amount']); ?></span>
                            </h5>
                        </div>
                        <button class="btn btn-detail" data-bs-toggle="modal" data-bs-target="#orderModal<?php echo $order['id']; ?>">
                            <i class="fas fa-eye"></i> Lihat Detail
                        </button>
                    </div>
                </div>

                <!-- Modal Detail -->
                <div class="modal fade" id="orderModal<?php echo $order['id']; ?>" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Detail Order #<?php echo $order['id']; ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Status:</strong><br>
                                        <span class="badge <?php echo $status_class; ?>">
                                            <?php echo $status_text[$order['status']]; ?>
                                        </span>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Tanggal Order:</strong><br>
                                        <?php echo date('d M Y H:i', strtotime($order['created_at'])); ?>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <strong>Alamat Pengiriman:</strong><br>
                                    <?php echo $order['shipping_address']; ?>
                                </div>
                                <div class="mb-3">
                                    <strong>Total Pembayaran:</strong><br>
                                    <h4 class="text-danger"><?php echo format_rupiah($order['total_amount']); ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-orders">
                <i class="fas fa-box-open"></i>
                <h3>Belum Ada Pesanan</h3>
                <p class="text-muted">Anda belum melakukan pemesanan apapun</p>
                <a href="products.php" class="btn btn-primary btn-lg mt-3">
                    <i class="fas fa-shopping-bag"></i> Mulai Belanja
                </a>
            </div>
        <?php endif; ?>
    </div>

    <div id="notificationContainer"></div>
    <audio id="notificationSound" preload="auto">
        <source src="data:audio/wav;base64,UklGRiYAAABXQVZFZm10IBAAAAABAAEAQB8AAAB9AAACABAAZGF0YQIAAAAAAA==" type="audio/wav">
    </audio>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Order status notification system with different sounds
        let orderStatusCache = {};
        let notificationEnabled = true;

        // Play different notification sounds based on status
        function playStatusSound(status) {
            try {
                const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                
                if(status === 'processing') {
                    // Single beep for processing
                    playBeep(audioContext, 600, 0.3);
                } else if(status === 'shipped') {
                    // Double beep for shipped
                    playBeep(audioContext, 700, 0.25);
                    setTimeout(() => playBeep(audioContext, 700, 0.25), 200);
                } else if(status === 'delivered') {
                    // Success sound: ascending notes for delivered
                    playBeep(audioContext, 523, 0.2);  // C5
                    setTimeout(() => playBeep(audioContext, 659, 0.2), 150); // E5
                    setTimeout(() => playBeep(audioContext, 784, 0.3), 300); // G5
                } else if(status === 'cancelled') {
                    // Warning sound: descending notes
                    playBeep(audioContext, 800, 0.2);
                    setTimeout(() => playBeep(audioContext, 600, 0.3), 150);
                } else {
                    // Default: single beep
                    playBeep(audioContext, 500, 0.3);
                }
            } catch(e) {
                console.log('Audio not available');
            }
        }

        // Helper function to create beep
        function playBeep(audioContext, frequency, duration) {
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            oscillator.frequency.value = frequency;
            oscillator.type = 'sine';
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + duration);
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + duration);
        }

        // Show toast notification
        function showNotification(title, message, type = 'info') {
            const container = document.getElementById('notificationContainer');
            const toast = document.createElement('div');
            toast.className = 'notification-toast';
            
            let icon = '<i class="fas fa-info-circle"></i>';
            let color = '#3498db';
            if(type === 'success') {
                icon = '<i class="fas fa-check-circle"></i>';
                color = '#27ae60';
            } else if(type === 'warning') {
                icon = '<i class="fas fa-exclamation-circle"></i>';
                color = '#f39c12';
            }
            
            toast.style.borderLeftColor = color;
            toast.innerHTML = `
                <div style="display: flex; align-items: start; gap: 10px;">
                    <div>${icon}</div>
                    <div>
                        <strong>${title}</strong><br>
                        <small>${message}</small>
                    </div>
                </div>
            `;
            
            container.appendChild(toast);
            
            // Remove after 4 seconds
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease-in-out';
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }

        // Poll for order updates
        function checkOrderUpdates() {
            fetch('api/get_order_updates.php')
                .then(r => r.json())
                .then(data => {
                    if(!data.success) return;
                    
                    data.orders.forEach(order => {
                        const orderId = order.id;
                        const currentStatus = order.status;
                        
                        // Check if status changed
                        if(orderStatusCache[orderId] && orderStatusCache[orderId] !== currentStatus) {
                            const statusLabels = {
                                'pending': 'Menunggu Konfirmasi',
                                'processing': 'Sedang Diproses',
                                'shipped': 'Sedang Dikirim',
                                'delivered': 'Sudah Sampai',
                                'cancelled': 'Dibatalkan'
                            };
                            
                            // Play appropriate sound for status
                            playStatusSound(currentStatus);
                            
                            // Show notification
                            showNotification(
                                'Pesanan Diupdate',
                                `Order #${orderId} sekarang: ${statusLabels[currentStatus] || currentStatus}`,
                                currentStatus === 'delivered' ? 'success' : (currentStatus === 'cancelled' ? 'warning' : 'info')
                            );
                        }
                        orderStatusCache[orderId] = currentStatus;
                    });
                })
                .catch(e => console.log('Error checking updates:', e));
        }

        // Start polling on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Initial load to cache current statuses
            checkOrderUpdates();
            
            // Poll every 30 seconds
            setInterval(checkOrderUpdates, 30000);
        });
    </script>