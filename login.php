<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include 'db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $user = null;

    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $stmt->close();
    }

    if ($user && (password_verify($pass, $user['password']) || hash_equals((string)$user['password'], $pass))) {
        $uid = $user['user_id'] ?? $user['id'] ?? null;
        if ($uid !== null) {
            $_SESSION['user_id'] = (int)$uid;
            $_SESSION['user_name'] = $user['username'] ?? $user['name'] ?? $email;
            header("Location: checkout.php");
            exit;
        }
    }

    $error = "Wrong email or password.";
}

include 'header.php';
?>

<main class="cart-page">
  <h1>Log In</h1>
  <?php if ($error !== ''): ?>
    <p><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>
  <form method="post">
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Login</button>
  </form>
  <p>Don't have an account? <a href="register.php">Sign up</a></p>
</main>
</body>
</html>
