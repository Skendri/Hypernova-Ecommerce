<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/api_helpers.php';
require_once __DIR__ . '/../includes/cart_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') send_json(405, ['success' => false, 'message' => 'Method not allowed.']);
$userId = require_user_id();
if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) send_json(403, ['success' => false, 'message' => 'Your session expired. Refresh and try again.']);
$name = trim((string)($_POST['name'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$address = trim((string)($_POST['address'] ?? ''));
if ($name === '' || strlen($name) > 120 || $phone === '' || strlen($phone) > 30 || $address === '' || strlen($address) > 500) send_json(422, ['success' => false, 'message' => 'Enter a valid name, phone number, and delivery address.']);
$cart = cart_items();
if (!$cart) send_json(422, ['success' => false, 'message' => 'Your cart is empty.']);
try {
    $linkConnect->begin_transaction();
    $orderLines = [];
    $totalCents = 0;
    $productStmt = $linkConnect->prepare("SELECT id, user_id, title, price FROM products WHERE id = ? AND status = 'active' FOR UPDATE");
    foreach ($cart as $line) {
        $productId = (int)($line['product_id'] ?? 0);
        $qty = max(1, min(9, (int)($line['quantity'] ?? 1)));
        $productStmt->bind_param('i', $productId);
        $productStmt->execute();
        $product = $productStmt->get_result()->fetch_assoc();
        if (!$product) throw new RuntimeException('A product in your cart is no longer available.');
        $unitCents = (int)round((float)$product['price'] * 100);
        $totalCents += $unitCents * $qty;
        $orderLines[] = [$product, $qty, (string)($line['size'] ?? ''), (string)($line['color'] ?? '')];
    }
    $total = number_format($totalCents / 100, 2, '.', '');
    $stmt = $linkConnect->prepare("INSERT INTO orders (user_id, total, shipping_name, shipping_phone, shipping_address) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('issss', $userId, $total, $name, $phone, $address);
    $stmt->execute();
    $orderId = (int)$linkConnect->insert_id;
    $itemStmt = $linkConnect->prepare('INSERT INTO order_items (order_id, product_id, seller_id, title, unit_price, quantity, size, color) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($orderLines as [$product, $qty, $size, $color]) {
        $productId = (int)$product['id']; $sellerId = (int)$product['user_id']; $title = (string)$product['title']; $unitPrice = (string)$product['price'];
        $itemStmt->bind_param('iiississ', $orderId, $productId, $sellerId, $title, $unitPrice, $qty, $size, $color);
        $itemStmt->execute();
    }
    $linkConnect->commit();
    $_SESSION['cart'] = [];
    send_json(201, ['success' => true, 'order_id' => $orderId, 'total' => $total, 'message' => 'Order placed. Payment is due on delivery.']);
} catch (Throwable $error) {
    $linkConnect->rollback();
    send_json(422, ['success' => false, 'message' => $error instanceof RuntimeException ? $error->getMessage() : 'Could not place your order. Please try again.']);
}
