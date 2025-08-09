<?php
include 'config/header.php';

if (empty($_SESSION['user'])) {
  header('Location: login.php');
  exit;
}
$uid = $_SESSION['user']['id'];

// Fetch User Orders
$ords = $pdo->prepare("
    SELECT o.*, COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$ords->execute([$uid]);
$orders = $ords->fetchAll();

$orderItems = [];
if (isset($_GET['order_id'])) {
  $orderId = $_GET['order_id'];
  $ordIs = $pdo->prepare("
        SELECT oi.*, p.name, p.image_url
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
  $ordIs->execute([$orderId]);
  $orderItems = $ordIs->fetchAll();
}

$pageTitle = 'My Orders - ShopEase';
?>

<h1 class="text-center mb-3">My Orders</h1>

<?php if (empty($orders)): ?>
  <div class="text-center">
    <h3>No orders found</h3>
    <p>You haven't placed any orders yet.</p>
    <a href="/products" class="btn btn-primary">Start Shopping</a>
  </div>
<?php else: ?>
  <?php foreach ($orders as $o): ?>
    <div class="product-card" style="margin-bottom: 2rem;">
      <div class="product-info">
        <div class="flex justify-between items-center mb-2">
          <h3>Order #<?= $o['id'] ?></h3>
          <span class="badge" style="
                        padding: 0.5rem 1rem; 
                        border-radius: 20px; 
                        font-size: 0.9rem;
                        background: <?= ($o['status'] === 'cancelled' ? '#dc3545' : '') || $o['status'] === 'shipped' || $o['status'] === 'delivered' ? '#28a745' : '#ffc107' ?>;
                        color: white;">
            <?= ucfirst($o['status']) ?>
          </span>
        </div>

        <p><strong>Date:</strong> <?= $o['created_at'] ?></p>
        <p><strong>Total:</strong> $<?= number_format($o['total_amount'], 2) ?></p>
        <p><strong>Items:</strong> <?= $o['item_count'] ?> items</p>

        <div class="flex gap-2 mt-3">
          <a href="orders.php?order_id=<?= $o['id'] ?>" class="btn btn-primary">
            View Details
          </a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php if (!empty($orderItems)): ?>
  <!-- Display Modal for Order Details -->
  <div class="order-modal" style="
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 1000;">

    <div style="
            background: white;
            padding: 2rem;
            border-radius: 10px;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            width: 90%;">

      <div class="flex justify-between items-center mb-3">
        <h2>Order #<?= $orderItems[0]['order_id'] ?></h2>
        <a href="orders.php" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">×</a>
      </div>

      <div class="mb-3">
        <p><strong>Date:</strong> <?= $orders[0]['created_at'] ?></p>
        <p><strong>Status:</strong> <?= strtoupper($orders[0]['status']) ?></p>
        <p><strong>Total:</strong> $<?= number_format($orders[0]['total_amount'], 2) ?></p>
      </div>

      <h3>Order Items</h3>
      <div class="cart-items">
        <?php foreach ($orderItems as $item): ?>
          <div class="cart-item">
            <img src="<?= $item['image_url'] ?>" alt="<?= $item['name'] ?>"
              style="width: 60px; height: 60px; object-fit: cover;">
            <div class="cart-item-info">
              <h4 class="cart-item-title"><?= $item['name'] ?></h4>
              <p class="cart-item-price"><?= '$' . number_format($item['price'], 2) ?> × <?= $item['quantity'] ?></p>
            </div>
            <div class="cart-item-actions">
              <p class="cart-item-price"><?= '$' . number_format($item['price'] * $item['quantity'], 2) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="text-center mt-3">
        <a href="orders.php" class="btn">Close</a>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php include 'config/footer.php'; ?>