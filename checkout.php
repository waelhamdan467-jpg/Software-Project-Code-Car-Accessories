<?php
$page_title = "Checkout";
include 'header.php';
require_login();

$errors = [];

// Check if cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

// Get user info (PDO)
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Calculate totals
$subtotal = calculate_cart_total($conn);
$shipping = $subtotal >= 50 ? 0 : 5.99;
$total = $subtotal + $shipping;

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delivery_name = sanitize_input($_POST['delivery_name']);
    $delivery_phone = sanitize_input($_POST['delivery_phone']);
    $delivery_address = sanitize_input($_POST['delivery_address']);
    $payment_method = $_POST['payment_method'];

    if (empty($delivery_name)) $errors[] = "Delivery name is required";
    if (!validate_phone($delivery_phone)) $errors[] = "Invalid phone number";
    if (empty($delivery_address)) $errors[] = "Delivery address is required";
    if (!in_array($payment_method, ['cash_on_delivery', 'card'])) {
        $errors[] = "Invalid payment method";
    }

    if (empty($errors)) {
        try {
            $conn->beginTransaction();

            // Create order
            $order_number = generate_order_number();
            $stmt = $conn->prepare("
                INSERT INTO orders 
                (order_number, user_id, total_amount, delivery_name, delivery_phone, delivery_address)
                VALUES (:on, :uid, :total, :dn, :dp, :da)
            ");
            $stmt->execute([
                'on' => $order_number,
                'uid' => $user_id,
                'total' => $total,
                'dn' => $delivery_name,
                'dp' => $delivery_phone,
                'da' => $delivery_address
            ]);
            $order_id = $conn->lastInsertId();

            // Order items
            foreach ($_SESSION['cart'] as $product_id => $quantity) {
                $stmt = $conn->prepare("SELECT price FROM products WHERE id = :id");
                $stmt->execute(['id' => $product_id]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                $stmt = $conn->prepare("
                    INSERT INTO order_items (order_id, product_id, quantity, price)
                    VALUES (:oid, :pid, :qty, :price)
                ");
                $stmt->execute([
                    'oid' => $order_id,
                    'pid' => $product_id,
                    'qty' => $quantity,
                    'price' => $product['price']
                ]);
            }

            // Payment
            $payment_status = $payment_method === 'cash_on_delivery' ? 'pending' : 'success';
            $stmt = $conn->prepare("
                INSERT INTO payments (order_id, payment_method, payment_status, amount)
                VALUES (:oid, :pm, :ps, :amt)
            ");
            $stmt->execute([
                'oid' => $order_id,
                'pm' => $payment_method,
                'ps' => $payment_status,
                'amt' => $total
            ]);

            $conn->commit();
            unset($_SESSION['cart']);

            header("Location: order_confirmation.php?order=$order_number");
            exit;

        } catch (Exception $e) {
            $conn->rollBack();
            $errors[] = "Order creation failed. Please try again.";
        }
    }
}
?>

<h1>Checkout</h1>

<?php if ($errors): ?>
<div class="alert alert-error">
    <?php foreach ($errors as $error): ?>
        <p><?= $error ?></p>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:2rem;">
    <div class="card">
        <h2>Delivery Information</h2>
        <form method="POST">
            <input type="text" name="delivery_name" required
                   value="<?= htmlspecialchars($_POST['delivery_name'] ?? $user['name']) ?>">
            <input type="tel" name="delivery_phone" required
                   value="<?= htmlspecialchars($_POST['delivery_phone'] ?? $user['phone']) ?>">
            <textarea name="delivery_address" required><?= htmlspecialchars($_POST['delivery_address'] ?? $user['address']) ?></textarea>

            <label><input type="radio" name="payment_method" value="cash_on_delivery" checked> Cash on Delivery</label>
            <label><input type="radio" name="payment_method" value="card"> Card</label>

            <button type="submit">Place Order</button>
        </form>
    </div>

    <div class="cart-summary">
        <h2>Order Summary</h2>
        <?php
        $ids = array_keys($_SESSION['cart']);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $conn->prepare("SELECT id,name,price FROM products WHERE id IN ($in)");
        $stmt->execute($ids);
        ?>
        <?php while ($p = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
            <div>
                <?= htmlspecialchars($p['name']) ?> x<?= $_SESSION['cart'][$p['id']] ?>
                <?= format_price($p['price'] * $_SESSION['cart'][$p['id']]) ?>
            </div>
        <?php endwhile; ?>

        <p>Subtotal: <?= format_price($subtotal) ?></p>
        <p>Shipping: <?= $shipping == 0 ? 'FREE' : format_price($shipping) ?></p>
        <p>Total: <?= format_price($total) ?></p>
    </div>
</div>

<?php include 'footer.php'; ?>
