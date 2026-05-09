if ('scrollRestoration' in history) {
  history.scrollRestoration = 'manual';
}
window.scrollTo(0, 0);

let PRODUCTS = [];
let WHATSAPP_NUMBER = "923366660334";
const LEAD_HOURS = 24;
const CURRENCY = "PKR";
const FALLBACK_IMAGE = "https://images.pexels.com/photos/291528/pexels-photo-291528.jpeg?auto=compress&cs=tinysrgb&w=1200";

const state = {
  activeCategory: "All",
  cart: []
};

// Fetch dynamic data from API
async function loadData() {
    try {
        const res = await fetch('api.php');
        const data = await res.json();
        PRODUCTS = data.products;
        if (data.settings && data.settings.whatsapp_number) {
            WHATSAPP_NUMBER = data.settings.whatsapp_number;
        }
        if (data.settings && data.settings.store_logo) {
            const logoEl = document.getElementById('storeLogo');
            if (logoEl) {
                logoEl.src = data.settings.store_logo;
                logoEl.style.display = 'block';
            }
        }
        init();
    } catch (e) {
        console.error("Failed to load products API", e);
    }
}

const floatingCart = document.getElementById("floatingCart");
const cartBadge = document.getElementById("cartBadge");
const productGrid = document.getElementById("productGrid");
const categoryFilters = document.getElementById("categoryFilters");
const cartItems = document.getElementById("cartItems");
const cartTotal = document.getElementById("cartTotal");
const checkoutForm = document.getElementById("checkoutForm");
const checkoutError = document.getElementById("checkoutError");
const deliveryTime = document.getElementById("deliveryTime");
const quickViewModal = document.getElementById("quickViewModal");
const modalContent = document.getElementById("modalContent");

function money(value) {
  return `${CURRENCY} ${Number(value).toFixed(2)}`;
}

function categories() {
  return ["All", ...new Set(PRODUCTS.map((p) => p.category))];
}

function renderCategories() {
  categoryFilters.innerHTML = categories()
    .map((cat) => `<button class="chip ${cat === state.activeCategory ? "active" : ""}" data-cat="${cat}" type="button">${cat}</button>`)
    .join("");
}

function filteredProducts() {
  if (state.activeCategory === "All") return PRODUCTS;
  return PRODUCTS.filter((p) => p.category === state.activeCategory);
}

function renderProducts() {
  const cards = filteredProducts()
    .map(
      (p) => `
      <article class="product-card glass">
        <img src="${p.image}" alt="${p.title}" onerror="this.onerror=null;this.src='${FALLBACK_IMAGE}'">
        <h3>${p.title}</h3>
        <p>${p.description}</p>
        <div class="price">${money(p.price)}</div>
        <div class="btn-row">
          <button class="btn-alt quick-view" data-id="${p.id}" type="button">Quick View</button>
          <button class="add-cart" data-id="${p.id}" type="button">Add to Cart</button>
        </div>
      </article>
    `
    )
    .join("");
  productGrid.innerHTML = cards || `<div class="glass product-card">No products found.</div>`;
}

function renderCart() {
  const totalQty = state.cart.reduce((sum, item) => sum + item.qty, 0);
  cartBadge.textContent = totalQty;
  cartBadge.style.display = totalQty > 0 ? "flex" : "none";

  if (!state.cart.length) {
    cartItems.innerHTML = "<p>Cart is empty.</p>";
    cartTotal.textContent = money(0);
    return;
  }

  cartItems.innerHTML = state.cart
    .map((item) => `<div class="cart-item"><span>${item.title} x ${item.qty}</span><span>${money(item.qty * item.price)}</span></div>`)
    .join("");

  const total = state.cart.reduce((sum, item) => sum + item.qty * item.price, 0);
  cartTotal.textContent = money(total);
}

function addToCart(id) {
  const product = PRODUCTS.find((p) => p.id === id);
  if (!product) return;

  const existing = state.cart.find((item) => item.id === id);
  if (existing) existing.qty += 1;
  else state.cart.push({ id: product.id, title: product.title, price: product.price, qty: 1, image: product.image });
  renderCart();
  
  floatingCart.classList.remove("cart-bump");
  void floatingCart.offsetWidth;
  floatingCart.classList.add("cart-bump");
}

function openQuickView(id) {
  const product = PRODUCTS.find((p) => p.id === id);
  if (!product) return;

  modalContent.innerHTML = `
    <img src="${product.image}" alt="${product.title}" onerror="this.onerror=null;this.src='${FALLBACK_IMAGE}'">
    <div class="modal-info">
      <h3>${product.title}</h3>
      <p>${product.description}</p>
      <p class="price">${money(product.price)}</p>
      <button id="modalAddToCart" type="button">Add to Cart</button>
    </div>
  `;

  quickViewModal.classList.add("open");
  document.getElementById("modalAddToCart").addEventListener("click", () => {
    addToCart(id);
    quickViewModal.classList.remove("open");
  });
}

function closeModal() {
  quickViewModal.classList.remove("open");
}

function validateLeadTime(dateTimeValue) {
  const selected = new Date(dateTimeValue.replace(" ", "T")).getTime();
  const min = Date.now() + LEAD_HOURS * 60 * 60 * 1000;
  return Number.isFinite(selected) && selected >= min;
}

function generateWhatsAppMessage(customerName, phone, address, delivery) {
  const items = state.cart.map((item) => `${item.title} x ${item.qty}`).join("\n- ");
  const total = state.cart.reduce((sum, item) => sum + item.qty * item.price, 0);

  return [
    "🔔 *You have a New order!* 🔔",
    "",
    "*The Crust Hub Order*",
    "------------------",
    `Customer: ${customerName}`,
    `Phone: ${phone}`,
    `Address: ${address}`,
    `Items: \n- ${items}`,
    `Total: ${money(total)}`,
    `Delivery: ${delivery}`
  ].join("\n");
}

function placeWhatsAppOrder(msg) {
  const cleanNumber = String(WHATSAPP_NUMBER).replace(/\D/g, "");
  const url = `https://wa.me/${cleanNumber}?text=${encodeURIComponent(msg)}`;
  const link = document.createElement("a");
  link.href = url;
  link.target = "_blank";
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}

let pendingOrderMessage = "";

function bindEvents() {
  categoryFilters.addEventListener("click", (e) => {
    const btn = e.target.closest(".chip");
    if (!btn) return;
    state.activeCategory = btn.dataset.cat;
    renderCategories();
    renderProducts();
    window.scrollTo({ top: 0, behavior: "smooth" });
  });

  productGrid.addEventListener("click", (e) => {
    const addBtn = e.target.closest(".add-cart");
    const quickBtn = e.target.closest(".quick-view");
    if (addBtn) addToCart(Number(addBtn.dataset.id));
    if (quickBtn) openQuickView(Number(quickBtn.dataset.id));
  });

  document.getElementById("closeModal").addEventListener("click", closeModal);
  document.querySelector(".modal-backdrop").addEventListener("click", closeModal);

  floatingCart.addEventListener("click", () => {
    document.querySelector(".checkout").scrollIntoView({ behavior: "smooth" });
  });

  checkoutForm.addEventListener("submit", (e) => {
    e.preventDefault();
    checkoutError.textContent = "";

    const customerName = document.getElementById("customerName").value.trim();
    const phone = document.getElementById("customerPhone").value.trim();
    const address = document.getElementById("customerAddress").value.trim();
    const delivery = deliveryTime.value.trim();

    if (!customerName || customerName.length < 2) {
      checkoutError.textContent = "Please enter a valid customer name.";
      return;
    }
    if (!phone || phone.length < 10) {
      checkoutError.textContent = "Please enter a valid mobile number.";
      return;
    }
    if (!address || address.length < 5) {
      checkoutError.textContent = "Please enter a complete delivery address.";
      return;
    }
    if (!state.cart.length) {
      checkoutError.textContent = "Your cart is empty.";
      return;
    }
    if (!delivery) {
      checkoutError.textContent = "Please select delivery date/time.";
      return;
    }
    if (!validateLeadTime(delivery)) {
      checkoutError.textContent = "Order must be placed 24 hours in advance.";
      return;
    }

    pendingOrderMessage = generateWhatsAppMessage(customerName, phone, address, delivery);
    
    // Populate POS Receipt
    document.getElementById("r-date").textContent = new Date().toLocaleString();
    document.getElementById("r-customer").textContent = customerName;
    document.getElementById("r-phone").textContent = phone;
    document.getElementById("r-address").textContent = address;
    document.getElementById("r-delivery").textContent = delivery;
    
    document.getElementById("r-items").innerHTML = state.cart.map(item => `
      <tr>
        <td style="text-align: left; padding-right: 8px; padding-top: 6px; padding-bottom: 6px;">
          <div style="display: flex; align-items: center; gap: 8px;">
            <img src="${item.image}" style="width: 36px; height: 36px; object-fit: cover; border-radius: 4px;" onerror="this.onerror=null;this.src='${FALLBACK_IMAGE}'" alt="${item.title}">
            <span>${item.title}</span>
          </div>
        </td>
        <td style="text-align: center; vertical-align: middle;">${item.qty}</td>
        <td style="text-align: right; vertical-align: middle;">${money(item.qty * item.price)}</td>
      </tr>
    `).join("");
    
    const total = state.cart.reduce((sum, item) => sum + item.qty * item.price, 0);
    document.getElementById("r-total").textContent = money(total);

    document.getElementById("orderPreviewModal").classList.add("open");
  });

  document.getElementById("closePreviewModal").addEventListener("click", () => {
    document.getElementById("orderPreviewModal").classList.remove("open");
  });

  document.querySelector(".preview-backdrop").addEventListener("click", () => {
    document.getElementById("orderPreviewModal").classList.remove("open");
  });

  document.getElementById("printOrderBtn").addEventListener("click", () => {
    window.print();
  });

  document.getElementById("confirmWhatsappBtn").addEventListener("click", () => {
    if (!pendingOrderMessage) return;
    
    // Save to Database
    const payload = {
        customerName: document.getElementById("customerName").value.trim(),
        phone: document.getElementById("customerPhone").value.trim(),
        address: document.getElementById("customerAddress").value.trim(),
        delivery: deliveryTime.value.trim(),
        items: state.cart,
        total: state.cart.reduce((sum, item) => sum + item.qty * item.price, 0)
    };

    fetch('order_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).catch(err => console.error("Error saving order:", err));

    placeWhatsAppOrder(pendingOrderMessage);
    
    document.getElementById("orderPreviewModal").classList.remove("open");
    state.cart = [];
    renderCart();
    checkoutForm.reset();
    
    // Show success toast
    const toast = document.createElement("div");
    toast.textContent = "✅ Order Processed Successfully!";
    Object.assign(toast.style, {
      position: "fixed", bottom: "30px", left: "50%", transform: "translateX(-50%)",
      background: "#25d366", color: "white", padding: "12px 24px",
      borderRadius: "30px", fontSize: "16px", fontWeight: "bold",
      boxShadow: "0 4px 15px rgba(37, 211, 102, 0.4)", zIndex: "9999",
      opacity: "0", transition: "opacity 0.3s, bottom 0.3s"
    });
    document.body.appendChild(toast);
    setTimeout(() => { toast.style.opacity = "1"; toast.style.bottom = "50px"; }, 10);
    setTimeout(() => {
      toast.style.opacity = "0"; toast.style.bottom = "30px";
      setTimeout(() => toast.remove(), 300);
    }, 3500);
    
    window.scrollTo({ top: 0, behavior: "smooth" });
    pendingOrderMessage = "";
  });
}

function init() {
  flatpickr("#deliveryTime", {
    enableTime: true,
    dateFormat: "Y-m-d H:i",
    minDate: new Date(Date.now() + LEAD_HOURS * 60 * 60 * 1000),
    onReady: function(selectedDates, dateStr, instance) {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.innerHTML = "✅ Confirm & Close";
      btn.style.width = "100%";
      btn.style.padding = "12px";
      btn.style.background = "#27ae60";
      btn.style.color = "white";
      btn.style.border = "none";
      btn.style.cursor = "pointer";
      btn.style.fontWeight = "bold";
      btn.style.fontSize = "14px";
      btn.style.marginTop = "5px";
      btn.style.borderBottomLeftRadius = "5px";
      btn.style.borderBottomRightRadius = "5px";
      btn.addEventListener("click", function() {
          instance.close();
      });
      instance.calendarContainer.appendChild(btn);
    }
  });
  renderCategories();
  renderProducts();
  renderCart();
  bindEvents();
}

loadData();
