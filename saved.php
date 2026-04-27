<?php
$page_title = "Saved Products";
include 'header.php';
require_login();

$user_id = (int)$_SESSION['user_id'];
$message = '';

/* ===============================
   Handle Remove from Saved
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_saved'])) {
    $product_id = (int)($_POST['product_id'] ?? 0);
    
    if ($product_id > 0) {
        $stmt = $conn->prepare("
            DELETE FROM saved_products 
            WHERE user_id = :user_id AND product_id = :product_id
        ");
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $product_id, PDO::PARAM_INT);
        if ($stmt->execute()) {
            $message = "Product removed from saved list.";
        }
    }
}

/* ===============================
   Get Saved Products
================================ */
$stmt = $conn->prepare("
    SELECT p.* 
    FROM products p
    INNER JOIN saved_products sp ON p.id = sp.product_id
    WHERE sp.user_id = :user_id
    ORDER BY sp.created_at DESC
");
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$saved_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h1>Saved Products</h1>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<?php if (!$saved_products): ?>
    <div class="card text-center">
        <h2>You haven't saved any products yet</h2>
        <p>Browse products and save your favorites for later</p>
        <a href="products.php" class="btn btn-primary">Browse Products</a>
    </div>
<?php else: ?>
    <div class="products-grid">
        <?php foreach ($saved_products as $product): ?>
            <div class="product-card">
                <div class="product-image">
                    <?php if ($product['image']): ?>
                        <img src="../uploads/<?php echo htmlspecialchars($product['image']); ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                        <span>No Image</span>
                    <?php endif; ?>
                </div>
                <div class="product-info">
                    <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                    <div class="product-rating">⭐ <?php echo htmlspecialchars($product['rating']); ?>/5.0</div>
                    <div class="product-price"><?php echo format_price($product['price']); ?></div>
                    <a href="product_detail.php?id=<?php echo $product['id']; ?>" 
                       class="btn btn-primary" style="width:100%;margin-top:0.5rem;">View Details</a>
                    <form method="POST" style="margin-top:0.5rem;">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <button type="submit" name="remove_saved" class="btn btn-danger" style="width:100%;">Remove</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>
