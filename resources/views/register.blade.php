<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | OLDI.</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/register.css') }}">
    <script src="{{ asset('js/app.js') }}"></script>
</head>
<body>
<form class="card" id="register-form">
    <h1>Register</h1>
    <p class="subtitle">Buat Akun agar bisa login di web kami.</p>

    <div class="box">
        <h3>Pembuatan Akun</h3>
        <small>Isi semua informasi yang diperlukan</small>

        <div class="field"><i class="bi bi-person-fill"></i>
            <input type="text" id="name" name="name" placeholder="Nama lengkap" required>
        </div>
        <div class="field"><i class="bi bi-envelope"></i>
            <input type="email" id="email" name="email" placeholder="email@gmail.com" required>
        </div>
        <div class="field"><i class="bi bi-telephone-fill"></i>
            <input type="text" id="phone" name="phone_number" placeholder="Nomor telepon">
        </div>
        <div class="field"><i class="bi bi-lock-fill"></i>
            <input type="password" id="password" name="password" placeholder="Password" required minlength="6">
        </div>
        <div class="field"><i class="bi bi-lock-fill"></i>
            <input type="password" id="password_confirm" name="password_confirmation" placeholder="Konfirmasi password" required minlength="6">
        </div>
    </div>

    <div class="error" id="register-error" style="display:none; margin-bottom: 12px;"></div>

    <div class="actions">
        <button type="submit" class="btn-next" id="register-btn">Daftar →</button>
    </div>
</form>

<script>
document.getElementById('register-form').addEventListener('submit', async function (e) {
    e.preventDefault();
    const btn = document.getElementById('register-btn');
    const errorEl = document.getElementById('register-error');

    const password = document.getElementById('password').value;
    const passwordConfirm = document.getElementById('password_confirm').value;

    if (password !== passwordConfirm) {
        errorEl.textContent = 'Konfirmasi password tidak cocok.';
        errorEl.style.display = 'block';
        return;
    }

    errorEl.style.display = 'none';
    btn.disabled = true;
    btn.textContent = 'Mendaftar...';

    try {
        const res = await window.OG.api.register({
            name: document.getElementById('name').value,
            email: document.getElementById('email').value,
            password: password,
            password_confirmation: passwordConfirm,
            phone_number: document.getElementById('phone').value,
        });

        if (res.ok) {
            localStorage.setItem('oldigoldi_token', res.data.token);
            const returnTo = new URLSearchParams(window.location.search).get('returnTo');
            window.location.href = window.OG.safeReturnTo
                ? window.OG.safeReturnTo(returnTo, '/')
                : '/';
        } else {
            errorEl.textContent = res.data?.message || 'Pendaftaran gagal';
            errorEl.style.display = 'block';
        }
    } catch (err) {
        errorEl.textContent = 'Terjadi kesalahan. Coba lagi nanti.';
        errorEl.style.display = 'block';
    }

    btn.disabled = false;
    btn.textContent = 'Daftar →';
});
</script>
</body>
</html>