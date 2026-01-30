<?php
require_once '../config.php';

if(!is_logged_in()) {
    redirect('login_admin.php');
}

if(!is_admin()) {
    redirect('../login_user.php');
}

$message = '';
// Handle delete user
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_user'])) {
    if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $message = '<div class="alert alert-danger">Token keamanan tidak valid.</div>';
    } else {
        $user_id = (int) $_POST['user_id'];

        // Prevent deleting yourself
        if($user_id === (int) $_SESSION['user_id']) {
            $message = '<div class="alert alert-danger">Anda tidak dapat menghapus akun yang sedang login.</div>';
        } else {
            $user_res = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
            if(mysqli_num_rows($user_res) == 0) {
                $message = '<div class="alert alert-danger">Pengguna tidak ditemukan.</div>';
            } else {
                $user = mysqli_fetch_assoc($user_res);
                // Do not allow deleting admin accounts
                if(isset($user['role']) && $user['role'] === 'admin') {
                    $message = '<div class="alert alert-danger">Tidak diperbolehkan menghapus akun admin.</div>';
                } else {
                    // Begin transaction and delete related data (order_items, orders, cart)
                    mysqli_begin_transaction($conn);
                    try {
                        // Delete order items for user's orders
                        $orders_q = mysqli_query($conn, "SELECT id FROM orders WHERE user_id = $user_id");
                        while($or = mysqli_fetch_assoc($orders_q)) {
                            $oid = (int) $or['id'];
                            mysqli_query($conn, "DELETE FROM order_items WHERE order_id = $oid");
                        }

                        // Delete orders
                        mysqli_query($conn, "DELETE FROM orders WHERE user_id = $user_id");
                        // Delete cart
                        mysqli_query($conn, "DELETE FROM cart WHERE user_id = $user_id");
                        // Finally delete the user
                        mysqli_query($conn, "DELETE FROM users WHERE id = $user_id");

                        mysqli_commit($conn);
                        $_SESSION['flash'] = '<div class="alert alert-success">Akun pengguna berhasil dihapus.</div>';
                        redirect('users.php');
                    } catch (Exception $e) {
                        mysqli_rollback($conn);
                        $message = '<div class="alert alert-danger">Gagal menghapus akun: '.mysqli_error($conn).'</div>';
                    }
                }
            }
        }
    }
}

$csrf_token = generate_csrf_token();

$users = mysqli_query($conn, "SELECT id, username, full_name, email, phone, role, created_at FROM users ORDER BY created_at DESC");

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Pengguna - Admin - BLESSTORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-store"></i> Admin Dashboard</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="products.php">Kelola Produk</a></li>
                    <li class="nav-item"><a class="nav-link" href="orders.php">Kelola Pesanan</a></li>
                    <li class="nav-item"><a class="nav-link active" href="users.php">Daftar Pengguna</a></li>
                    <li class="nav-item"><span class="nav-link"><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?></span></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h1>Daftar Pengguna</h1>
        <p class="lead">Kelola akun pengguna terdaftar. Hapus akun pelanggan jika diperlukan.</p>

        <?php if(isset($_SESSION['flash'])) { echo $_SESSION['flash']; unset($_SESSION['flash']); } ?>
        <?php if($message != '') { echo $message; } ?>

        <div class="table-responsive mt-3">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Role</th>
                        <th>Tanggal Daftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($users) == 0): ?>
                        <tr><td colspan="8" class="text-center">Belum ada pengguna.</td></tr>
                    <?php else: ?>
                        <?php while($u = mysqli_fetch_assoc($users)): ?>
                            <tr>
                                <td>#<?php echo $u['id']; ?></td>
                                <td><?php echo htmlspecialchars($u['username']); ?></td>
                                <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td><?php echo htmlspecialchars($u['phone']); ?></td>
                                <td><?php echo htmlspecialchars($u['role']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($u['created_at'])); ?></td>
                                <td>
                                    <?php if($u['role'] !== 'admin'): ?>
                                        <form method="POST" onsubmit="return confirm('Yakin ingin menghapus akun ini? Semua data terkait (pesanan, keranjang) akan dihapus.')">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" name="delete_user" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">Tidak boleh</span>
                                    <?php endif; ?>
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