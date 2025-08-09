<?php
include 'config/header.php';
$pageTitle = 'Products - ShopEase';

// fetch categories for filter dropdown
$cats = $pdo->query("SELECT id,name FROM categories ORDER BY name")->fetchAll();

// build filters
$where = [];
$params = [];
if (!empty($_GET['search'])) {
  $where[] = "p.name LIKE ?";
  $params[] = "%" . trim($_GET['search']) . "%";
}
if (!empty($_GET['category_id'])) {
  $where[] = "p.category_id = ?";
  $params[] = (int) $_GET['category_id'];
}
if (!empty($_GET['minPrice'])) {
  $where[] = "p.price >= ?";
  $params[] = (float) $_GET['minPrice'];
}
if (!empty($_GET['maxPrice'])) {
  $where[] = "p.price <= ?";
  $params[] = (float) $_GET['maxPrice'];
}

$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id";
if ($where) {
  $sql .= " WHERE " . implode(" AND ", $where);
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

?>
<section class="search-filter">
  <form method="get" class="filter-row">
    <div class="filter-group">
      <label for="search-input">Search Products</label>
      <input type="text" id="search-input" name="search" placeholder="Search products..." class="form-control"
        value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
    </div>
    <div class="filter-group">
      <label for="category-filter">Category</label>
      <select id="category-filter" name="category_id" class="form-control">
        <option value="">All Categories</option>
        <?php foreach ($cats as $c): ?>
          <option value="<?= $c['id'] ?>" <?= isset($_GET['category_id']) && $_GET['category_id'] == $c['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-group">
      <label for="min-price">Min Price</label>
      <input type="number" step="0.01" id="min-price" name="minPrice" class="form-control"
        value="<?= htmlspecialchars($_GET['minPrice'] ?? '') ?>">
    </div>
    <div class="filter-group">
      <label for="max-price">Max Price</label>
      <input type="number" step="0.01" id="max-price" name="maxPrice" class="form-control"
        value="<?= htmlspecialchars($_GET['maxPrice'] ?? '') ?>">
    </div>
    <div class="filter-group">
      <button type="submit" class="btn btn-primary" style="align-self:flex-end;">Apply Filters</button>
    </div>
  </form>
</section>

<p id="product-count" class="text-center mb-3">
  <?= count($products) ?> product<?= count($products) !== 1 ? 's' : ' ' ?> found
</p>

<section class="products-grid">
  <?php foreach ($products as $p): ?>
    <div class="product-card">
      <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="product-image">
      <div class="product-info">
        <h3 class="product-title"><?= htmlspecialchars($p['name']) ?></h3>
        <p class="product-price">$<?= number_format($p['price'], 2) ?></p>
        <p class="product-description"><?= htmlspecialchars($p['description']) ?></p>
        <p class="product-description"><strong>Category:</strong>
          <?= htmlspecialchars($p['category_name'] ?? 'Uncategorized') ?></p>
        <p class="product-description"><strong>Stock:</strong> <?= $p['stock'] ?> available</p>
        <div class="flex gap-2">
          <a href="<?= $base ?>/product-details.php?id=<?= $p['id'] ?>" class="btn btn-primary">View Details</a>
          <?php if ($_SESSION && !($_SESSION['user']['is_admin'])): ?>
            <?php if ($p['stock'] > 0 && !empty($_SESSION['user'])): ?>
              <form method="post" action="<?= $base ?>/cart.php" style="display:inline;">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn">Add to Cart</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</section>
<?php include 'config/footer.php'; ?>