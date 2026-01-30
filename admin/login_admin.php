<?php
require_once '../config.php';

// If already logged in as admin, go to dashboard
if(is_logged_in() && is_admin()) {
    redirect(BASE_URL . 'admin/');
}

// If logged in as regular user, force logout (cannot switch roles without explicit logout)
if(is_logged_in() && !is_admin()) {
    session_destroy();
    session_start();
    $_SESSION['message'] = 'Anda harus logout terlebih dahulu sebelum login sebagai admin.';
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = clean_input($_POST['username']);
    $password_input = $_POST['password'];
    $password = md5($password_input); // Tetap pakai md5 agar kompatibel dengan data lama

    // 0) Explicit default credential check: admin / admin123
    if($username === 'admin' && $password_input === 'admin123') {
        // Ambil data admin dari tabel admins jika tersedia
        $admin_q = mysqli_query($conn, "SELECT id, username, full_name FROM admins WHERE username = 'admin' LIMIT 1");
        if(mysqli_num_rows($admin_q) == 1) {
            $admin = mysqli_fetch_assoc($admin_q);
            $_SESSION['user_id'] = $admin['id'];
            $_SESSION['username'] = $admin['username'];
            $_SESSION['full_name'] = $admin['full_name'];
        } else {
            // Fallback session data
            $_SESSION['user_id'] = 0;
            $_SESSION['username'] = 'admin';
            $_SESSION['full_name'] = 'Administrator';
        }
        $_SESSION['role'] = 'admin';
        redirect(BASE_URL . 'admin/');
    }

    // 1) Cek di tabel admins (direkomendasikan)
    $stmt = mysqli_prepare($conn, "SELECT id, username, full_name, password FROM admins WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    if(mysqli_num_rows($res) == 1) {
        $admin = mysqli_fetch_assoc($res);
        // Password disimpan sebagai MD5 untuk kompatibilitas (lihat create_admin_table.sql)
        if($admin['password'] === $password) {
            $_SESSION['user_id'] = $admin['id'];
            $_SESSION['username'] = $admin['username'];
            $_SESSION['full_name'] = $admin['full_name'];
            $_SESSION['role'] = 'admin';

            redirect(BASE_URL . 'admin/');
        }
    }

    // 2) Fallback: cek users table (untuk kompatibilitas dengan sistem lama)
    $stmt2 = mysqli_prepare($conn, "SELECT id, username, full_name, role FROM users WHERE username = ? AND password = ? AND role = 'admin'");
    mysqli_stmt_bind_param($stmt2, "ss", $username, $password);
    mysqli_stmt_execute($stmt2);
    $res2 = mysqli_stmt_get_result($stmt2);

    if(mysqli_num_rows($res2) == 1) {
        $user = mysqli_fetch_assoc($res2);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];

        redirect(BASE_URL . 'admin/');
    } else {
        $error = 'Login admin gagal. Periksa username/password.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - BLESSTORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-container { background: white; border-radius: 20px; padding: 40px; box-shadow: 0 15px 35px rgba(0,0,0,0.2); max-width: 450px; width: 100%; }
        .logo { text-align: center; font-size: 3rem; color: #667eea; margin-bottom: 10px; }
        .login-title { text-align: center; color: #2c3e50; margin-bottom: 30px; font-weight: bold; }
        .form-control { border-radius: 10px; padding: 12px; border: 2px solid #e0e0e0; }
        .btn-login { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; border-radius: 10px; padding: 12px; font-weight: bold; color: white; width: 100%; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo"><i class="fas fa-user-shield"></i></div>
        <h2 class="login-title">Admin BLESSTORE</h2>

        <?php if($error): ?>
            <div class="alert alert-danger" role="alert"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control" name="username" placeholder="Username" required>
                </div>
            </div>
            <div class="mb-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" name="password" placeholder="Password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-login"><i class="fas fa-sign-in-alt"></i> Login Admin</button>
        </form>

        <hr class="my-4">
        <p class="text-center mb-0">Kembali ke <a href="../index.php" class="text-decoration-none">Home</a></p>
        <div class="alert alert-info mt-4 small" role="alert"><strong>Catatan:</strong> Gunakan akun admin untuk masuk di sini.</div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>