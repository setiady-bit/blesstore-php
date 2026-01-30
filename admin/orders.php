<?php
require_once '../config.php';

if(!is_logged_in()) {
    redirect('login_admin.php');
}

if(!is_admin()) {
    redirect('../login_user.php');
}

$message = '';
// Handle status updates from admin orders page
// Ensure payment columns exist
ensure_order_payment_columns();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['update_order_status'])) {
        if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            $message = '<div class="alert alert-danger">Token keamanan tidak valid.</div>';
        } else {
            $order_id = (int) $_POST['order_id'];
            $status = clean_input($_POST['status']);
            $allowed = ['pending','processing','shipped','delivered','cancelled'];
            if(in_array($status, $allowed)) {
                mysqli_query($conn, "UPDATE orders SET status = '$status' WHERE id = $order_id");
                $_SESSION['flash'] = '<div class="alert alert-success">Status pesanan berhasil diperbarui.</div>';
                redirect('orders.php');
            } else {
                $message = '<div class="alert alert-danger">Status tidak valid.</div>';
            }
        }
    } elseif(isset($_POST['quick_process'])) {
        if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            $message = '<div class="alert alert-danger">Token keamanan tidak valid.</div>';
        } else {
            $order_id = (int) $_POST['order_id'];
            mysqli_query($conn, "UPDATE orders SET status = 'processing' WHERE id = $order_id");
            $_SESSION['flash'] = '<div class="alert alert-success">Pesanan diproses.</div>';
            redirect('orders.php');
        }
    } elseif(isset($_POST['mark_paid'])) {
        if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            $message = '<div class="alert alert-danger">Token keamanan tidak valid.</div>';
        } else {
            $order_id = (int) $_POST['order_id'];
            mysqli_query($conn, "UPDATE orders SET payment_status = 'paid' WHERE id = $order_id");
            $_SESSION['flash'] = '<div class="alert alert-success">Pesanan ditandai sudah dibayar.</div>';
            redirect('orders.php');
        }
    }
}

// Filter: by status (default pending)
$allowed_filters = ['pending','processing','shipped','delivered','cancelled','all'];
$status_filter = 'pending';
if(isset($_GET['status']) && in_array($_GET['status'], $allowed_filters)) {
    $status_filter = $_GET['status'];
}

if($status_filter === 'all') {
    $orders_query = "SELECT o.*, u.full_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC";
} else {
    $orders_query = "SELECT o.*, u.full_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.status = '$status_filter' ORDER BY o.created_at DESC";
}

$orders = mysqli_query($conn, $orders_query);
$csrf_token = generate_csrf_token();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Pesanan - Admin - BLESSTORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-store"></i> Admin Dashboard</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="products.php">Kelola Produk</a></li>
                    <li class="nav-item"><a class="nav-link active" href="orders.php">Kelola Pesanan</a></li>
                    <li class="nav-item"><a class="nav-link" href="users.php">Daftar Pengguna</a></li>
                    <li class="nav-item"><span class="nav-link"><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></span></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h1>Kelola Pesanan</h1>
        <p class="lead">Kelola pesanan masuk dan update status pesanan di sini.</p>

        <?php if(isset($_SESSION['flash'])) { echo $_SESSION['flash']; unset($_SESSION['flash']); } ?>
        <?php if($message != '') { echo $message; } ?>

        <div class="mb-3">
            <div class="btn-group" role="group">
                <a href="orders.php?status=all" class="btn btn-outline-secondary<?php echo $status_filter==='all' ? ' active' : ''; ?>">Semua</a>
                <a href="orders.php?status=pending" class="btn btn-outline-secondary<?php echo $status_filter==='pending' ? ' active' : ''; ?>">Pending</a>
                <a href="orders.php?status=processing" class="btn btn-outline-secondary<?php echo $status_filter==='processing' ? ' active' : ''; ?>">Processing</a>
                <a href="orders.php?status=shipped" class="btn btn-outline-secondary<?php echo $status_filter==='shipped' ? ' active' : ''; ?>">Shipped</a>
                <a href="orders.php?status=delivered" class="btn btn-outline-secondary<?php echo $status_filter==='delivered' ? ' active' : ''; ?>">Delivered</a>
                <a href="orders.php?status=cancelled" class="btn btn-outline-secondary<?php echo $status_filter==='cancelled' ? ' active' : ''; ?>">Cancelled</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Metode</th>
                        <th>Pembayaran</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($orders) == 0): ?>
                        <tr><td colspan="8" class="text-center">Tidak ada pesanan.</td></tr>
                    <?php else: ?>
                        <?php while($o = mysqli_fetch_assoc($orders)): ?>
                            <tr>
                                <td>#<?php echo $o['id']; ?></td>
                                <td><?php echo htmlspecialchars($o['full_name']); ?></td>
                                <td><?php echo format_rupiah($o['total_amount']); ?></td>
                                <td><?php echo htmlspecialchars($o['payment_method'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($o['payment_status'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($o['status']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($o['created_at'])); ?></td>
                                <td>
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                        <select name="status" class="form-select form-select-sm d-inline-block" style="width:auto; display:inline-block;">
                                            <option value="pending" <?php echo $o['status']==='pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="processing" <?php echo $o['status']==='processing' ? 'selected' : ''; ?>>Processing</option>
                                            <option value="shipped" <?php echo $o['status']==='shipped' ? 'selected' : ''; ?>>Shipped</option>
                                            <option value="delivered" <?php echo $o['status']==='delivered' ? 'selected' : ''; ?>>Delivered</option>
                                            <option value="cancelled" <?php echo $o['status']==='cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <button type="submit" name="update_order_status" class="btn btn-sm btn-success">Update</button>
                                    </form>
                                    <form method="POST" style="display:inline-block; margin-left:6px;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                        <button type="submit" name="quick_process" class="btn btn-sm btn-warning" onclick="return confirm('Tandai pesanan sebagai diproses?');">Proses</button>
                                    </form>
                                    <?php if(($o['payment_status'] ?? '') !== 'paid'): ?>
                                    <form method="POST" style="display:inline-block; margin-left:6px;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                        <button type="submit" name="mark_paid" class="btn btn-sm btn-success">Tandai Lunas</button>
                                    </form>
                                    <?php endif; ?>
                                    <a href="orders.php?view=<?php echo $o['id']; ?>" class="btn btn-sm btn-primary" style="margin-left:6px;">Lihat Detail</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>