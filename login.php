<?php
include 'config/header.php';
$pageTitle = 'Login - ShopEase';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $pw    = $_POST['password'] ?? '';
  if (!$email || !$pw) {
    $errors[] = 'Both email and password are required';
  } else {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email=?");
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if (!$u || !password_verify($pw, $u['password'])) {
      $errors[] = 'Invalid credentials';
    } else {
      $_SESSION['user'] = [
        'id'=>$u['id'],
        'name'=>$u['name'],
        'email'=>$u['email'],
        'is_admin'=> (bool)$u['is_admin']
      ];
      header('Location: index.php');
      exit;
    }
  }
}
?>
<div class="form-container">
  <h2 class="text-center mb-3">Login to Your Account</h2>
  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <?php foreach ($errors as $e): ?>
        <p><?= htmlspecialchars($e) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <form method="post">
    <div class="form-group">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" class="form-control" required>
    </div>
    <div class="form-group">
      <button type="submit" class="btn btn-primary" style="width:100%;">Login</button>
    </div>
    <div class="text-center">
      <p>Don't have an account? <a href="<?= $base ?>/signup.php">Sign up here</a></p>
    </div>
  </form>
</div>
<?php include 'config/footer.php'; ?>
