<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$error = '';

/* Handle cart actions */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // Add is kept compatible with existing menu forms.
    if ($action !== 'add') {
        $token = $_POST['csrf_token'] ?? '';

        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            die('Invalid request. Please refresh the page.');
        }
    }

    if ($action === 'add') {

        $item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);

        if ($item_id && $item_id > 0) {
            $stmt = $conn->prepare(
                "SELECT id FROM menu_items WHERE id = ?"
            );

            $stmt->bind_param("i", $item_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                if (!isset($_SESSION['cart'][$item_id])) {
                    $_SESSION['cart'][$item_id] = 1;
                } else {
                    $_SESSION['cart'][$item_id]++;
                }
            }

            $stmt->close();
        }

        header("Location: cart.php");
        exit;
    }

    elseif ($action === 'update') {

        if (isset($_POST['quantities']) && is_array($_POST['quantities'])) {

            foreach ($_POST['quantities'] as $id => $quantity) {

                $id = filter_var($id, FILTER_VALIDATE_INT);
                $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

                if (!$id || $id <= 0) {
                    continue;
                }

                if ($quantity === false || $quantity <= 0) {
                    unset($_SESSION['cart'][$id]);
                } else {
                    $_SESSION['cart'][$id] = min($quantity, 99);
                }
            }
        }

        header("Location: cart.php");
        exit;
    }

    elseif ($action === 'remove') {

        $item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);

        if ($item_id) {
            unset($_SESSION['cart'][$item_id]);
        }

        header("Location: cart.php");
        exit;
    }

    elseif ($action === 'clear') {

        $_SESSION['cart'] = [];

        header("Location: cart.php");
        exit;
    }

    elseif ($action === 'checkout') {

        $customer_name = trim($_POST['customer_name'] ?? '');
        $customer_phone = trim($_POST['customer_phone'] ?? '');

        if (empty($_SESSION['cart'])) {
            $error = "Your cart is empty.";
        }

        elseif ($customer_name === '' || strlen($customer_name) > 100) {
            $error = "Please enter a valid customer name.";
        }

        elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $customer_phone)) {
            $error = "Please enter a valid phone number.";
        }

        else {

            try {
                $conn->begin_transaction();

                $total = 0;
                $cart_items = [];

                // Get current prices from the database.
                $stmt = $conn->prepare(
                    "SELECT id, name, price FROM menu_items WHERE id = ?"
                );

                foreach ($_SESSION['cart'] as $id => $quantity) {

                    $id = (int)$id;
                    $quantity = (int)$quantity;

                    if ($quantity < 1 || $quantity > 99) {
                        throw new Exception("Invalid item quantity.");
                    }

                    $stmt->bind_param("i", $id);
                    $stmt->execute();

                    $result = $stmt->get_result();
                    $item = $result->fetch_assoc();

                    if (!$item) {
                        throw new Exception("A menu item no longer exists.");
                    }

                    $price = (float)$item['price'];
                    $subtotal = $price * $quantity;

                    $total += $subtotal;

                    $cart_items[] = [
                        'id' => $id,
                        'quantity' => $quantity,
                        'price' => $price
                    ];
                }

                $stmt->close();

                // Insert the main order.
                $stmt = $conn->prepare(
                    "INSERT INTO orders
                    (customer_name, customer_phone, total)
                    VALUES (?, ?, ?)"
                );

                $stmt->bind_param(
                    "ssd",
                    $customer_name,
                    $customer_phone,
                    $total
                );

                $stmt->execute();

                $order_id = $conn->insert_id;
                $stmt->close();

                // Insert order items.
                $stmt = $conn->prepare(
                    "INSERT INTO order_items
                    (order_id, menu_item_id, quantity, price)
                    VALUES (?, ?, ?, ?)"
                );

                foreach ($cart_items as $item) {

                    $item_id = $item['id'];
                    $quantity = $item['quantity'];
                    $price = $item['price'];

                    $stmt->bind_param(
                        "iiid",
                        $order_id,
                        $item_id,
                        $quantity,
                        $price
                    );

                    $stmt->execute();
                }

                $stmt->close();

                $conn->commit();

                $_SESSION['cart'] = [];

                header("Location: cart.php?confirmed=" . $order_id);
                exit;

            } catch (Throwable $e) {

                $conn->rollback();

                $error = "Unable to complete your order. Please try again.";
            }
        }
    }
}

/* Get cart products */
$cart_items = [];
$grand_total = 0;

if (!empty($_SESSION['cart'])) {

    $stmt = $conn->prepare(
        "SELECT id, name, price FROM menu_items WHERE id = ?"
    );

    foreach ($_SESSION['cart'] as $id => $quantity) {

        $id = (int)$id;
        $quantity = (int)$quantity;

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $item = $result->fetch_assoc();

        if ($item) {

            $item['quantity'] = $quantity;
            $item['subtotal'] = (float)$item['price'] * $quantity;

            $grand_total += $item['subtotal'];

            $cart_items[] = $item;
        }
    }

    $stmt->close();
}

include 'includes/header.php';
?>

<div class="container">

    <h1>Shopping Cart</h1>

    <?php if (isset($_GET['confirmed'])): ?>

        <div class="success-message">
            Your order has been placed successfully!
            Order Number: <?= e($_GET['confirmed']) ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="error-message">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <?php if (empty($cart_items)): ?>

        <p>Your cart is currently empty.</p>

        <a href="index.php#menu">Continue Shopping</a>

    <?php else: ?>

        <form method="POST" action="cart.php">

            <input type="hidden" name="action" value="update">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($cart_items as $item): ?>

                        <tr>
                            <td><?= e($item['name']) ?></td>

                            <td>
                                <?= number_format($item['price'], 2) ?> SAR
                            </td>

                            <td>
                                <input
                                    type="number"
                                    name="quantities[<?= (int)$item['id'] ?>]"
                                    value="<?= (int)$item['quantity'] ?>"
                                    min="0"
                                    max="99"
                                >
                            </td>

                            <td>
                                <?= number_format($item['subtotal'], 2) ?> SAR
                            </td>

                            <td>
                                <button
                                    type="submit"
                                    form="remove-<?= (int)$item['id'] ?>"
                                >
                                    Remove
                                </button>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>
            </table>

            <button type="submit">Update Cart</button>

        </form>

        <?php foreach ($cart_items as $item): ?>

            <form
                id="remove-<?= (int)$item['id'] ?>"
                method="POST"
                action="cart.php"
            >
                <input type="hidden" name="action" value="remove">

                <input
                    type="hidden"
                    name="item_id"
                    value="<?= (int)$item['id'] ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >
            </form>

        <?php endforeach; ?>

        <h3>
            Total:
            <?= number_format($grand_total, 2) ?> SAR
        </h3>

        <form method="POST" action="cart.php">

            <input type="hidden" name="action" value="clear">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <button type="submit">Clear Cart</button>

        </form>

        <hr>

        <h2>Checkout</h2>

        <form method="POST" action="cart.php">

            <input type="hidden" name="action" value="checkout">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <label for="customer_name">Customer Name</label>

            <input
                type="text"
                id="customer_name"
                name="customer_name"
                maxlength="100"
                required
            >

            <label for="customer_phone">Phone Number</label>

            <input
                type="tel"
                id="customer_phone"
                name="customer_phone"
                maxlength="20"
                required
            >

            <button type="submit">Place Order</button>

        </form>

    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>