<?php
$page_title = "Home";
include 'header.php';

// Get featured products
$featured_query = "SELECT * FROM products ORDER BY rating DESC LIMIT 8";
$featured_result = $conn->query($featured_query);
?>

<div class="text-center" style="margin: 2rem 0;">
    <h1>Welcome to Car-Shop</h1>
    <p style="font-size: 1.2rem; color: #666;">Your one-stop shop for everything</p>
</div>

<div class="card">
    <h2>Featured Products</h2>
</div>

<div class="products-grid">
    <?php foreach ($featured_result as $product): ?>
        <div class="product-card">
            <div class="product-image">
                <?php if ($product['image']): ?>
                    <img src="../uploads/<?php echo $product['image']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <span>No Image</span>
                <?php endif; ?>
            </div>
            <div class="product-info">
                <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                <div class="product-rating">⭐ <?php echo $product['rating']; ?>/5.0</div>
                <div class="product-price"><?php echo format_price($product['price']); ?></div>
                <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">View Details</a>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card text-center" style="margin-top: 2rem;">
    <h3>Why Shop With Us?</h3>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem; margin-top: 1.5rem;">
        <div>
            <h4>🚚 Free Shipping</h4>
            <p>On orders over $50</p>
        </div>
        <div>
            <h4>💳 Secure Payment</h4>
            <p>100% secure transactions</p>
        </div>
        <div>
            <h4>📞 24/7 Support</h4>
            <p>We're here to help</p>
        </div>
        <div>
            <h4>↩️ Easy Returns</h4>
            <p>30-day return policy</p>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>