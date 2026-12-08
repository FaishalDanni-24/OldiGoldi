<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | OLDI.</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <script src="{{ asset('js/app.js') }}"></script>
</head>
<body>
<form class="card" id="login-form">
    <div class="title">Login</div>

    <div class="field">
        <label for="email">Email</label>
        <input class="input" type="email" id="email" name="email" placeholder="email@example.com" required>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input class="input" type="password" id="password" name="password" placeholder="••••••••" required>
    </div>

    <p class="error" id="login-error" style="display:none;"></p>

    <p class="info">Belum ada akun? Buat <a href="{{ request()->filled('returnTo') ? url('/register') . '?returnTo=' . urlencode(request()->query('returnTo')) : url('/register') }}">Akun</a></p>

    <button type="submit" class="btn-masuk" id="login-btn">Masuk</button>
</form>

<script>
document.getElementById('login-form').addEventListener('submit', async function (e) {
    e.preventDefault();
    const btn = document.getElementById('login-btn');
    const errorEl = document.getElementById('login-error');
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;

    errorEl.style.display = 'none';
    btn.disabled = true;
    btn.textContent = 'Memproses...';

    try {
        const res = await window.OG.api.login({ email: email, password: password });
        if (res.ok && res.data && res.data.token) {
            localStorage.setItem('oldigoldi_token', res.data.token);
            // Auto-redirect admin to dashboard, normal users back to their destination.
            const isAdmin = res.data.data?.role?.role_id === 1;
            const returnTo = new URLSearchParams(window.location.search).get('returnTo');
            const destination = window.OG.safeReturnTo
                ? window.OG.safeReturnTo(returnTo, '/')
                : '/';
            window.location.href = isAdmin ? '/admin' : destination;
        } else {
            errorEl.textContent = res.data?.message || 'Login gagal';
            errorEl.style.display = 'block';
        }
    } catch (err) {
        errorEl.textContent = 'Terjadi kesalahan. Coba lagi nanti.';
        errorEl.style.display = 'block';
    }

    btn.disabled = false;
    btn.textContent = 'Masuk';
});
</script>
</body>
</html>