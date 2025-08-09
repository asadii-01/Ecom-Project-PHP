<?php
// config/header.php
require __DIR__ . '/connection.php';

// Compute base URL
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if ($base === '/')
  $base = '';

// Grab the current user (if any)
$user = $_SESSION['user'] ?? null;

// Count cart items for the 🛒 badge
$cartCount = 0;
if ($user) {
  $stmt = $pdo->prepare("SELECT SUM(ci.quantity) as total_items 
      FROM cart_items ci 
      WHERE ci.user_id = ?");
  $stmt->execute([$user['id']]);
  $cartCount = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars($pageTitle ?? 'ShopEase') ?></title>
  <link rel="stylesheet" href="<?= $base ?>/public/css/style.css">
</head>

<body>

  <header class="header">
    <nav class="nav-container">
      <a href="<?= $base ?>/index.php" class="logo">ShopEase</a>
      <ul class="nav-menu">
        <li><a href="<?= $base ?>/index.php">Home</a></li>
        <li><a href="<?= $base ?>/products.php">Products</a></li>

        <?php if (!$user): ?>
          <!-- not logged in -->
          <li><a href="<?= $base ?>/login.php">Login</a></li>
          <li><a href="<?= $base ?>/signup.php">Sign Up</a></li>

        <?php else: ?>
          <?php if ($user['is_admin']): ?>
            <!-- admin -->
            <li><a href="<?= $base ?>/adminDashboard.php">Admin</a></li>
          <?php endif; ?>
          <?php if (!$user['is_admin']): ?>
            <li><a href="<?= $base ?>/orders.php">My Orders</a></li>
          <?php endif; ?>



          <li>
            <form method="post" action="<?= $base ?>/logout.php" style="display:inline;">
              <span class="user-name"><?= $user['name'] ?></span>
              <button type="submit" class="btn btn-link btn-danger">Logout</button>
            </form>
          </li>
        <?php endif; ?>
      </ul>

      <?php if ($user && !$user['is_admin']): ?>
        <div class="cart-icon">
          <a href="<?= $base ?>/cart.php" style="color: white; text-decoration: none;">🛒</a>
          <span class="card-count"
            style="  position: absolute; top: -8px;right: -8px;  background: #ff4757 !important; color: white;
            border-radius: 50%;  width: 20px;  height: 20px;  display: flex;  align-items: center;  justify-content: center;  font-size: 0.8rem;  font-weight: bold;"><?= $cartCount ?></span>
        </div>
      <?php endif; ?>
    </nav>
  </header>

  <main class="container">