<?php
$page_title = "Products";
include 'header.php';

/* ===============================
   Get Categories
================================ */
$stmt = $conn->prepare("SELECT * FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ===============================
   Build Filters
================================ */
$where = [];
$params = [];

// Search
if (!empty($_GET['search'])) {
    $where[] = "(name LIKE :search1 OR description LIKE :search2)";
    $params[':search1'] = '%' . trim($_GET['search']) . '%';
    $params[':search2'] = '%' . trim($_GET['search']) . '%';
}


// Category
if (!empty($_GET['category'])) {
    $where[] = "category_id = :category_id";
    $params[':category_id'] = (int) $_GET['category'];
}

// Min price
if (!empty($_GET['min_price'])) {
    $where[] = "price >= :min_price";
    $params[':min_price'] = (float) $_GET['min_price'];
}

// Max price
if (!empty($_GET['max_price'])) {
    $where[] = "price <= :max_price";
    $params[':max_price'] = (float) $_GET['max_price'];
}

/* ===============================
   Sorting (SAFE)
================================ */
$allowedSorts = ['name', 'price', 'rating'];
$sort = $_GET['sort'] ?? 'name';

if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'name';
}

$order = ($sort === 'price') ? 'ASC' : 'DESC';

/* ===============================
   Final Query
================================ */
$sql = "SELECT * FROM products";

if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY $sort $order";

$stmt = $conn->prepare($sql);

// Bind values
foreach ($params as $key => $value) {
    if (is_int($value)) {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    } elseif (is_float($value)) {
        $stmt->bindValue($key, $value);
    } else {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
}

$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_results = count($products);
?>

<h1>Products</h1>

<!-- Search & Filters -->
<div class="search-filter-section">
    <form method="GET">

        <div class="search-bar">
            <input type="text" name="search" class="form-control"
                   placeholder="Search products..."
                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
            <button class="btn btn-primary">Search</button>
        </div>

        <div class="filters">

            <div class="filter-group">
                <label>Category</label>
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"
                            <?php echo (($_GET['category'] ?? '') == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Min Price</label>
                <input type="number" name="min_price" step="0.01"
                       class="form-control"
                       value="<?php echo htmlspecialchars($_GET['min_price'] ?? ''); ?>">
            </div>

            <div class="filter-group">
                <label>Max Price</label>
                <input type="number" name="max_price" step="0.01"
                       class="form-control"
                       value="<?php echo htmlspecialchars($_GET['max_price'] ?? ''); ?>">
            </div>

            <div class="filter-group">
                <label>Sort By</label>
                <select name="sort" class="form-control">
                    <option value="name"   <?php echo ($sort === 'name') ? 'selected' : ''; ?>>Name</option>
                    <option value="price"  <?php echo ($sort === 'price') ? 'selected' : ''; ?>>Price</option>
                    <option value="rating" <?php echo ($sort === 'rating') ? 'selected' : ''; ?>>Rating</option>
                </select>
            </div>

        </div>

        <div style="margin-top:1rem;">
            <button class="btn btn-primary">Apply Filters</button>
            <a href="products.php" class="btn btn-secondary">Clear</a>
        </div>

    </form>
</div>

<div class="card">
    <p><strong><?php echo $total_results; ?></strong> products found</p>
</div>

<!-- Products Grid -->
<?php if ($products): ?>
    <div class="products-grid">
        <?php foreach ($products as $product): ?>
            <div class="product-card">

                <div class="product-image">
                    <?php if (!empty($product['image'])): ?>
                        <img src="../uploads/<?php echo htmlspecialchars(basename($product['image'])); ?>"
                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <?php else: ?>
                        <span>No Image</span>
                    <?php endif; ?>
                </div>

                <div class="product-info">
                    <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                    <div class="product-rating">⭐ <?php echo number_format($product['rating'], 1); ?>/5.0</div>
                    <div class="product-price"><?php echo format_price($product['price']); ?></div>

                    <?php if ($product['stock_quantity'] > 0): ?>
                        <a href="product_detail.php?id=<?php echo $product['id']; ?>"
                           class="btn btn-primary" style="width:100%;margin-top:.5rem;">
                            View Details
                        </a>
                    <?php else: ?>
                        <button class="btn btn-secondary" disabled style="width:100%;margin-top:.5rem;">
                            Out of Stock
                        </button>
                    <?php endif; ?>
                </div>

            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card text-center">
        <h3>No products found</h3>
        <p>Try adjusting your search or filters</p>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>
