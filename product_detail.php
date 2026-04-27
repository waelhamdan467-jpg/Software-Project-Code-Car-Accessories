<?php
$page_title = "Product Details";
include 'header.php';

$product_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$message = '';

if ($product_id <= 0) {
    header('Location: products.php');
    exit;
}

/* ===============================
   Get Product Details
================================ */
$stmt = $conn->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = :product_id
");

$stmt->bindValue(':product_id', $product_id, PDO::PARAM_INT);
$stmt->execute();

$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: products.php');
    exit;
}

/* ===============================
   Add To Cart
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $quantity = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1;
    $quantity = max(1, $quantity);

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }

    $message = "Product added to cart!";
}

/* ===============================
   Save Product
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {

    if (is_logged_in()) {
        $user_id = (int) $_SESSION['user_id'];

        // Check if already saved
        $stmt = $conn->prepare("
            SELECT id 
            FROM saved_products 
            WHERE user_id = :user_id 
              AND product_id = :product_id
        ");

        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $product_id, PDO::PARAM_INT);
        $stmt->execute();

        if (!$stmt->fetch()) {
            $stmt = $conn->prepare("
                INSERT INTO saved_products (user_id, product_id)
                VALUES (:user_id, :product_id)
            ");

            $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindValue(':product_id', $product_id, PDO::PARAM_INT);
            $stmt->execute();

            $message = "Product saved!";
        } else {
            $message = "Product already saved!";
        }

    } else {
        $message = "Please login to save products.";
    }
}

/* ===============================
   Check If Saved
================================ */
$is_saved = false;

if (is_logged_in()) {
    $user_id = (int) $_SESSION['user_id'];

    $stmt = $conn->prepare("
        SELECT id 
        FROM saved_products 
        WHERE user_id = :user_id 
          AND product_id = :product_id
    ");

    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindValue(':product_id', $product_id, PDO::PARAM_INT);
    $stmt->execute();

    $is_saved = (bool) $stmt->fetch();
}
?>

<?php if ($message): ?>
    <div class="alert alert-success">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;margin-top:2rem;">

    <!-- Product Image -->
    <div class="card">
        <div style="width:100%;height:400px;background:#f0f0f0;display:flex;align-items:center;justify-content:center;border-radius:8px;">
            <?php if (!empty($product['image'])): ?>
                <img src="../uploads/<?php echo htmlspecialchars(basename($product['image'])); ?>"
                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                     style="max-width:100%;max-height:100%;object-fit:contain;">
            <?php else: ?>
                <span style="color:#999;">No Image Available</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Product Info -->
    <div class="card">
        <h1><?php echo htmlspecialchars($product['name']); ?></h1>

        <div style="font-size:1.2rem;margin:1rem 0;">
            ⭐ <?php echo number_format((float)$product['rating'], 1); ?>/5.0
        </div>

        <div style="font-size:2rem;margin:1rem 0;">
            <?php echo format_price($product['price']); ?>
        </div>

        <?php if (!empty($product['category_name'])): ?>
            <p><strong>Category:</strong> <?php echo htmlspecialchars($product['category_name']); ?></p>
        <?php endif; ?>

        <?php if (!empty($product['brand'])): ?>
            <p><strong>Brand:</strong> <?php echo htmlspecialchars($product['brand']); ?></p>
        <?php endif; ?>

        <p><strong>Availability:</strong>
            <?php if ($product['stock_quantity'] > 0): ?>
                <span style="color:#27ae60;">
                    In Stock (<?php echo (int)$product['stock_quantity']; ?> available)
                </span>
            <?php else: ?>
                <span style="color:#e74c3c;">Out of Stock</span>
            <?php endif; ?>
        </p>

        <h3 style="margin-top:2rem;">Description</h3>
        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>

        <?php if ($product['stock_quantity'] > 0): ?>
            <form method="POST" style="margin-top:2rem;">
                <div class="form-group">
                    <label for="quantity">Quantity:</label>
                    <input type="number"
                           id="quantity"
                           name="quantity"
                           class="form-control"
                           value="1"
                           min="1"
                           max="<?php echo (int)$product['stock_quantity']; ?>"
                           style="max-width:100px;">
                </div>

                <button type="submit" name="add_to_cart" class="btn btn-success">
                    Add to Cart
                </button>

                <?php if (is_logged_in()): ?>
                    <?php if (!$is_saved): ?>
                        <button type="submit" name="save_product" class="btn btn-secondary">
                            Save for Later
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary" disabled>
                            Already Saved
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
</div>

<div style="margin-top:2rem;">
    <a href="products.php" class="btn btn-secondary">← Back to Products</a>
</div>

<?php include 'footer.php'; ?>
