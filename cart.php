<?php
include 'config/header.php';
if (empty($_SESSION['user'])) {
  header('Location: login.php');
  exit;
}
$uid = $_SESSION['user']['id'];

// Handle actions: add/update/remove/checkout
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $act = $_POST['action'] ?? '';
  $pid = intval($_POST['product_id'] ?? 0);
  $qty = max(1, intval($_POST['quantity'] ?? 1));

  if ($act === 'add') {
    $st = $pdo->prepare("
      INSERT INTO cart_items (user_id,product_id,quantity)
      VALUES (?,?,?)
      ON DUPLICATE KEY UPDATE quantity=quantity+?
    ");
    $st->execute([$uid,$pid,$qty,$qty]);
  }
  if ($act === 'update') {
    $pdo->prepare("
      UPDATE cart_items SET quantity=?
      WHERE user_id=? AND product_id=?
    ")->execute([$qty,$uid,$pid]);
  }
  if ($act === 'remove') {
    $pdo->prepare("DELETE FROM cart_items WHERE user_id=? AND product_id=?")
        ->execute([$uid,$pid]);
  }
  if ($act === 'checkout') {
    header('Location: orders.php?action=create');
    exit;
  }
}

// Fetch current cart
$items = $pdo->prepare("
  SELECT ci.product_id,ci.quantity,p.name,p.price,p.stock,p.image_url
    FROM cart_items ci
    JOIN products p ON p.id=ci.product_id
   WHERE ci.user_id=?
");
$items->execute([$uid]);
$cart = $items->fetchAll();
$total = array_sum(array_map(fn($i)=>$i['price']*$i['quantity'],$cart));

$pageTitle = 'Shopping Cart - ShopEase';
?>
<h1 class="text-center mb-3">Shopping Cart</h1>

<?php if (empty($cart)): ?>
  <p class="text-center">Your cart is empty.</p>
<?php else: ?>
  <?php foreach($cart as $item): ?>
    <div class="cart-item" data-product-id="<?= $item['product_id'] ?>">
      <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
      <div class="cart-item-info">
        <h3 class="cart-item-title"><?= htmlspecialchars($item['name']) ?></h3>
        <p class="cart-item-price">$<?= number_format($item['price'],2) ?></p>
        <p>Stock: <?= $item['stock'] ?> available</p>
      </div>
      <div class="cart-item-actions">
        <div class="quantity-control">
          <form method="post" style="display:inline;">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
            <button type="submit" name="quantity" value="<?= max(1, $item['quantity']-1) ?>" class="btn">-</button>
          </form>
          <input type="number"
                 class="quantity-input"
                 value="<?= $item['quantity'] ?>"
                 min="1"
                 max="<?= $item['stock'] ?>"
                 onchange="updateQty(<?= $item['product_id'] ?>, this.value)">
          <form method="post" style="display:inline;">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
            <button type="submit" name="quantity" value="<?= $item['quantity']+1 ?>" class="btn">+</button>
          </form>
        </div>
        <form method="post" style="margin-left:1rem;">
          <input type="hidden" name="action" value="remove">
          <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
          <button type="submit" class="btn btn-danger">Remove</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>

  <div class="cart-summary text-center mt-3">
    <p><strong>Total:</strong> $<?= number_format($total,2) ?></p>
    <form method="post">
      <input type="hidden" name="action" value="checkout">
      <button type="submit" class="btn btn-primary">Checkout</button>
    </form>
  </div>

  <script>
    function updateQty(pid, qty) {
      const f = document.createElement('form');
      f.method = 'post'; f.style.display='none';
      const a = document.createElement('input');
      a.name='action'; a.value='update'; f.appendChild(a);
      const p = document.createElement('input');
      p.name='product_id'; p.value=pid; f.appendChild(p);
      const q = document.createElement('input');
      q.name='quantity'; q.value=qty; f.appendChild(q);
      document.body.appendChild(f);
      f.submit();
    }
  </script>
<?php endif; ?>
<?php include 'config/footer.php'; ?>
