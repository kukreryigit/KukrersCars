<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include 'db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    if ($username === '' || $email === '' || strlen($pass) < 4) {
        $error = 'Please fill all fields (password at least 4 characters).';
    } else {
        try {
            $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
            $check->bind_param("s", $email);
            $check->execute();
            $res = $check->get_result();
            $exists = ($res && $res->num_rows > 0);
            $check->close();

            if ($exists) {
                $error = 'This email is already registered.';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $username, $email, $hash);
                $stmt->execute();

                $_SESSION['user_id'] = (int)$conn->insert_id;
                $_SESSION['user_name'] = $username;
                $stmt->close();

                header("Location: checkout.php");
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Could not create account.';
        }
    }
}

include 'header.php';
?>

<main class="cart-page">
  <h1>Sign Up</h1>
  <?php if ($error !== ''): ?>
    <p><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>
  <form method="post">
    <input type="text" name="username" placeholder="Username" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Create Account</button>
  </form>
  <p>Already have an account? <a href="login.php">Log in</a></p>
</main>
</body>
</html>