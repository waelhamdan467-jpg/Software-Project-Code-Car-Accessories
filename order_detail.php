<?php
$page_title = "Order Details";
include 'header.php';
require_login();

$order_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$user_id  = (int) $_SESSION['user_id'];

if ($order_id <= 0) {
    header('Location: orders.php');
    exit;
}

/* 
   Get Order Details
 */
$stmt = $conn->prepare("
    SELECT o.*, 
           p.payment_method, 
           p.payment_status, 
           p.transaction_id
    FROM orders o
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.id = :order_id
      AND o.user_id = :user_id
");

$stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();

$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: orders.php');
    exit;
}

/* 
   Get Order Items
 */
$stmt = $conn->prepare("
    SELECT oi.*, 
           pr.name, 
           pr.image, 
           pr.brand
    FROM order_items oi
    JOIN products pr ON oi.product_id = pr.id
    WHERE oi.order_id = :order_id
");

$stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
$stmt->execute();

$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Order Details</h1>

<div style="margin-bottom:1rem;">
    <a href="orders.php" class="btn btn-secondary">← Back to Orders</a>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:2rem;">

    <!-- ================= Order Items ================= -->
    <div>
        <div class="card">
            <h2>Order Items</h2>

            <?php if (empty($items)): ?>
                <p>No items found for this order.</p>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <div style="display:flex;gap:1rem;padding:1rem;border-bottom:1px solid #eee;">

                        <div style="width:80px;height:80px;background:#f0f0f0;border-radius:5px;display:flex;align-items:center;justify-content:center;">
                            <?php if (!empty($item['image'])): ?>
                                <img src="../uploads/<?php echo htmlspecialchars(basename($item['image'])); ?>"
                                     style="max-width:100%;max-height:100%;">
                            <?php else: ?>
                                <span style="font-size:0.8rem;color:#999;">No Image</span>
                            <?php endif; ?>
                        </div>

                        <div style="flex:1;">
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>

                            <?php if (!empty($item['brand'])): ?>
                                <p style="color:#666;">Brand: <?php echo htmlspecialchars($item['brand']); ?></p>
                            <?php endif; ?>

                            <p>Quantity: <?php echo (int) $item['quantity']; ?></p>
                            <p><strong><?php echo format_price($item['price']); ?> each</strong></p>
                        </div>

                        <div style="text-align:right;">
                            <strong>
                                <?php echo format_price($item['price'] * $item['quantity']); ?>
                            </strong>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- ================= Order Tracking ================= -->
        <div class="card" style="margin-top:1rem;">
            <h2>Order Tracking</h2>

            <?php
            $statuses = [
                'pending'    => 'Order Placed',
                'processing' => 'Processing',
                'shipped'    => 'Shipped',
                'delivered'  => 'Delivered'
            ];

            $status_keys = array_keys($statuses);
            ?>

            <div style="position:relative;padding-left:2rem;">
                <?php foreach ($statuses as $key => $label): 
                    $completed = array_search($order['status'], $status_keys, true) >= array_search($key, $status_keys, true);
                    $current   = $order['status'] === $key;
                ?>
                    <div style="position:relative;padding:1rem 0;">
                        <div style="
                            position:absolute;
                            left:-2rem;
                            width:1.5rem;
                            height:1.5rem;
                            border-radius:50%;
                            background:<?php echo $completed ? '#27ae60' : '#ddd'; ?>;
                            border:3px solid <?php echo $current ? '#3498db' : '#fff'; ?>;">
                        </div>

                        <div style="<?php echo $completed ? 'font-weight:bold;' : 'color:#999;'; ?>">
                            <?php echo $label; ?>
                        </div>

                        <?php if ($current): ?>
                            <small style="color:#3498db;">Current Status</small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <?php if ($order['status'] === 'cancelled'): ?>
                    <div style="position:relative;padding:1rem 0;">
                        <div style="
                            position:absolute;
                            left:-2rem;
                            width:1.5rem;
                            height:1.5rem;
                            border-radius:50%;
                            background:#e74c3c;">
                        </div>
                        <strong style="color:#e74c3c;">Order Cancelled</strong>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ================= Order Summary ================= -->
    <div>
        <div class="card">
            <h2>Order Summary</h2>

            <p><strong>Order Number:</strong><br>
                <span style="color:#3498db;font-weight:bold;">
                    <?php echo htmlspecialchars($order['order_number']); ?>
                </span>
            </p>

            <p><strong>Order Date:</strong><br>
                <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?>
            </p>

            <p><strong>Status:</strong><br>
                <span class="order-status status-<?php echo htmlspecialchars($order['status']); ?>">
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </p>

            <p><strong>Total:</strong><br>
                <span style="font-size:1.5rem;color:#27ae60;font-weight:bold;">
                    <?php echo format_price($order['total_amount']); ?>
                </span>
            </p>

            <p><strong>Payment Method:</strong><br>
                <?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?>
            </p>

            <p><strong>Payment Status:</strong><br>
                <?php echo ucfirst($order['payment_status']); ?>
            </p>

            <?php if (!empty($order['transaction_id'])): ?>
                <p><strong>Transaction ID:</strong><br>
                    <code><?php echo htmlspecialchars($order['transaction_id']); ?></code>
                </p>
            <?php endif; ?>

            <p><strong>Delivery Address:</strong><br>
                <?php echo htmlspecialchars($order['delivery_name']); ?><br>
                <?php echo htmlspecialchars($order['delivery_phone']); ?><br>
                <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?>
            </p>
        </div>
    </div>

</div>

<?php include 'footer.php'; ?>
