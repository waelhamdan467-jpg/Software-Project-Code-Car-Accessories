<?php
$page_title = "My Orders";
include 'header.php';
require_login();

$user_id = $_SESSION['user_id'];
$message = '';

// Handle order cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $order_id = (int)$_POST['order_id'];

    $stmt = $conn->prepare("SELECT status FROM orders WHERE id = :id AND user_id = :uid");
    $stmt->bindValue(':id', $order_id, PDO::PARAM_INT);
    $stmt->bindValue(':uid', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        if (in_array($order['status'], ['pending', 'processing'], true)) {
            $stmt = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = :id AND user_id = :uid");
            $stmt->bindValue(':id', $order_id, PDO::PARAM_INT);
            $stmt->bindValue(':uid', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $message = "Order cancelled successfully.";
        } else {
            $message = "Cannot cancel order that has been shipped or delivered.";
        }
    }
}

// Get user orders
$stmt = $conn->prepare("
    SELECT o.*, p.payment_method, p.payment_status
    FROM orders o
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.user_id = :uid
    ORDER BY o.created_at DESC
");
$stmt->bindValue(':uid', $user_id, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>My Orders</h1>

<?php if ($message): ?>
    <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<?php if (empty($orders)): ?>
    <div class="card text-center">
        <h2>You haven't placed any orders yet</h2>
        <p>Start shopping to place your first order</p>
        <a href="products.php" class="btn btn-primary">Browse Products</a>
    </div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <div class="order-card">
            <div class="order-header">
                <div>
                    <h3>Order #<?php echo htmlspecialchars($order['order_number']); ?></h3>
                    <p>Placed on <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                </div>
                <span class="order-status status-<?php echo htmlspecialchars($order['status']); ?>">
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1rem;">
                <div>
                    <strong>Total Amount:</strong><br>
                    <?php echo format_price($order['total_amount']); ?>
                </div>
                <div>
                    <strong>Payment Method:</strong><br>
                    <?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?>
                </div>
                <div>
                    <strong>Payment Status:</strong><br>
                    <span class="order-status status-<?php echo htmlspecialchars($order['payment_status']); ?>">
                        <?php echo ucfirst($order['payment_status']); ?>
                    </span>
                </div>
            </div>

            <div style="margin-top:1rem;">
                <strong>Delivery Address:</strong><br>
                <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?>
            </div>

            <?php
            $stmtItems = $conn->prepare("
                SELECT oi.quantity, oi.price, p.name
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = :oid
            ");
            $stmtItems->bindValue(':oid', $order['id'], PDO::PARAM_INT);
            $stmtItems->execute();
            $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
            ?>

            <h4 style="margin-top:1.5rem;">Order Items:</h4>
            <div style="background:#f8f9fa;padding:1rem;border-radius:5px;">
                <?php foreach ($items as $item): ?>
                    <div style="display:flex;justify-content:space-between;margin-bottom:0.5rem;padding-bottom:0.5rem;border-bottom:1px solid #ddd;">
                        <span><?php echo htmlspecialchars($item['name']); ?> x<?php echo (int)$item['quantity']; ?></span>
                        <span><?php echo format_price($item['price'] * $item['quantity']); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top:1rem;">
                <a href="order_detail.php?id=<?php echo (int)$order['id']; ?>" class="btn btn-primary">View Details</a>

                <?php if (in_array($order['status'], ['pending', 'processing'], true)): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                        <button type="submit" name="cancel_order" class="btn btn-danger"
                                onclick="return confirm('Are you sure you want to cancel this order?')">
                            Cancel Order
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php include 'footer.php'; ?>
