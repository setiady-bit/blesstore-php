<?php
require_once 'config.php';

require_customer_login();

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;

if(!$order_id) {
    redirect('index.php');
}

// Ambil order
$order_q = mysqli_query($conn, "SELECT * FROM orders WHERE id = $order_id AND user_id = $user_id");
if(mysqli_num_rows($order_q) == 0) {
    die('Order tidak ditemukan atau Anda tidak memiliki akses.');
}
$order = mysqli_fetch_assoc($order_q);

// Handle 'Saya sudah membayar' (user confirmation)
$message = '';
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $message = '<div class="alert alert-danger">Token keamanan tidak valid.</div>';
    } else {
        $oid = (int) $_POST['order_id'];
        mysqli_query($conn, "UPDATE orders SET payment_status = 'paid' WHERE id = $oid");
        mysqli_query($conn, "UPDATE orders SET status = 'processing' WHERE id = $oid AND status = 'pending'");
        $_SESSION['flash'] = '<div class="alert alert-success">Terima kasih! Pembayaran telah dicatat. Kami akan memproses pesanan Anda.</div>';
        redirect('orders.php');
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instruksi Pembayaran - BLESSTORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Limit QR image size so it fits nicely on desktop and mobile */
        .qris-img { max-width: 300px; width: 100%; height: auto; display: block; margin: 0 auto; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-store"></i> BLESSTORE</a>
    </div>
</nav>

<div class="container my-5">
    <h3>Instruksi Pembayaran</h3>
    <p>Order #: <strong>#<?php echo $order['id']; ?></strong></p>
    <p>Total: <strong><?php echo format_rupiah($order['total_amount']); ?></strong></p>

    <?php if($order['payment_method'] === 'briva'): ?>
        <div class="card p-3">
            <h5>BRIVA (Virtual Account)</h5>
            <p>Silakan transfer sejumlah <strong><?php echo format_rupiah($order['total_amount']); ?></strong> ke nomor Virtual Account berikut:</p>
            <?php $va = $order['payment_reference'] ? $order['payment_reference'] : (defined('BRIVA_ACCOUNT') ? BRIVA_ACCOUNT : ''); ?>
            <?php if($va): ?>
                <h4 class="text-monospace"><?php echo htmlspecialchars($va); ?></h4>
                <p>Bank: BRI (BRIVA). Gunakan nominal PAS untuk memudahkan rekonsiliasi.</p>
            <?php else: ?>
                <div class="alert alert-warning">Nomor VA belum tersedia. Silakan hubungi admin.</div>
            <?php endif; ?>
        </div>
    <?php elseif($order['payment_method'] === 'qris'): ?>
        <div class="card p-3">
            <h5>QRIS</h5>
            <p>Scan QR berikut menggunakan aplikasi e-wallet Anda (DANA, OVO, ShopeePay, dll.) dan bayar sebesar <strong><?php echo format_rupiah($order['total_amount']); ?></strong>.</p>
            <?php
                // If payment_reference points to an uploaded image, show it; else if default QRIS image exists use it; else generate QR from payload
                $qr_path = '';
                if(!empty($order['payment_reference']) && file_exists(__DIR__ . '/' . $order['payment_reference'])) {
                    $qr_path = BASE_URL . $order['payment_reference'];
                } elseif(defined('QRIS_IMAGE') && QRIS_IMAGE && file_exists(__DIR__ . '/' . QRIS_IMAGE)) {
                    $qr_path = BASE_URL . QRIS_IMAGE;
                } else {
                    $qr_path = generate_qr_image_url($order['payment_reference'] ?? "BLESSTORE|ORDER:{$order['id']}|AMOUNT:{$order['total_amount']}");
                }
            ?>
            <img src="<?php echo $qr_path; ?>" alt="QR Pembayaran" class="img-fluid qris-img">
            <p class="mt-2"><small>Jika QR tidak bisa dipakai karena ini lingkungan pengembangan, gunakan metode manual yang tersedia atau hubungi admin.</small></p>
        </div>
    <?php elseif(in_array($order['payment_method'], ['dana','shopeepay'])): ?>
        <div class="card p-3">
            <h5><?php echo strtoupper($order['payment_method']); ?> (E-Wallet)</h5>
            <p>Silakan bayar ke merchant berikut sesuai nominal <strong><?php echo format_rupiah($order['total_amount']); ?></strong>:</p>
            <?php $merchant = $order['payment_reference'] ? $order['payment_reference'] : (strtoupper($order['payment_method']) === 'DANA' ? DANA_MERCHANT : SHOPEEPAY_MERCHANT); ?>
            <?php if($merchant): ?>
                <p><strong><?php echo htmlspecialchars($merchant); ?></strong></p>
                <?php $link = generate_ewallet_deeplink($order['payment_method'], $order['total_amount'], $order['id']); ?>
                <?php if($link): ?>
                    <a class="btn btn-primary" href="<?php echo $link; ?>">Buka <?php echo strtoupper($order['payment_method']); ?></a>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-warning">Merchant e-wallet belum dikonfigurasi. Silakan hubungi admin.</div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">Metode pembayaran tidak diketahui. Silakan hubungi admin.</div>
    <?php endif; ?>

    <div class="mt-4">
        <?php if($order['payment_status'] !== 'paid'): ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                <button type="submit" name="confirm_payment" class="btn btn-success">Saya sudah membayar</button>
            </form>
        <?php else: ?>
            <div class="alert alert-success">Pembayaran sudah diterima.</div>
        <?php endif; ?>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>