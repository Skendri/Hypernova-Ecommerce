<?php
require_once __DIR__ . '/../includes/session.php';
if (empty($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><title>Checkout | Hypernova</title></head>
<body><?php include '../components/navbar.php'; ?><main class="container py-5" style="max-width:760px"><h1>Delivery details</h1><p>Payment method: cash on delivery. Your total is calculated from current listing prices when you place the order.</p><form id="checkoutForm" class="card card-body gap-3"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"><label>Name<input class="form-control" name="name" maxlength="120" required></label><label>Phone<input class="form-control" name="phone" maxlength="30" required></label><label>Delivery address<textarea class="form-control" name="address" maxlength="500" required></textarea></label><p id="checkoutMessage" role="status" class="mb-0"></p><button class="btn btn-primary" type="submit">Place order</button><a href="cart.php">Back to cart</a></form></main>
<script>
document.getElementById('checkoutForm').addEventListener('submit', async (event) => {
  event.preventDefault(); const form = event.currentTarget; const button = form.querySelector('button'); const message = document.getElementById('checkoutMessage'); button.disabled = true; message.textContent = 'Placing order…';
  try { const response = await fetch('../api/checkout.php', {method:'POST', body:new FormData(form)}); const result = await response.json(); if (!response.ok || !result.success) throw new Error(result.message || 'Could not place order.'); message.textContent = `${result.message} Order #${result.order_id}, total $${Number(result.total).toFixed(2)}.`; form.reset(); }
  catch (error) { message.textContent = error.message; button.disabled = false; }
});
</script></body></html>
