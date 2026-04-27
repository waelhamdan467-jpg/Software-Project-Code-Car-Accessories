<?php
$page_title = "Shopping Cart";
include 'header.php';

$message = '';

// Ensure cart exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Update quantities
    if (isset($_POST['update_cart']) && isset($_POST['quantity'])) {
        foreach ($_POST['quantity'] as $product_id => $quantity) {
            $product_id = (int)$product_id;
            $quantity = (int)$quantity;

            if ($quantity > 0) {
                $_SESSION['cart'][$product_id] = $quantity;
            } else {
                unset($_SESSION['cart'][$product_id]);
            }
        }
        $message = "Cart updated!";
    }

    // Remove item
    if (isset($_POST['remove_item'])) {
        $product_id = (int)$_POST['product_id'];
        unset($_SESSION['cart'][$product_id]);
        $message = "Item removed from cart!";
    }
}

// Get cart items
$cart_items = [];
$subtotal = 0;

if (!empty($_SESSION['cart'])) {

    $product_ids = array_keys($_SESSION['cart']);

    // Create named placeholders (:id0, :id1, ...)
    $placeholders = [];
    foreach ($product_ids as $index => $id) {
        $placeholders[] = ":id$index";
    }

    $sql = "SELECT * FROM products WHERE id IN (" . implode(',', $placeholders) . ")";
    $stmt = $conn->prepare($sql);

    // Bind each product id
    foreach ($product_ids as $index => $id) {
        $stmt->bindValue(":id$index", $id, PDO::PARAM_INT);
    }

    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $product) {
        $quantity = $_SESSION['cart'][$product['id']];
        $item_total = $product['price'] * $quantity;
        $subtotal += $item_total;

        $cart_items[] = [
            'product' => $product,
            'quantity' => $quantity,
            'item_total' => $item_total
        ];
    }
}
?>

<h1>Shopping Cart</h1>

<?php if ($message): ?>
    <div class="alert alert-success"><?php echo $message; ?></div>
<?php endif; ?>

<?php if (empty($cart_items)): ?>
    <div class="card text-center">
        <h2>Your cart is empty</h2>
        <p>Start shopping to add items to your cart</p>
        <a href="products.php" class="btn btn-primary">Browse Products</a>
    </div>
<?php else: ?>
    <form method="POST">
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">

            <!-- Cart Items -->
            <div>
                <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item">
                        <div class="item-details">
                            <h3><?php echo htmlspecialchars($item['product']['name']); ?></h3>
                            <p><?php echo format_price($item['product']['price']); ?> each</p>
                        </div>

                        <div class="item-quantity">
                            <input type="number"
                                   name="quantity[<?php echo $item['product']['id']; ?>]"
                                   value="<?php echo $item['quantity']; ?>"
                                   min="0"
                                   max="<?php echo (int)$item['product']['stock_quantity']; ?>"
                                   class="quantity-input">

                            <span style="min-width:100px;text-align:right;">
                                <strong><?php echo format_price($item['item_total']); ?></strong>
                            </span>
                        </div>

                        <button type="submit"
                                name="remove_item"
                                value="1"
                                class="btn btn-danger"
                                onclick="this.form.product_id.value='<?php echo $item['product']['id']; ?>'">
                            Remove
                        </button>
                    </div>
                <?php endforeach; ?>

                <input type="hidden" name="product_id">

                <div style="margin-top:1rem;">
                    <button type="submit" name="update_cart" class="btn btn-primary">
                        Update Cart
                    </button>
                </div>
            </div>

            <!-- Cart Summary -->
            <div class="cart-summary">
                <h2>Order Summary</h2>

                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span><?php echo format_price($subtotal); ?></span>
                </div>

                <div class="summary-row">
                    <span>Shipping:</span>
                    <span><?php echo $subtotal >= 50 ? 'FREE' : format_price(5.99); ?></span>
                </div>

                <div class="summary-row summary-total">
                    <span>Total:</span>
                    <span>
                        <?php echo format_price($subtotal + ($subtotal >= 50 ? 0 : 5.99)); ?>
                    </span>
                </div>

                <a href="checkout.php" class="btn btn-success" style="width:100%;margin-top:1rem;">
                    Proceed to Checkout
                </a>

                <a href="products.php" class="btn btn-secondary" style="width:100%;margin-top:.5rem;">
                    Continue Shopping
                </a>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php include 'footer.php'; ?>
