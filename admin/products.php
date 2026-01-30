<?php
require_once '../config.php';

if(!is_logged_in()) {
    redirect('login_admin.php');
}

if(!is_admin()) {
    redirect('../login_user.php');
}

$message = '';
$csrf_token = generate_csrf_token();

// Handle POST actions: delete or update
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Delete product via POST
    if(isset($_POST['delete_product'])) {
        if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            $message = '<div class="alert alert-danger">Token keamanan tidak valid.</div>';
        } else {
            $delete_id = (int) $_POST['product_id'];
            $prod_q = mysqli_query($conn, "SELECT image FROM products WHERE id = $delete_id");
            if(mysqli_num_rows($prod_q) > 0) {
                $prod = mysqli_fetch_assoc($prod_q);
                if($prod['image']) {
                    $imgPath = __DIR__ . '/../' . $prod['image'];
                    if(file_exists($imgPath)) @unlink($imgPath);
                }
                mysqli_query($conn, "DELETE FROM products WHERE id = $delete_id");
                $message = '<div class="alert alert-success">Produk berhasil dihapus.</div>';
            } else {
                $message = '<div class="alert alert-danger">Produk tidak ditemukan.</div>';
            }
        }
    }

    // Update product
    if(isset($_POST['update_product'])) {
        if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
            $message = '<div class="alert alert-danger">Token keamanan tidak valid.</div>';
        } else {
            $id = (int) $_POST['product_id'];
            $name = clean_input($_POST['name']);
            $description = clean_input($_POST['description']);
            $price = clean_input($_POST['price']);
            $stock = clean_input($_POST['stock']);
            $category_id = clean_input($_POST['category_id']);

            // Handle image replace
            $image = null;
            if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $image = upload_image($_FILES['image']);
                if(!$image) {
                    $message = '<div class="alert alert-danger">Gagal upload gambar!</div>';
                } else {
                    // hapus gambar lama
                    $old_q = mysqli_query($conn, "SELECT image FROM products WHERE id = $id");
                    if(mysqli_num_rows($old_q)) {
                        $old = mysqli_fetch_assoc($old_q);
                        if($old['image']) {
                            $oldPath = __DIR__ . '/../' . $old['image'];
                            if(file_exists($oldPath)) @unlink($oldPath);
                        }
                    }
                }
            }

            if($message == '') {
                $update_query = "UPDATE products SET name = '$name', description = '$description', price = $price, stock = $stock, category_id = $category_id";
                if($image !== null) $update_query .= ", image = '$image'";
                $update_query .= " WHERE id = $id";
                if(mysqli_query($conn, $update_query)) {
                    $message = '<div class="alert alert-success">Produk berhasil diupdate.</div>';
                    // Redirect to clear edit param
                    redirect('products.php');
                } else {
                    $message = '<div class="alert alert-danger">Gagal update produk: ' . mysqli_error($conn) . '</div>';
                }
            }
        }
    }
}

// Ambil semua produk
$products = mysqli_query($conn, "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Admin BLESSTORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Kelola Produk</h2>
            <a href="dashboard_admin.php" class="btn btn-secondary">Kembali ke Dashboard</a>
        </div>

        <?php echo $message; ?>

        <?php if(isset($_GET['edit'])):
            $edit_id = (int) $_GET['edit'];
            $edit_q = mysqli_query($conn, "SELECT * FROM products WHERE id = $edit_id LIMIT 1");
            if(mysqli_num_rows($edit_q) == 1):
                $edit = mysqli_fetch_assoc($edit_q);
        ?>
        <div class="card mb-4">
            <div class="card-body">
                <h5>Edit Produk #<?php echo $edit['id']; ?></h5>
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="product_id" value="<?php echo $edit['id']; ?>">
                    <div class="mb-3">
                        <label>Nama Produk</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($edit['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Deskripsi</label>
                        <textarea name="description" class="form-control"><?php echo htmlspecialchars($edit['description']); ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label>Harga</label>
                            <input type="number" name="price" step="0.01" class="form-control" value="<?php echo $edit['price']; ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Stok</label>
                            <input type="number" name="stock" class="form-control" value="<?php echo $edit['stock']; ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Kategori</label>
                            <select name="category_id" class="form-select" required>
                                <?php $cats = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC"); while($c = mysqli_fetch_assoc($cats)): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo ($c['id'] == $edit['category_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Gambar (upload baru untuk mengganti)</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <?php if($edit['image']): ?>
                            <img src="../<?php echo $edit['image']; ?>" alt="" style="height:100px; margin-top:8px;">
                        <?php endif; ?>
                    </div>
                    <button type="submit" name="update_product" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="products.php" class="btn btn-secondary">Batal</a>
                </form>
            </div>
        </div>
        <?php endif; endif; ?>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Gambar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($p = mysqli_fetch_assoc($products)): ?>
                    <tr>
                        <td><?php echo $p['id']; ?></td>
                        <td><?php echo htmlspecialchars($p['name']); ?></td>
                        <td><?php echo htmlspecialchars($p['category_name']); ?></td>
                        <td><?php echo format_rupiah($p['price']); ?></td>
                        <td><?php echo $p['stock']; ?></td>
                        <td>
                            <?php if($p['image']): ?>
                                <img src="../<?php echo $p['image']; ?>" alt="" style="height:50px;">
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="products.php?edit=<?php echo $p['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                            <form method="POST" action="" style="display:inline-block; margin-left:6px;">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                <button type="submit" name="delete_product" class="btn btn-sm btn-danger" onclick="return confirm('Hapus produk ini?');">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>