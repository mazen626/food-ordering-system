<?php
session_start();
require_once 'db.php';
$statuses = ['pending', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];
$isAdmin = !empty($_SESSION['is_admin']);
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'login') {
        if (($_POST['username'] ?? '') === 'admin' && ($_POST['password'] ?? '') === 'admin123') {
            $_SESSION['is_admin'] = true;
            header('Location: admin.php'); exit;
        }
        $msg = 'Invalid credentials.';
    } elseif ($act === 'logout') {
        unset($_SESSION['is_admin']);
        header('Location: admin.php'); exit;
    } elseif ($isAdmin) {
        if ($act === 'save_item') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $cat = trim($_POST['category'] ?? '');
            $desc = trim($_POST['description'] ?? '');
            $price = (float)($_POST['price'] ?? 0);
                try {
                if ($id > 0) {
                    $s = mysqli_prepare($conn, "UPDATE menu_items SET name=?, description=?, price=?, category=? WHERE id=?");
                    mysqli_stmt_bind_param($s, "ssdsi", $name, $desc, $price, $cat, $id);
                } else {
                    $s = mysqli_prepare($conn, "INSERT INTO menu_items (name, description, price, category) VALUES (?, ?, ?, ?)");
                    mysqli_stmt_bind_param($s, "ssds", $name, $desc, $price, $cat);
                }
                mysqli_stmt_execute($s);
            } catch (mysqli_sql_exception $e) {
                $msg = "Could not save item: " . $e->getMessage();
            }
        } elseif ($act === 'delete_item') {
            try {
                $s = mysqli_prepare($conn, "DELETE FROM menu_items WHERE id=?");
                $id = (int)$_POST['id'];
                mysqli_stmt_bind_param($s, "i", $id);
                mysqli_stmt_execute($s);
            } catch (mysqli_sql_exception $e) { $msg = 'Cannot delete item linked to an order.'; }
        } elseif ($act === 'status' && in_array($_POST['status'] ?? '', $statuses, true)) {
            $s = mysqli_prepare($conn, "UPDATE orders SET status=? WHERE id=?");
            $id = (int)$_POST['id'];
            mysqli_stmt_bind_param($s, "si", $_POST['status'], $id);
            mysqli_stmt_execute($s);
        }
        if (!$msg) { header('Location: admin.php'); exit; }
    }
}

$edit = ($isAdmin && isset($_GET['edit'])) ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM menu_items WHERE id=" . (int)$_GET['edit'])) : null;
$pageTitle = 'QuickBite - Admin';
require_once 'includes/header.php';
?>
<div class="container py-5">
    <?php if ($msg): ?><div class="alert alert-danger"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <?php if (!$isAdmin): ?>
        <form method="POST" class="card menu-card p-4 mx-auto" style="max-width:400px;">
            <input type="hidden" name="action" value="login">
            <h3 class="fw-bold mb-3 text-center">Admin Login</h3>
            <input type="text" name="username" class="form-control mb-3" placeholder="Username (admin)" required>
            <input type="password" name="password" class="form-control mb-3" placeholder="Password (admin123)" required>
            <button class="btn btn-brand w-100 rounded-pill">Sign In</button>
        </form>
    <?php else: ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0">Admin Panel</h2>
            <form method="POST"><button name="action" value="logout" class="btn btn-outline-secondary btn-sm">Logout</button></form>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-lg-4">
                <form method="POST" class="card menu-card p-4">
                    <input type="hidden" name="action" value="save_item">
                    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
                    <h5 class="fw-bold mb-3"><?= $edit ? 'Edit Item' : 'Add Item' ?></h5>
                    <input type="text" name="name" class="form-control mb-2" placeholder="Name" value="<?= htmlspecialchars($edit['name'] ?? '') ?>" required>
                    <input type="text" name="category" class="form-control mb-2" placeholder="Category" value="<?= htmlspecialchars($edit['category'] ?? '') ?>" required>
                    <input type="number" step="0.01" name="price" class="form-control mb-2" placeholder="Price" value="<?= htmlspecialchars($edit['price'] ?? '') ?>" required>
                    <textarea name="description" class="form-control mb-3" placeholder="Description"><?= htmlspecialchars($edit['description'] ?? '') ?></textarea>
                    <button class="btn btn-brand w-100 rounded-pill"><?= $edit ? 'Update' : 'Add' ?></button>
                </form>
            </div>
            <div class="col-lg-8">
                <div class="card menu-card table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-3">Item</th><th>Category</th><th>Price</th><th class="text-end pe-3">Actions</th></tr></thead>
                        <tbody>
                        <?php $res = mysqli_query($conn, "SELECT * FROM menu_items ORDER BY id DESC"); while ($r = mysqli_fetch_assoc($res)): ?>
                            <tr>
                                <td class="ps-3 fw-semibold"><?= htmlspecialchars($r['name']) ?></td>
                                <td><?= htmlspecialchars($r['category']) ?></td>
                                <td><?= number_format($r['price'], 2) ?> SAR</td>
                                <td class="text-end pe-3">
                                    <a href="admin.php?edit=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete?')">
                                        <input type="hidden" name="action" value="delete_item">
                                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card menu-card table-responsive">
            <div class="card-header bg-white fw-bold">Orders</div>
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th class="ps-3">#</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php $ord = mysqli_query($conn, "SELECT * FROM orders ORDER BY id DESC"); while ($o = mysqli_fetch_assoc($ord)): ?>
                    <tr>
                        <td class="ps-3 fw-bold">#<?= $o['id'] ?></td>
                        <td><?= htmlspecialchars($o['customer_name']) ?> (<?= htmlspecialchars($o['customer_phone']) ?>)</td>
                        <td><?= number_format($o['total'], 2) ?> SAR</td>
                        <td>
                            <form method="POST" class="d-flex gap-2">
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="id" value="<?= $o['id'] ?>">
                                <select name="status" class="form-select form-select-sm w-auto">
                                    <?php foreach ($statuses as $st): ?>
                                        <option value="<?= $st ?>" <?= $st === $o['status'] ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-brand">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
