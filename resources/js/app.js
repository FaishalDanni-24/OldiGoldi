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

  // Default: send unauthenticated users to login (do not loop on auth pages).
  if (typeof window.OG.onAuthExpired !== 'function') {
    window.OG.onAuthExpired = function () {
      try {
        var p = window.location.pathname || '';
        if (p.indexOf('/login') === 0 || p.indexOf('/register') === 0) { return; }
      } catch (e) { /* ignore */ }
      window.location.href = '/login';
    };
  }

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

      try {
        const res = await fetch(url, config);

        // If unauthorized, clear token and signal caller
        if (res.status === 401) {
          removeToken();
          if (window.OG.onAuthExpired) {
            window.OG.onAuthExpired();
          }
          throw new Error('Unauthorized');
        }

        const contentType = res.headers.get('content-type') || '';
        if (!contentType.includes('application/json')) {
          const text = await res.text();
          return { ok: res.ok, status: res.status, text };
        }

        const data = await res.json();
        return { ok: res.ok, status: res.status, data };
      } catch (err) {
        if (err.message === 'Unauthorized') throw err;
        throw err;
      }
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
      return this.post('/auth/logout');
    },
    me: function () {
      return this.get('/auth/me');
    },

    // ------------------------------------------------------------------
    // Categories
    // ------------------------------------------------------------------
    categories: function (params = {}) {
      const qs = new URLSearchParams(params).toString();
      return this.get('/categories' + (qs ? '?' + qs : ''));
    },

    // ------------------------------------------------------------------
    // Products
    // ------------------------------------------------------------------
    products: function (params = {}) {
      const qs = new URLSearchParams(params).toString();
      return this.get('/products' + (qs ? '?' + qs : ''));
    },
    product: function (id) {
      return this.get('/products/' + id);
    },

    // ------------------------------------------------------------------
    // Cart
    // ------------------------------------------------------------------
    cart: function () {
      return this.get('/cart');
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
