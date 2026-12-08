// OldiGoldi — Frontend API Client
// Connects Blade views to the Laravel /api/v1 backend (Sanctum-protected).

(function () {
  'use strict';

  const API_BASE = '/api/v1';
  const TOKEN_KEY = 'oldigoldi_token';

  // ------------------------------------------------------------------
  // Helpers
  // ------------------------------------------------------------------

  function getToken() {
    try {
      return localStorage.getItem(TOKEN_KEY);
    } catch (e) {
      return null;
    }
  }

  function setToken(token) {
    try {
      localStorage.setItem(TOKEN_KEY, token);
    } catch (e) {
      // ignore quota errors
    }
  }

  function removeToken() {
    try {
      localStorage.removeItem(TOKEN_KEY);
    } catch (e) {
      // ignore
    }
  }

  // ------------------------------------------------------------------
  // API client
  // ------------------------------------------------------------------

  window.OG = window.OG || {};

  function currentDestination() {
    var path = window.location.pathname || '/';
    var search = window.location.search || '';
    var hash = window.location.hash || '';
    return path + search + hash;
  }

  function safeReturnTo(value, fallback) {
    var fallbackDestination = fallback || '/';
    if (typeof value !== 'string' || !value.trim()) return fallbackDestination;

    var candidate = value.trim();
    if (candidate.charAt(0) !== '/' || candidate.slice(0, 2) === '//' || candidate.indexOf('\\') !== -1) {
      return fallbackDestination;
    }

    try {
      var parsed = new URL(candidate, window.location.origin);
      if (parsed.origin !== window.location.origin) return fallbackDestination;
      if (parsed.pathname === '/login' || parsed.pathname === '/register' || parsed.pathname === '/akun/logout') {
        return fallbackDestination;
      }
      return parsed.pathname + parsed.search + parsed.hash;
    } catch (e) {
      return fallbackDestination;
    }
  }

  function loginUrl() {
    return '/login?returnTo=' + encodeURIComponent(currentDestination());
  }

  // Default: send unauthenticated users to login with their current destination.
  if (typeof window.OG.onAuthExpired !== 'function') {
    window.OG.onAuthExpired = function () {
      try {
        var p = window.location.pathname || '';
        if (p === '/login' || p === '/register') { return; }
      } catch (e) { /* ignore */ }
      window.location.href = loginUrl();
    };
  }

  window.OG.safeReturnTo = safeReturnTo;
  window.OG.loginUrl = loginUrl;

  window.OG.api = {
    formatRp: function (n) {
      if (n == null) return 'Rp 0';
      return 'Rp ' + Number(n).toLocaleString('id-ID');
    },

    // Core request
    request: async function (method, endpoint, body = null, options = {}) {
      const url = endpoint.startsWith('http') ? endpoint : API_BASE + endpoint;
      const headers = {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      };

      const token = getToken();
      if (token) {
        headers['Authorization'] = 'Bearer ' + token;
      }

      const config = {
        method,
        headers,
        credentials: 'same-origin', // for Sanctum session cookies
      };

      if (body !== null && (method === 'POST' || method === 'PATCH' || method === 'PUT')) {
        config.body = JSON.stringify(body);
      }

      const res = await fetch(url, config);
      const contentType = res.headers.get('content-type') || '';
      const isJson = contentType.includes('application/json');
      let data = null;
      let text = '';

      if (isJson) {
        try {
          data = await res.json();
        } catch (err) {
          data = null;
        }
      } else {
        text = await res.text();
      }

      if (res.status === 401) {
        // Failed login attempts return validation/auth feedback instead of redirecting.
        if (endpoint === '/auth/login') {
          return { ok: false, status: res.status, data: data || { message: 'Invalid email or password.' } };
        }

        // Some shared hydration checks intentionally handle unauthorized state locally.
        if (options.ignoreUnauthorized) {
          return { ok: false, status: res.status, data: data || { message: 'Unauthorized' } };
        }

        removeToken();
        if (window.OG.onAuthExpired) {
          window.OG.onAuthExpired();
        }
        throw new Error('Unauthorized');
      }

      if (!isJson) {
        return { ok: res.ok, status: res.status, text };
      }

      return { ok: res.ok, status: res.status, data };
    },

    get: function (endpoint, options = {}) {
      return this.request('GET', endpoint, null, options);
    },

    post: function (endpoint, body, options = {}) {
      return this.request('POST', endpoint, body, options);
    },

    patch: function (endpoint, body, options = {}) {
      return this.request('PATCH', endpoint, body, options);
    },

    delete: function (endpoint, options = {}) {
      return this.request('DELETE', endpoint, null, options);
    },

    // ------------------------------------------------------------------
    // Auth
    // ------------------------------------------------------------------
    register: function (data) {
      return this.post('/auth/register', data);
    },
    login: function (data) {
      return this.post('/auth/login', data);
    },
    logout: function () {
      return this.request('POST', '/auth/logout', null, { ignoreUnauthorized: true });
    },
    me: function (options = {}) {
      return this.request('GET', '/auth/me', null, options);
    },
    updateProfile: function (data) {
      return this.patch('/me', data);
    },

    // ------------------------------------------------------------------
    // Categories
    // ------------------------------------------------------------------
    categories: function (params = {}) {
      const qs = new URLSearchParams(params).toString();
      return this.get('/categories' + (qs ? '?' + qs : ''));
    },
    createCategory: function (data) {
      return this.post('/categories', data);
    },
    updateCategory: function (id, data) {
      return this.patch('/categories/' + id, data);
    },
    deleteCategory: function (id) {
      return this.delete('/categories/' + id);
    },

    // ------------------------------------------------------------------
    // Products
    // ------------------------------------------------------------------
    createProduct: function (data) {
      return this.post('/products', data);
    },
    updateProduct: function (id, data) {
      return this.patch('/products/' + id, data);
    },
    deleteProduct: function (id) {
      return this.delete('/products/' + id);
    },
    toggleProductStatus: function (id) {
      return this.patch('/products/' + id + '/toggle-status', {});
    },
    products: function (params = {}) {
      const qs = new URLSearchParams(params).toString();
      return this.get('/products' + (qs ? '?' + qs : ''));
    },
    product: function (id) {
      return this.get('/products/' + id);
    },
    getProductImages: function (productId) {
      return this.get('/products/' + productId + '/images');
    },
    createProductImage: function (productId, data) {
      return this.post('/products/' + productId + '/images', data);
    },
    updateProductImage: function (imageId, data) {
      return this.patch('/product-images/' + imageId, data);
    },
    deleteProductImage: function (imageId) {
      return this.delete('/product-images/' + imageId);
    },

    // ------------------------------------------------------------------
    // Cart
    // ------------------------------------------------------------------
    cart: function (options = {}) {
      return this.request('GET', '/cart', null, options);
    },
    addToCart: function (productId, quantity) {
      return this.post('/cart/items', { product_id: productId, quantity: quantity });
    },
    updateCartItem: function (cartItemId, quantity) {
      return this.patch('/cart/items/' + cartItemId, { quantity: quantity });
    },
    removeCartItem: function (cartItemId) {
      return this.delete('/cart/items/' + cartItemId);
    },
    clearCart: function () {
      return this.delete('/cart');
    },

    // ------------------------------------------------------------------
    // Addresses
    // ------------------------------------------------------------------
    addresses: function () {
      return this.get('/addresses');
    },
    createAddress: function (data) {
      return this.post('/addresses', data);
    },

    // ------------------------------------------------------------------
    // Admin users + roles
    // ------------------------------------------------------------------
    adminUsers: function (params = {}) {
      const qs = new URLSearchParams(params).toString();
      return this.get('/admin/users' + (qs ? '?' + qs : ''));
    },
    adminUser: function (id) { return this.get('/admin/users/' + id); },
    updateUserStatus: function (id, accountStatus) { return this.patch('/admin/users/' + id + '/status', { account_status: accountStatus }); },
    updateUserRole: function (id, roleId) { return this.patch('/admin/users/' + id + '/role', { role_id: roleId }); },
    roles: function () { return this.get('/roles'); },

    // ------------------------------------------------------------------
    // Checkout / Orders
    // ------------------------------------------------------------------
    checkout: function (data) {
      return this.post('/checkout', data);
    },
    orders: function (params = {}) {
      const qs = new URLSearchParams(params).toString();
      return this.get('/orders' + (qs ? '?' + qs : ''));
    },
    adminOrders: function (params = {}) {
      const qs = new URLSearchParams(params).toString();
      return this.get('/admin/orders' + (qs ? '?' + qs : ''));
    },
    adminOrderStats: function () {
      return this.get('/admin/orders/stats');
    },
    updateOrderStatus: function (id, status, note) {
      return this.patch('/orders/' + id + '/status', { status: status, note: note || null });
    },
    createShipment: function (orderId, data) {
      return this.post('/orders/' + orderId + '/shipment', Object.assign({ order_id: orderId }, data || {}));
    },
    getShipment: function (id) {
      return this.get('/shipments/' + id);
    },
    syncShipment: function (id) {
      return this.post('/shipments/' + id + '/track', {});
    },
    cancelShipment: function (id) {
      return this.post('/shipments/' + id + '/cancel', {});
    },
    getShipmentTrackingEvents: function (id) {
      return this.get('/shipments/' + id + '/tracking-events');
    },
    order: function (id) {
      return this.get('/orders/' + id);
    },
    cancelOrder: function (id) {
      return this.post('/orders/' + id + '/cancel');
    },

    // ------------------------------------------------------------------
    // Payments
    // ------------------------------------------------------------------
    createPayment: function (orderId, provider) {
      return this.post('/orders/' + orderId + '/payments', { order_id: orderId, provider: provider || 'doku' });
    },
  };

  // ------------------------------------------------------------------
  // Real user + cart shell
  // ------------------------------------------------------------------

  var currentUser = null;
  var currentCart = { items: [] };

  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character];
    });
  }

  function formatRp(value) {
    return window.OG.api.formatRp(Number(value || 0));
  }

  function responseMessage(response, fallback) {
    var data = (response && response.data) || {};
    if (data.errors) {
      var keys = Object.keys(data.errors);
      for (var i = 0; i < keys.length; i++) {
        var messages = data.errors[keys[i]];
        if (Array.isArray(messages) && messages.length) return messages[0];
        if (typeof messages === 'string') return messages;
      }
    }
    if (data.message) return data.message;
    return fallback;
  }

  function toast(message, type) {
    if (window.OG.dom && window.OG.dom.toast) {
      window.OG.dom.toast(message, type || 'info');
    }
  }

  function dispatchCartUpdated() {
    window.dispatchEvent(new CustomEvent('cart:updated', { detail: currentCart }));
  }

  function clearStoredToken() {
    try { localStorage.removeItem(TOKEN_KEY); } catch (error) { /* ignore */ }
  }

  function setLoggedOut() {
    currentUser = null;
    currentCart = { items: [] };

    var navLogin = document.getElementById('nav-login');
    var navUser = document.getElementById('nav-user-menu');
    var navDropdown = document.getElementById('nav-user-dropdown');
    var navCount = document.getElementById('nav-cart-count');
    if (navLogin) navLogin.hidden = false;
    if (navUser) {
      navUser.hidden = true;
      navUser.classList.remove('is-open');
    }
    if (navDropdown) navDropdown.hidden = true;
    if (navCount) {
      navCount.hidden = true;
      navCount.textContent = '0';
    }

    renderCartDrawer();
  }

  function setLoggedIn(user) {
    currentUser = user || null;
    var name = currentUser && (currentUser.name || currentUser.email) || 'User';
    var avatar = document.getElementById('nav-user-avatar');
    var userName = document.getElementById('nav-user-name');
    var navLogin = document.getElementById('nav-login');
    var navUser = document.getElementById('nav-user-menu');

    if (avatar) avatar.textContent = String(name).charAt(0).toUpperCase();
    if (userName) userName.textContent = name;
    if (navLogin) navLogin.hidden = true;
    if (navUser) navUser.hidden = false;

    hydrateSettings(currentUser);
  }

  function hydrateSettings(user) {
    var name = document.getElementById('set-name');
    var email = document.getElementById('set-email');
    var phone = document.getElementById('set-phone');
    if (name) name.value = user && user.name || '';
    if (email) email.value = user && user.email || '';
    if (phone) phone.value = user && user.phone_number || '';
  }

  function renderCartLogin() {
    var body = document.getElementById('cart-drawer-body');
    if (!body) return;
    body.innerHTML = `
      <div class="cart-empty">
        <h3>Login untuk menggunakan keranjang</h3>
        <p>Kamu harus login untuk mendapatkan akses lebih</p>
        <a href="${escapeHtml(loginUrl())}" class="cart-checkout">LOGIN</a>
      </div>`;
  }

  function renderCartDrawer() {
    var body = document.getElementById('cart-drawer-body');
    var navCount = document.getElementById('nav-cart-count');
    if (!body) return;

    if (!getToken()) {
      if (navCount) {
        navCount.hidden = true;
        navCount.textContent = '0';
      }
      renderCartLogin();
      return;
    }

    var items = Array.isArray(currentCart.items) ? currentCart.items : [];
    var cartCount = items.reduce(function (sum, item) { return sum + Number(item.quantity || 0); }, 0);
    var subtotal = items.reduce(function (sum, item) {
      var product = item.product || {};
      return sum + Number(product.price || 0) * Number(item.quantity || 0);
    }, 0);

    if (navCount) {
      navCount.textContent = String(cartCount);
      navCount.hidden = cartCount < 1;
    }

    if (!items.length) {
      body.innerHTML = `
        <div class="cart-empty">
          <div class="cart-empty-icon">
            <svg viewBox="0 0 24 24" width="28" height="28"><path d="M6 8h12l1 13H5L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
          </div>
          <h3>Keranjangmu masih kosong</h3>
          <p>Temukan perangkat bekas berkualitas di OLDI.</p>
          <a href="/explore" class="cart-checkout">Mulai belanja</a>
        </div>`;
      return;
    }

    var itemMarkup = items.map(function (item) {
      var product = item.product || {};
      var images = Array.isArray(product.images) ? product.images : [];
      var primary = images.find(function (image) { return image.is_primary; }) || images[0] || product.primary_image;
      var imageUrl = primary ? primary.image_url : '';
      var quantity = Number(item.quantity || 1);
      var stock = Number(product.stock || 0);
      var itemId = String(item.cart_item_id);
      var category = product.category && product.category.category_name || 'Elektronik';
      var lineTotal = Number(product.price || 0) * quantity;

      return `
        <div class="cart-item" data-cart-item-id="${escapeHtml(itemId)}">
          <div class="cart-thumb">
            ${imageUrl ? '<img src="' + escapeHtml(imageUrl) + '" alt="' + escapeHtml(product.product_name || '') + '" style="width:100%;height:100%;object-fit:cover;">' :
              '<svg viewBox="0 0 24 24"><path d="M6 8h12l1 13H5L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>'}
          </div>
          <div class="cart-info">
            <small>${escapeHtml(category)}</small>
            <h3>${escapeHtml(product.product_name || 'Produk')}</h3>
            <p class="cart-price">${formatRp(product.price)}</p>
            <div class="qty">
              <button type="button" class="cart-qty-minus" aria-label="Kurangi jumlah" ${quantity <= 1 ? 'disabled' : ''}>−</button>
              <span>${quantity}</span>
              <button type="button" class="cart-qty-plus" aria-label="Tambah jumlah" ${stock && quantity >= stock ? 'disabled' : ''}>+</button>
              <button type="button" class="cart-remove" aria-label="Hapus produk">
                <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>
              </button>
            </div>
            <strong class="cart-item-total">${formatRp(lineTotal)}</strong>
          </div>
        </div>`;
    }).join('');

    body.innerHTML = `
      <div class="cart-items">${itemMarkup}</div>
      <div class="cart-foot">
        <div class="cart-row"><span>Subtotal</span><span>${formatRp(subtotal)}</span></div>
        <div class="cart-row cart-total"><span>Total</span><strong>${formatRp(subtotal)}</strong></div>
        <a href="/checkout" class="cart-checkout">Lanjut ke checkout
          <svg viewBox="0 0 24 24" width="16" height="16"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
      </div>`;

    var cartRoot = document.getElementById('cart-drawer-body');
    cartRoot.querySelectorAll('.cart-qty-minus').forEach(function (button) {
      button.addEventListener('click', function () {
        var row = button.closest('[data-cart-item-id]');
        var item = findCartItem(row && row.getAttribute('data-cart-item-id'));
        if (item) updateCartQuantity(item.cart_item_id, Number(item.quantity || 1) - 1);
      });
    });
    cartRoot.querySelectorAll('.cart-qty-plus').forEach(function (button) {
      button.addEventListener('click', function () {
        var row = button.closest('[data-cart-item-id]');
        var item = findCartItem(row && row.getAttribute('data-cart-item-id'));
        if (item) updateCartQuantity(item.cart_item_id, Number(item.quantity || 1) + 1);
      });
    });
    cartRoot.querySelectorAll('.cart-remove').forEach(function (button) {
      button.addEventListener('click', function () {
        var row = button.closest('[data-cart-item-id]');
        if (row) removeCartItem(row.getAttribute('data-cart-item-id'));
      });
    });
  }

  function findCartItem(itemId) {
    var items = Array.isArray(currentCart.items) ? currentCart.items : [];
    for (var i = 0; i < items.length; i++) {
      if (String(items[i].cart_item_id) === String(itemId)) return items[i];
    }
    return null;
  }

  async function refreshCart() {
    if (!getToken()) {
      currentCart = { items: [] };
      renderCartDrawer();
      dispatchCartUpdated();
      return;
    }

    try {
      var response = await window.OG.api.cart({ ignoreUnauthorized: true });
      if (response.ok && response.data && response.data.data) {
        currentCart = response.data.data;
      } else if (!response.ok) {
        currentCart = { items: [] };
        if (response.status === 401) {
          clearStoredToken();
          setLoggedOut();
        }
        toast(responseMessage(response, 'Gagal memuat keranjang'), 'error');
      }
    } catch (error) {
      currentCart = { items: [] };
      if (getToken()) toast('Gagal memuat keranjang', 'error');
    }

    renderCartDrawer();
    dispatchCartUpdated();
  }

  async function updateCartQuantity(itemId, quantity) {
    if (quantity < 1) return removeCartItem(itemId);
    try {
      var response = await window.OG.api.updateCartItem(itemId, quantity);
      if (!response.ok) {
        toast(responseMessage(response, 'Gagal memperbarui keranjang'), 'error');
        return;
      }
      await refreshCart();
    } catch (error) {
      toast('Gagal memperbarui keranjang', 'error');
    }
  }

  async function removeCartItem(itemId) {
    try {
      var response = await window.OG.api.removeCartItem(itemId);
      if (!response.ok) {
        toast(responseMessage(response, 'Gagal menghapus produk'), 'error');
        return;
      }
      await refreshCart();
    } catch (error) {
      toast('Gagal menghapus produk', 'error');
    }
  }

  function setCartOpen(open) {
    document.body.classList.toggle('cart-open', !!open);
    var drawer = document.getElementById('cart-drawer');
    var overlay = document.getElementById('cart-overlay');
    if (drawer) drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
    if (overlay) overlay.tabIndex = open ? 0 : -1;
  }

  function setMenuOpen(open) {
    var menu = document.getElementById('nav-user-menu');
    var dropdown = document.getElementById('nav-user-dropdown');
    if (menu) menu.classList.toggle('is-open', !!open);
    if (dropdown) dropdown.hidden = !open;
  }

  function setSettingsOpen(open) {
    document.body.classList.toggle('auth-open', !!open);
    var overlay = document.getElementById('account-settings-overlay');
    if (overlay) overlay.setAttribute('aria-hidden', open ? 'false' : 'true');
  }

  async function loadCurrentUser() {
    if (!getToken()) {
      setLoggedOut();
      return null;
    }

    try {
      var response = await window.OG.api.me({ ignoreUnauthorized: true });
      if (!response.ok || !response.data || !response.data.data) {
        if (response.status === 401) clearStoredToken();
        setLoggedOut();
        return null;
      }
      setLoggedIn(response.data.data);
      return currentUser;
    } catch (error) {
      setLoggedOut();
      return null;
    }
  }

  async function logout() {
    try {
      if (getToken()) await window.OG.api.logout();
    } catch (error) { /* local logout still completes */ }

    clearStoredToken();
    currentUser = null;
    currentCart = { items: [] };
    setLoggedOut();
    setMenuOpen(false);
    setSettingsOpen(false);
    setCartOpen(false);
    window.location.href = '/';
  }

  function wireAccountAndCart() {
    var navBag = document.getElementById('nav-bag');
    if (navBag) {
      navBag.addEventListener('click', function (event) {
        event.preventDefault();
        setCartOpen(!document.body.classList.contains('cart-open'));
      });
    }

    var cartClose = document.getElementById('cart-close');
    if (cartClose) {
      cartClose.addEventListener('click', function (event) {
        event.preventDefault();
        setCartOpen(false);
      });
    }

    var cartOverlay = document.getElementById('cart-overlay');
    if (cartOverlay) {
      cartOverlay.addEventListener('click', function (event) {
        event.preventDefault();
        setCartOpen(false);
      });
    }

    var navUserLink = document.getElementById('nav-user-link');
    if (navUserLink) {
      navUserLink.addEventListener('click', function (event) {
        event.preventDefault();
        setMenuOpen(!document.getElementById('nav-user-menu').classList.contains('is-open'));
      });
    }

    var navLogout = document.getElementById('nav-logout');
    if (navLogout) {
      navLogout.addEventListener('click', function (event) {
        event.preventDefault();
        logout();
      });
    }

    var settingsClose = document.getElementById('account-settings-close');
    if (settingsClose) {
      settingsClose.addEventListener('click', function (event) {
        event.preventDefault();
        setSettingsOpen(false);
      });
    }

    var settingsForm = document.getElementById('account-settings-form');
    if (settingsForm) {
      settingsForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        var error = document.getElementById('account-settings-error');
        var success = document.getElementById('account-settings-success');
        if (error) error.style.display = 'none';
        if (success) success.style.display = 'none';

        var payload = {
          name: document.getElementById('set-name').value,
          email: document.getElementById('set-email').value,
          phone_number: document.getElementById('set-phone').value || null,
        };

        try {
          var response = await window.OG.api.updateProfile(payload);
          if (!response.ok) throw new Error(responseMessage(response, 'Gagal menyimpan pengaturan'));
          setLoggedIn(response.data.data);
          if (success) {
            success.textContent = 'Pengaturan disimpan.';
            success.style.display = 'block';
          }
        } catch (saveError) {
          if (error) {
            error.textContent = saveError.message || 'Gagal menyimpan pengaturan';
            error.style.display = 'block';
          }
        }
      });
    }

    document.addEventListener('click', function (event) {
      var menu = document.getElementById('nav-user-menu');
      if (menu && !menu.contains(event.target)) setMenuOpen(false);
    });

    // #nav-logout is wired above.
  }

  window.OG.refreshCart = refreshCart;
  window.OG.renderCartDrawer = renderCartDrawer;
  window.OG.updateCartQuantity = updateCartQuantity;
  window.OG.removeCartItem = removeCartItem;
  window.OG.responseMessage = responseMessage;
  window.OG.loadCurrentUser = loadCurrentUser;

  document.addEventListener('DOMContentLoaded', function () {
    // Blade renders these links; query-string state can also open drawers on non-JS fallback.
    var query = new URLSearchParams(window.location.search);
    if (query.has('keranjang')) setCartOpen(true);
    if (query.has('menu')) setMenuOpen(true);
    if (query.has('settings')) setSettingsOpen(true);

    wireAccountAndCart();
    loadCurrentUser();
    refreshCart();
  });

  // ------------------------------------------------------------------
  // DOM helpers
  // ------------------------------------------------------------------

  window.OG.dom = {
    // Render a list of products into a container using a template callback
    renderProducts: function (containerId, products, templateFn) {
      const container = document.getElementById(containerId);
      if (!container) return;
      container.innerHTML = '';
      products.forEach((p) => {
        const el = document.createElement('div');
        el.innerHTML = templateFn(p);
        container.appendChild(el.firstElementChild);
      });
    },

    // Show a message toast
    toast: function (message, type = 'info') {
      const el = document.createElement('div');
      el.className = 'og-toast og-toast-' + type;
      el.textContent = message;
      document.body.appendChild(el);
      setTimeout(() => el.remove(), 3000);
    },
  };

})();

// Auto-attach CSRF token for same-origin mutation requests (Laravel Sanctum SPA)
// Read XSRF-TOKEN cookie and send as X-XSRF-TOKEN header
function getCookie(name) {
  const value = '; ' + document.cookie;
  const parts = value.split('; ' + name + '=');
  if (parts.length === 2) return parts.pop().split(';').shift();
  return null;
}

const _origFetch = window.fetch;
window.fetch = function (input, init) {
  init = init || {};
  init.headers = init.headers || {};
  const isMutation = ['POST', 'PATCH', 'PUT', 'DELETE'].includes(
    (init.method || 'GET').toUpperCase()
  );
  const sameOrigin = String(input).startsWith('/') || String(input).startsWith(window.location.origin);
  if (isMutation && sameOrigin && !init.headers['X-XSRF-TOKEN']) {
    const token = getCookie('XSRF-TOKEN');
    if (token) init.headers['X-XSRF-TOKEN'] = token;
  }
  return _origFetch.call(this, input, init);
};
