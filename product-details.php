<?php
// product-details.php
include 'config/header.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) {
  header('Location: products.php');
  exit;
}

// Fetch product + category
$stmt = $pdo->prepare("
  SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id=c.id
   WHERE p.id=?
");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
  header('Location: products.php');
  exit;
}

$stmt = $pdo->prepare('      SELECT r.*, u.name as user_name 
      FROM reviews r 
      JOIN users u ON r.user_id = u.id 
      WHERE r.product_id = ? 
      ORDER BY r.created_at DESC');
$stmt->execute([$id]);
$reviews = $stmt->fetch();

$pageTitle = htmlspecialchars($product['name']) . ' • ShopEase';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['action']) && $_POST['action'] === 'addReview' && !empty($_SESSION['user'])) {
    $comment = trim($_POST['comment'] ?? '');
    $rating = max(1, min(5, intval($_POST['rating'] ?? 0)));
    if ($comment && $rating) {
      $ins = $pdo->prepare("
      INSERT INTO reviews (user_id, product_id, rating, comment, created_at) 
      VALUES (?, ?, ?, ?, NOW())
      ");
      $ins->execute([$_SESSION['user']['id'], $id, $rating, $comment]);
      $message = 'Review added';
    }
  } elseif (isset($_POST['action']) && $_POST['action'] === 'addToCart' && !empty($_SESSION['user'])) {
    $qty = max(1, intval($_POST['quantity'] ?? 1));
    $up = $pdo->prepare("
      UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?
    ");
    $up->execute([$qty, $_SESSION['user']['id'], $id]);
    $message = 'Added to cart';
  }
}

?>

<div class="product-details">
  <?php if ($message): ?>
    <p class="alert alert-success"><?= htmlspecialchars($message) ?></p>
  <?php endif; ?>

  <div>
    <img src="<?= $base . '/' . ltrim($product['image_url'], '/') ?>" alt="<?= htmlspecialchars($product['name']) ?>">
  </div>

  <!-- Right: Product Info -->
  <div class="product-details-info" style="flex:2;">
    <h1 style="margin-top:0;"><?= htmlspecialchars($product['name']) ?></h1>
    <p class="product-details-price" style="font-size:1.5rem; color:#333;">
      $<?= number_format($product['price'], 2) ?>
    </p>
    <p style="line-height:1.6;"><?= nl2br(htmlspecialchars($product['description'])) ?></p>
    <p><strong>Category:</strong> <?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?></p>
    <p><strong>Stock:</strong> <?= $product['stock'] ?> available</p>

    <?php if (!empty($_SESSION['user'])): ?>
      <?php if (!$_SESSION['user']['is_admin']): ?>
        <form method="post" style="display:flex; align-items:center; gap:1rem; margin-top:1rem;">
          <label for="quantity" style="margin:0;">Qty:</label>
          <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>"
            class="form-control" style="width:60px; padding:4px;">
          <?php if ($product['stock'] > 0): ?>
            <button type="submit" class="btn btn-primary">Add to Cart</button>
          <?php else: ?>
            <button class="btn btn-secondary" disabled>Out of Stock</button>
          <?php endif; ?>
        </form>
      <?php endif; ?>
    <?php else: ?>
      <p style="margin-top:1rem;">
        <a href="<?= $base ?>/login.php" class="btn btn-primary">Login to purchase</a>
      </p>
    <?php endif; ?>

    <!-- Navigation Buttons -->
    <div style="margin-top:1.5rem;">
      <a href="<?= $base ?>/products.php" class="btn btn-secondary">
        Back to Products
      </a>
      <?php if (!empty($_SESSION['user'])): ?>
        <?php if (!($_SESSION['user']['is_admin'])): ?>
          <a href="<?= $base ?>/cart.php" class="btn btn-primary" style="margin-left:1rem;">
            View Cart (<?= $cartCount ?>)
          </a>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<div id="reviews-section" class="reviews-section">
  <h3>Customer Reviews</h3>
  <div id="reviews-container">
    <?php if ($reviews): ?>
      <?php foreach ($reviews as $review): ?>
        <div class="review-item">
          <div class="review-header">
            <span class="review-author"><?= htmlspecialchars($review['user_name']) ?></span>
            <span class="review-rating">Rating: <?= $review['rating'] ?></span>
          </div>
          <p class="review-comment"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
          <small><?= $review['created_at'] ?></small>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p>No reviews yet. Be the first to review this product!</p>
    <?php endif; ?>
  </div>

  <div id="add-review-form" class="mt-3">
    <h4>Add Your Review</h4>
    <form id="review-form" method="post">
      <div class="form-group">
        <label for="rating">Rating</label>
        <select id="rating" name="rating" class="form-control" required>
          <option value="">Select rating</option>
          <option value="5">5 - Excellent</option>
          <option value="4">4 - Very Good</option>
          <option value="3">3 - Good</option>
          <option value="2">2 - Fair</option>
          <option value="1">1 - Poor</option>
        </select>
      </div>
      <div class="form-group">
        <label for="comment">Comment</label>
        <textarea id="comment" name="comment" class="form-control" rows="3" required></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Submit Review</button>
    </form>
  </div>
</div>

<?php include 'config/footer.php'; ?>