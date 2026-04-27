<?php
$page_title = "Order Confirmation";
include 'header.php';
require_login();

$order_number = isset($_GET['order']) ? sanitize_input($_GET['order']) : '';

if (empty($order_number)) {
    header('Location: orders.php');
    exit;
}

// Get order details (PDO)
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("
    SELECT o.*, p.payment_method, p.payment_status
    FROM orders o
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.order_number = :on AND o.user_id = :uid
");
$stmt->execute([
    ':on'  => $order_number,
    ':uid' => $user_id
]);

$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: orders.php');
    exit;
}
?>

<div class="card text-center" style="max-width:600px;margin:2rem auto;">
    <div style="font-size:4rem;color:#27ae60;">✓</div>
    <h1>Order Placed Successfully!</h1>
    <p style="font-size:1.2rem;margin:1rem 0;">Thank you for your order</p>

    <div style="background:#f8f9fa;padding:1.5rem;border-radius:8px;margin:2rem 0;">
        <h2>Order Number</h2>
        <p style="font-size:1.5rem;font-weight:bold;color:#3498db;">
            <?= htmlspecialchars($order['order_number']) ?>
        </p>
    </div>

    <div style="text-align:left;margin:2rem 0;">
        <h3>Order Details</h3>
        <p><strong>Order Date:</strong>
            <?= date('F j, Y, g:i a', strtotime($order['created_at'])) ?>
        </p>
        <p><strong>Total Amount:</strong>
            <?= format_price($order['total_amount']) ?>
        </p>
        <p><strong>Payment Method:</strong>
            <?= ucwords(str_replace('_', ' ', $order['payment_method'])) ?>
        </p>
        <p><strong>Payment Status:</strong>
            <span class="order-status status-<?= $order['payment_status'] ?>">
                <?= ucfirst($order['payment_status']) ?>
            </span>
        </p>
        <p><strong>Delivery Address:</strong><br>
            <?= nl2br(htmlspecialchars($order['delivery_address'])) ?>
        </p>
    </div>

    <div style="margin-top:2rem;">
        <a href="orders.php" class="btn btn-primary">View My Orders</a>
        <a href="products.php" class="btn btn-secondary">Continue Shopping</a>
    </div>
</div>

<?php include 'footer.php'; ?>
