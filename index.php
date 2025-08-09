<?php
$pageTitle = 'ShopEase - Your Online Store';
include 'config/header.php';

$products = null;
if ($_SESSION && $_SESSION['user']) {
  $products = (array) $pdo->query("      SELECT p.*, c.name as category_name 
      FROM products p 
      LEFT JOIN categories c ON p.category_id = c.id 
      WHERE p.stock > 0 
      ORDER BY p.created_at DESC 
      LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!-- Hero Section -->
<section class="hero">
  <h1>Welcome to ShopEase</h1>
  <p>Discover amazing products at unbeatable prices</p>
  <a href="<?= $base ?>/products.php" class="btn btn-primary">Shop Now</a>
</section>

<!-- Featured Products -->
<section>
  <h2 class="text-center mb-3">Featured Products</h2>
  <div id="featured-products" class="products-grid">
    <?php if ($products): ?>
      <?php foreach ($products as $p): ?>
        <div class="product-card">
          <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="product-image">
          <div class="product-info">
            <h3 class="product-title"><?= htmlspecialchars($p['name']) ?></h3>
            <p class="product-price">$<?= number_format($p['price'], 2) ?></p>
            <p class="product-description"><?= htmlspecialchars($p['description']) ?></p>
            <p class="product-description"><strong>Category:</strong> <?= htmlspecialchars($p['category_name'] ?? 'Uncategorized') ?></p>
            <p class="product-description"><strong>Stock:</strong> <?= $p['stock'] ?> available</p>
            <div class="flex gap-2">
              <a href="<?= $base ?>/product-details.php?id=<?= $p['id'] ?>" class="btn btn-primary">View Details</a>
              <?php if ($p['stock'] > 0 && !empty($_SESSION['user'])): ?>
                <form method="post" action="<?= $base ?>/cart.php" style="display:inline;">
                  <input type="hidden" name="action" value="add">
                  <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                  <input type="hidden" name="quantity" value="1">
                  <button type="submit" class="btn">Add to Cart</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="text-center">No products found.</p>
    <?php endif; ?>
  </div>
</section>

<!-- Categories (static placeholders) -->
<section class="mt-3">
  <h2 class="text-center mb-3">Shop by Category</h2>
  <div class="products-grid" id="categories-grid">
    <div class="product-card">
      <img src="https://via.placeholder.com/300x300?text=Electronics" alt="Electronics" class="product-image">
      <div class="product-info">
        <h3 class="product-title">Electronics</h3>
        <p class="product-description">Latest gadgets and tech devices</p>
        <a href="<?= $base ?>/products.php?category_id=1" class="btn btn-primary">Browse Electronics</a>
      </div>
    </div>
    <div class="product-card">
      <img src="https://via.placeholder.com/300x300?text=Sports" alt="Sports" class="product-image">
      <div class="product-info">
        <h3 class="product-title">Sports & Fitness</h3>
        <p class="product-description">Equipment and gear for active lifestyle</p>
        <a href="<?= $base ?>/products.php?category_id=5" class="btn btn-primary">Browse Sports</a>
      </div>
    </div>
    <div class="product-card">
      <img src="https://via.placeholder.com/300x300?text=Books" alt="Books" class="product-image">
      <div class="product-info">
        <h3 class="product-title">Books</h3>
        <p class="product-description">A wide range of books for every reader</p>
        <a href="<?= $base ?>/products.php?category_id=3" class="btn btn-primary">Browse Books</a>
      </div>
    </div>
    <div class="product-card">
      <img src="https://via.placeholder.com/300x300?text=Home" alt="Home & Garden" class="product-image">
      <div class="product-info">
        <h3 class="product-title">Home & Garden</h3>
        <p class="product-description">Everything for your home</p>
        <a href="<?= $base ?>/products.php?category_id=4" class="btn btn-primary">Browse Home</a>
      </div>
    </div>
  </div>
</section>
<?php include 'config/footer.php'; ?>