<?php
include 'config/header.php';
$pageTitle = 'Sign Up - ShopEase';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name  = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $pw    = $_POST['password'] ?? '';
  $pw2   = $_POST['confirm_password'] ?? '';

  if (!$name)    $errors[] = 'Name is required';
  if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
  if (!$pw)      $errors[] = 'Password is required';
  if ($pw !== $pw2) $errors[] = 'Passwords must match';

  if (!$errors) {
    // ensure unique
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
      $errors[] = 'Email already in use';
    } else {
      $hash = password_hash($pw, PASSWORD_DEFAULT);
      $stmt = $pdo->prepare("INSERT INTO users (name,email,password) VALUES (?,?,?)");
      $stmt->execute([$name, $email, $hash]);
      header('Location: login.php');
      exit;
    }
  }
}
?>
<div class="form-container">
  <h2 class="text-center mb-3">Create Your Account</h2>
  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <?php foreach ($errors as $e): ?>
        <p><?= htmlspecialchars($e) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <form method="post" class="mt-2">
    <div class="form-group">
      <label for="name">Name</label>
      <input type="text" id="name" name="name" class="form-control" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" class="form-control" required>
    </div>
    <div class="form-group">
      <label for="confirm_password">Confirm Password</label>
      <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
    </div>
    <div class="form-group">
      <button type="submit" class="btn btn-primary" style="width:100%;">Sign Up</button>
    </div>
    <div class="text-center">
      <p>Already have an account? <a href="<?= $base ?>/login.php">Login here</a></p>
    </div>
  </form>
</div>
<?php include 'config/footer.php'; ?>
