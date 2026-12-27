<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$cart = $_SESSION['cart'] ?? [];
$items = [];
$total = 0.0;

if (is_array($cart) && !empty($cart)) {
    $ids = array_values(array_filter(array_map('intval', array_keys($cart))));
    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));

        $stmt = $conn->prepare("SELECT id, brand, model, price, stock FROM cars WHERE id IN ($placeholders)");
        if ($stmt) {
            $stmt->bind_param($types, ...$ids);
            $stmt->execute();
            $res = $stmt->get_result();

            while ($row = $res->fetch_assoc()) {
                $rawQty = $cart[$row['id']] ?? 1;
                $qty = is_array($rawQty) ? (int)($rawQty['qty'] ?? 1) : (int)$rawQty;
                if ($qty < 1) {
                    continue;
                }
                $line = (float)$row['price'] * $qty;
                $total += $line;
                $row['qty'] = $qty;
                $row['line'] = $line;
                $items[] = $row;
            }
            $stmt->close();
        }
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($items)) {
    $uid = (int)$_SESSION['user_id'];
    $conn->begin_transaction();

    try {
        // 1. Önce her aracın stoğunu kontrol et ve kilitle
        $checkStmt = $conn->prepare("SELECT brand, model, stock FROM cars WHERE id = ? FOR UPDATE");
        if (!$checkStmt) {
            throw new Exception("Stock check query failed.");
        }

        foreach ($items as $it) {
            $carId = (int)$it['id'];
            $qty = (int)$it['qty'];

            $checkStmt->bind_param("i", $carId);
            if (!$checkStmt->execute()) {
                throw new Exception("Stock check failed.");
            }
            $resCheck = $checkStmt->get_result();
            $carRow = $resCheck ? $resCheck->fetch_assoc() : null;

            if (!$carRow || (int)$carRow['stock'] < $qty) {
                throw new Exception("Insufficient stock for " . $it['brand'] . " " . $it['model'] . ".");
            }
        }
        $checkStmt->close();

        // 2. Siparişi kaydet
        $stmt = $conn->prepare("INSERT INTO orders (user_id, total_price) VALUES (?, ?)");
        if (!$stmt) {
            throw new Exception("Order query failed.");
        }
        $stmt->bind_param("id", $uid, $total);
        if (!$stmt->execute()) {
            throw new Exception("Order insert failed.");
        }
        $order_id = $conn->insert_id;
        $stmt->close();

        // 3. Sipariş kalemlerini kaydet ve stoktan düş
        $stmt2 = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        if (!$stmt2) {
            throw new Exception("Order items query failed.");
        }

        $stockStmt = $conn->prepare("UPDATE cars SET stock = stock - ? WHERE id = ? AND stock >= ?");
        if (!$stockStmt) {
            throw new Exception("Stock update query failed.");
        }

        foreach ($items as $it) {
            $productId = (int)$it['id'];
            $qty = (int)$it['qty'];
            $price = (float)$it['price'];

            $stmt2->bind_param("iiid", $order_id, $productId, $qty, $price);
            if (!$stmt2->execute()) {
                throw new Exception("Order item insert failed.");
            }

            $stockStmt->bind_param("iii", $qty, $productId, $qty);
            if (!$stockStmt->execute() || $stockStmt->affected_rows < 1) {
                throw new Exception("Could not update stock for " . $it['brand'] . " " . $it['model'] . ".");
            }
        }
        $stmt2->close();
        $stockStmt->close();

        $conn->commit();
        $_SESSION['cart'] = [];
        header("Location: checkout.php?done=1");
        exit;
    } catch (Throwable $e) {
        $conn->rollback();
        $error = $e->getMessage();
    }
}

$done = isset($_GET['done']) && $_GET['done'] === '1';

include 'header.php';
?>

<main class="cart-page">
  <h1>Checkout</h1>

  <?php if ($error !== ''): ?>
    <p><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <?php if ($done): ?>
    <p>Reservation confirmed. Your order has been saved.</p>
    <a href="cars.php" class="cart-back-link">&larr; Back to Cars</a>
  <?php elseif (empty($items)): ?>
    <p>Your cart is empty.</p>
    <a href="cars.php" class="cart-back-link">&larr; Explore Inventory</a>
  <?php else: ?>
    <div class="cart-summary" style="max-width:500px;">
      <?php foreach ($items as $it): ?>
        <div class="summary-row">
          <span><?= htmlspecialchars($it['brand'] . ' ' . $it['model']) ?> (x<?= (int)$it['qty'] ?>)</span>
          <strong><?= number_format((float)$it['line'], 2) ?> TL</strong>
        </div>
      <?php endforeach; ?>
      <div class="summary-row summary-total">
        <span>Total</span>
        <strong><?= number_format($total, 2) ?> TL</strong>
      </div>
      <form method="post">
        <button type="submit" class="cart-checkout-btn" style="width:100%;border:0;cursor:pointer;">Confirm Reservation</button>
      </form>
    </div>
  <?php endif; ?>
</main>
<?php include 'footer.php'; ?>