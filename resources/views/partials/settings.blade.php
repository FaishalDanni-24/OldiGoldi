{{-- Profile settings: dihydrate + disimpan melalui /api/v1/me. --}}
<div class="auth-overlay" id="account-settings-overlay" aria-hidden="{{ request()->has('settings') ? 'false' : 'true' }}">
    <a href="{{ $link() }}" class="overlay-dismiss" aria-label="Tutup" tabindex="-1"></a>
    <div class="auth-card wide" role="dialog" aria-modal="true" aria-label="Pengaturan akun">
        <a href="{{ $link() }}" class="auth-close" id="account-settings-close" aria-label="Tutup">
            <svg viewBox="0 0 24 24" width="16" height="16"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </a>

        <form id="account-settings-form">
            <h2>Pengaturan akun</h2>
            <p class="set-sub">Kelola informasi akunmu. Alamat pengiriman dapat ditambahkan di checkout.</p>

            <h3 class="set-title">Informasi akun</h3>
            <div class="set-grid">
                <div class="auth-field full"><label for="set-name">Nama lengkap</label><input id="set-name" type="text" autocomplete="name" required></div>
                <div class="auth-field full"><label for="set-email">Email</label><input id="set-email" type="email" autocomplete="email" required></div>
                <div class="auth-field full"><label for="set-phone">Nomor telepon</label><input id="set-phone" type="tel" autocomplete="tel"></div>
            </div>

            <p class="set-hint" id="account-settings-error" style="display:none;"></p>
            <p class="set-hint" id="account-settings-success" style="display:none;"></p>

            <button type="submit" class="auth-submit" id="account-settings-save">Simpan pengaturan</button>
        </form>
    </div>
</div>
