document.addEventListener("DOMContentLoaded", () => {
  const itemsElement = document.getElementById("cartItems");
  const totalElement = document.getElementById("cartTotal");
  const quantityElement = document.getElementById("cartQuantity");
  const checkoutButton = document.getElementById("checkoutButton");
  const money = (value) => `$${Number(value || 0).toFixed(2)}`;

  function imageFor(value) {
    try {
      const images = JSON.parse(value);
      value = Array.isArray(images) ? images[0] : value;
    } catch (_) {}
    if (typeof value !== "string") return "https://placehold.co/160x160?text=Product";
    if (/^https?:\/\//i.test(value)) return value;
    if (/^(?:assets\/)?uploads\/[\w./-]+$/i.test(value)) return `../assets/${value.replace(/^assets\//, "")}`;
    return "https://placehold.co/160x160?text=Product";
  }

  async function request(data) {
    const response = await fetch("../api/cart.php", {
      method: "POST",
      body: new URLSearchParams(data),
    });
    return response.json();
  }

  async function load() {
    const response = await fetch("../api/cart.php");
    const payload = await response.json();
    const items = payload.data || [];
    itemsElement.innerHTML = "";
    if (!items.length) {
      itemsElement.innerHTML =
        '<div class="cart-empty">Your cart is empty. <a href="allProducts.php">Browse products</a></div>';
      totalElement.textContent = "$0.00";
      quantityElement.textContent = "0";
      checkoutButton.disabled = true;
      updateNavCount(0);
      return;
    }
    let total = 0,
      count = 0;
    items.forEach((item) => {
      total += Number(item.price) * item.quantity;
      count += Number(item.quantity);
      const card = document.createElement("article");
      card.className = "card cart-item shadow-sm border-0 mb-3";
      const body = document.createElement("div"); body.className = "card-body d-flex gap-3";
      const image = document.createElement("img"); image.src = imageFor(item.image); image.alt = "";
      const details = document.createElement("div"); details.className = "flex-grow-1";
      const category = document.createElement("span"); category.className = "badge text-bg-light"; category.textContent = item.category || "Product";
      const title = document.createElement("h2"); title.className = "h5 mt-2"; title.textContent = item.title || "Product";
      const options = document.createElement("p"); options.className = "text-muted small mb-2"; options.textContent = [item.size && `Size: ${item.size}`, item.color && `Color: ${item.color}`].filter(Boolean).join(" Â· ");
      const price = document.createElement("strong"); price.textContent = money(item.price); details.append(category, title, options, price);
      const controls = document.createElement("div"); controls.className = "text-end";
      const remove = document.createElement("button"); remove.className = "btn btn-sm btn-outline-danger remove"; remove.textContent = "Remove";
      const quantity = document.createElement("div"); quantity.className = "input-group input-group-sm mt-3 quantity";
      const decrease = document.createElement("button"); decrease.className = "btn btn-outline-secondary decrease"; decrease.textContent = "âˆ’";
      const quantityInput = document.createElement("input"); quantityInput.className = "form-control text-center"; quantityInput.value = item.quantity; quantityInput.readOnly = true;
      const increase = document.createElement("button"); increase.className = "btn btn-outline-secondary increase"; increase.textContent = "+";
      quantity.append(decrease, quantityInput, increase); controls.append(remove, quantity); body.append(image, details, controls); card.append(body);
      card.querySelector(".remove").onclick = async () => {
        await request({ action: "remove", key: item.key });
        load();
      };
      card.querySelector(".decrease").onclick = async () => {
        await request({
          action: "update",
          key: item.key,
          quantity: item.quantity - 1,
        });
        load();
      };
      card.querySelector(".increase").onclick = async () => {
        await request({
          action: "update",
          key: item.key,
          quantity: item.quantity + 1,
        });
        load();
      };
      itemsElement.appendChild(card);
    });
    totalElement.textContent = money(total);
    quantityElement.textContent = count;
    checkoutButton.disabled = false;
    updateNavCount(count);
  }

  function updateNavCount(count) {
    const badge = document.getElementById("cartCount");
    if (badge) badge.textContent = count;
  }
  checkoutButton.addEventListener("click", () => { window.location.href = "checkout.php"; });
  load();
});
