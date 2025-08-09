<?php
// adminDashboard.php
include 'config/header.php';

// Only admins may access
if (empty($_SESSION['user']['is_admin'])) {
  header('Location: index.php');
  exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  if ($action === 'addProduct') {
    // Add New Product
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $category_id = intval($_POST['category_id'] ?: 0);
    $image_url = trim($_POST['image_url'] ?? 'https://via.placeholder.com/300x300?text=Product+Image');

    if ($name === '' || $price <= 0) {
      $message = 'Name and a positive price are required.';
    } else {
      $stmt = $pdo->prepare("
              INSERT INTO products (name,description,price,stock,category_id,image_url)
              VALUES (?,?,?,?,?,?)
            ");
      $stmt->execute([
        $name,
        $description,
        $price,
        $stock,
        $category_id ?: null,
        $image_url ?: null
      ]);
      $message = 'Product added successfully!';
    }

  } elseif ($action === 'deleteProduct') {
    // Delete a product
    $pid = intval($_POST['product_id'] ?? 0);
    if ($pid) {
      $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
      $stmt->execute([$pid]);
      $message = 'Product deleted.';
    }

  } elseif ($action === 'updateOrderStatus') {
    // Update order status
    $oid = intval($_POST['order_id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    $allowed = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    if ($oid && in_array($status, $allowed, true)) {
      $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
      $stmt->execute([$status, $oid]);
      $message = 'Order status updated.';
    } else {
      $message = 'Invalid order ID or status.';
    }
  }
}

$section = $_GET['section'] ?? '';

if ($section === 'addProduct') {
  $categories = $pdo->query("SELECT id,name FROM categories ORDER BY name")->fetchAll();
}
if ($section === 'lowStock') {
  $threshold = 5;
  $stmt = $pdo->prepare("SELECT * FROM products WHERE stock <= ? ORDER BY stock ASC");
  $stmt->execute([$threshold]);
  $lowStockProducts = $stmt->fetchAll();
}
if ($section === 'recentOrders') {
  $recentOrders = $pdo->query("
      SELECT o.id, u.name AS user_name, o.total_amount, o.status, o.created_at
        FROM orders o
        JOIN users u ON u.id = o.user_id
       ORDER BY o.created_at ASC
       LIMIT 10
    ")->fetchAll();
}
if ($section === 'viewUsers') {
  $users = $pdo->query("SELECT id,name,email,is_admin,created_at FROM users ORDER BY created_at DESC")
    ->fetchAll();
}

// Gather stats
$totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue = (float) $pdo->query("SELECT SUM(total_amount) FROM orders")->fetchColumn() ?: 0;
$lowStock = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 10 ORDER BY stock ASC")->fetchColumn() ?: 0;

// Page setup
$pageTitle = 'Admin Dashboard • ShopEase';
?>

<section class="mt-4 mb-8">
  <h1 class="text-center mb-4">Admin Dashboard</h1>
  <div class="admin-dashboard" d="dashboard-stats">
    <div class="stat-card">
      <div class="stat-number"><?= $totalUsers ?></div>
      <div class="stat-label">Total Users</div>
    </div>

    <div class="stat-card">
      <div class="stat-number"><?= $totalOrders ?></div>
      <div class="stat-label">Total Orders</div>
    </div>

    <div class="stat-card">
      <div class="stat-number">$<?= number_format($totalRevenue, 2) ?></div>
      <div class="stat-label">Total Revenue</div>
    </div>

    <div class="stat-card">
      <div class="stat-number"><?= $lowStock ?></div>
      <div class="stat-label">Low Stock Items</div>
    </div>
  </div>

  <section class="mb-3">
    <h2>Quick Actions</h2>
    <div class="flex gap-2" style="flex-wrap: wrap;">
      <a href="?section=addProduct" class="btn btn-primary">Add New Product</a>
      <a href="?section=lowStock" class="btn btn-primary">View Low Stock</a>
      <a href="?section=recentOrders" class="btn btn-primary">Recent Orders</a>
      <a href="?section=viewUsers" class="btn btn-primary">View Users</a>
    </div>
  </section>
</section>

<?php if ($section === 'addProduct'): ?>
  <!-- Add New Product Form -->
  <section id="addProduct" class="form-container">
    <h2 class="mb-3">Add New Product</h2>
    <form method="post" class="form-grid">
      <input type="hidden" name="action" value="addProduct">

      <div class="form-group">
        <label for="name">Product Name *</label>
        <input type="text" id="name" name="name" class="form-control" required>
      </div>

      <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
      </div>

      <div class="form-group">
        <label for="price">Price *</label>
        <input type="number" id="price" name="price" class="form-control" step="0.01" required>
      </div>

      <div class="form-group">
        <label for="stock">Stock</label>
        <input type="number" id="stock" name="stock" class="form-control" min="0" value="0">
      </div>

      <div class="form-group">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" class="form-control" required>
          <option value="">Select Category</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="image_url">Image URL</label>
        <input type="url" id="image_url" name="image_url" class="form-control">
      </div>

      <div class="form-group" style="align-self:flex-end;">
        <button type="submit" class="btn btn-primary">Add Product</button>
      </div>
    </form>
  </section>

<?php elseif ($section === 'lowStock'): ?>
  <!-- Low Stock Products -->
  <section id="lowStock">
    <h2>Low Stock Products</h2>
    <?php if (empty($lowStock)): ?>
      <p>No low stock products found.</p>
    <?php else: ?>
      <div class="products-grid">
        <?php foreach ($lowStockProducts as $p): ?>
          <div class="product-card">
            <img src=<?= htmlspecialchars($p['image_url']) ?> alt=<?= htmlspecialchars($p['name']) ?> class="product-image">
            <div class="product-info">
              <h3 class="product-title"><?= htmlspecialchars($p['name']) ?></h3>
              <p class="product-price">$<?= number_format($p['price'], 2) ?></p>
              <p class="product-description">
                <strong>Stock:</strong> $<?= $p['stock'] ?> available
              </p>
              <div class="flex gap-2">
                <form method="post" style="display:inline;">
                  <input type="hidden" name="action" value="deleteProduct">
                  <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                  <button class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')">
                    Delete
                  </button>
                </form>
                <a href="product-details.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    <?php endif; ?>
  </section>


<?php elseif ($section === 'recentOrders'): ?>
  <!-- Recent Orders -->
  <section id="recentOrders" class="admin-section mb-8">
    <h2 class="mb-3">Recent Orders</h2>
    <?php if (empty($recentOrders)): ?>
      <p>No recent orders found.</p>
    <?php else: ?>
      <div class="products-grid">
        <?php foreach ($recentOrders as $o): ?>
          <div class="product-card">
            <div class="product-info">
              <h3 class="product-title"><?= $o['id'] ?></h3>
              <p><strong>Customer:</strong> <?= htmlspecialchars($o['user_name']) ?></p>
              <p><strong>Total:</strong> $<?= number_format($o['total_amount'], 2) ?></p>
              <p><strong>Status:</strong> <?= ucfirst($o['status']) ?></p>
              <p><strong>Date:</strong> <?= $o['created_at'] ?></p>
              <div class="flex gap-2">
                <form method="post" class="inline-form">
                  <input type="hidden" name="action" value="updateOrderStatus">
                  <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                  <select name="status" class="form-control" style="width:auto;display:inline-block;">
                    <?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $st): ?>
                      <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>>
                        <?= ucfirst($st) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-sm btn-primary">Update</button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
  `;


<?php elseif ($section === 'viewUsers'): ?>
  <!-- All Users -->
  <section id="viewUsers" class="admin-section mb-8">
    <h2 class="mb-3">All Users</h2>
    <?php if (empty($users)): ?>
      <p>No users found.</p>
    <?php else: ?>
      <div class="products-grid">

        <?php foreach ($users as $u): ?>
          <div class="product-card">
            <div class="product-info">
              <h3 class="product-title"><?= htmlspecialchars($u['name']) ?></h3>
              <p><strong>Email: </strong><?= htmlspecialchars($u['email']) ?></p>
              <p><strong>Role:</strong> <?= $u['is_admin'] ? 'Admin' : 'Customer' ?></p>
              <p><strong>Joined:</strong> <?= $u['created_at'] ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

<?php endif; ?>

<?php include 'config/footer.php'; ?>