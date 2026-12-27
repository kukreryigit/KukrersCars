<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include 'db.php';
$_SESSION['cart'] ??= [];

if (isset($_GET['add'])) {
    $id = (int)$_GET['add'];
    if ($id > 0) $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    header('Location: cart.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $act = $_POST['act'] ?? '';
    if ($act === 'inc' && isset($_SESSION['cart'][$id])) $_SESSION['cart'][$id]++;
    if ($act === 'dec' && isset($_SESSION['cart'][$id]) && --$_SESSION['cart'][$id] <= 0) unset($_SESSION['cart'][$id]);
    if ($act === 'del') unset($_SESSION['cart'][$id]);
    if ($act === 'clear') $_SESSION['cart'] = [];
    header('Location: cart.php'); exit;
}

$items = []; $subtotal = 0; $units = 0;
if ($_SESSION['cart']) {
    $ids = implode(',', array_map('intval', array_keys($_SESSION['cart'])));
    $res = $conn->query("SELECT id,brand,model,year,mileage,price,image FROM cars WHERE id IN ($ids)");
    while ($res && $r = $res->fetch_assoc()) {
        $q = (int)($_SESSION['cart'][$r['id']] ?? 0);
        if ($q < 1) continue;
        $line = (float)$r['price'] * $q; $subtotal += $line; $units += $q;
        $items[] = $r + ['qty' => $q, 'line' => $line];
    }
}
include 'header.php';
$checkoutHref = !empty($_SESSION['user_id']) ? 'checkout.php' : 'login.php';
$checkoutLabel = !empty($_SESSION['user_id']) ? 'Proceed to Checkout' : 'Proceed to Login &amp; Reserve';
?>
<main class="cart-page">
  <div class="cart-header">
    <div><h1>Shopping Cart</h1><p>Review selected vehicles before reservation.</p></div>
    <a href="cars.php" class="cart-back-link">&larr; Continue Browsing</a>
  </div>
  <?php if (!$items): ?>
    <div class="cart-empty"><h2>Your cart is empty</h2><a href="cars.php" class="car-btn">Explore Inventory</a></div>
  <?php else: ?>
    <div class="cart-layout">
      <div class="cart-items">
        <?php foreach ($items as $it): ?>
          <article class="cart-item">
            <img src="<?= htmlspecialchars($it['image']) ?>" alt="" class="cart-thumb">
            <div class="cart-item-info">
              <span class="car-meta"><?= (int)$it['year'] ?> &bull; <?= number_format((int)$it['mileage']) ?> km</span>
              <h2><?= htmlspecialchars($it['brand'].' '.$it['model']) ?></h2>
              <p class="cart-unit-price"><?= number_format((float)$it['price'], 2) ?> TL each</p>
            </div>
            <div class="cart-controls">
              <form method="post" class="qty-form">
                <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                <button name="act" value="dec" class="qty-btn">-</button>
                <span class="qty-value"><?= (int)$it['qty'] ?></span>
                <button name="act" value="inc" class="qty-btn">+</button>
              </form>
              <strong class="cart-line-total"><?= number_format((float)$it['line'], 2) ?> TL</strong>
              <form method="post"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>"><button name="act" value="del" class="cart-remove-btn">Remove</button></form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <aside class="cart-summary">
        <h2>Order Summary</h2>
        <div class="summary-row"><span>Vehicles</span><strong><?= (int)$units ?></strong></div>
        <div class="summary-row summary-total"><span>Subtotal</span><strong><?= number_format((float)$subtotal, 2) ?> TL</strong></div>
        <a href="<?= htmlspecialchars($checkoutHref) ?>" class="cart-checkout-btn"><?= $checkoutLabel ?></a>
        <form method="post" class="clear-cart-form"><button name="act" value="clear" class="cart-clear-btn">Clear Cart</button></form>
      </aside>
    </div>
  <?php endif; ?>
</main>
<footer class="site-footer">
    <p>This is a university project for educational purposes only, with no commercial intent.</p>
</footer>
</body></html>