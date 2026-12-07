{{-- Profile settings (statis): dibuka lewat ?profil=1&settings=1. Hanya tampilan, belum menyimpan. --}}
<div class="auth-overlay" aria-hidden="{{ $settingsOpen ? 'false' : 'true' }}">
    <a href="{{ $link() }}" class="overlay-dismiss" aria-label="Tutup" tabindex="-1"></a>
    <div class="auth-card wide" role="dialog" aria-modal="true" aria-label="Pengaturan akun dan alamat">
        <a href="{{ $link() }}" class="auth-close" aria-label="Tutup">
            <svg viewBox="0 0 24 24" width="16" height="16"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </a>

        <form>
            <h2>Pengaturan akun &amp; alamat</h2>
            <p class="set-sub">Kelola informasi akun dan data pengirimanmu di satu tempat.</p>

            <h3 class="set-title">Informasi akun</h3>
            <div class="set-grid">
                <div class="auth-field"><label for="set-name">Nama lengkap</label><input id="set-name" type="text" value="{{ $user['name'] }}" autocomplete="name"></div>
                <div class="auth-field"><label for="set-email">Email</label><input id="set-email" type="email" value="{{ $user['email'] }}" autocomplete="email"></div>
                <div class="auth-field full"><label for="set-phone">Nomor telepon</label><input id="set-phone" type="tel" value="{{ $user['phone'] }}" autocomplete="tel"></div>
                <div class="auth-field"><label for="set-pass">Password saat ini</label><input id="set-pass" type="password" placeholder="Diperlukan untuk ubah email/password" autocomplete="current-password"></div>
                <div class="auth-field"><label for="set-pass-new">Password baru</label><input id="set-pass-new" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password"></div>
            </div>
            <p class="set-hint">Jika tidak ingin mengubah password, biarkan kedua kolom password kosong.</p>

            <h3 class="set-title">Alamat pengiriman</h3>
            <div class="set-grid">
                <div class="auth-field full"><label for="set-addr">Baris alamat</label><input id="set-addr" type="text" placeholder="Nama jalan, nomor rumah, RT/RW" autocomplete="street-address"></div>
                <div class="auth-field"><label for="set-city">Kota</label><input id="set-city" type="text" placeholder="Kota atau kabupaten" autocomplete="address-level2"></div>
                <div class="auth-field"><label for="set-prov">Provinsi</label><input id="set-prov" type="text" placeholder="Provinsi" autocomplete="address-level1"></div>
                <div class="auth-field"><label for="set-zip">Kode pos</label><input id="set-zip" type="text" inputmode="numeric" placeholder="Kode pos" autocomplete="postal-code"></div>
                <div class="auth-field"><label for="set-note">Catatan alamat</label><input id="set-note" type="text" placeholder="Patokan, warna pagar, dan lainnya"></div>
            </div>

            <button type="button" class="auth-submit">Simpan pengaturan</button>
        </form>
    </div>
</div>