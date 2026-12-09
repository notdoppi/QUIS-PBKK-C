<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <div class="tkt-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="tkt-brand-mark mx-auto mb-3" style="width:48px;height:48px;font-size:1.4rem;">
                        <i class="bi bi-person-plus-fill"></i>
                    </span>
                    <h4 class="fw-bold mb-1">Buat Akun TIKETIN</h4>
                    <p class="text-muted small mb-0">Daftar gratis dan nikmati kemudahan pesan tiket acara favoritmu.</p>
                </div>

                <form action="<?= site_url('auth/register') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="<?= esc(old('name')) ?>" placeholder="Contoh: Alya Putri" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat Email</label>
                        <input type="email" name="email" class="form-control" value="<?= esc(old('email')) ?>" placeholder="nama@email.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nomor WhatsApp / Telepon</label>
                        <input type="text" name="phone" class="form-control" value="<?= esc(old('phone')) ?>" placeholder="0812xxxxxxxx">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold">Kata Sandi</label>
                            <input type="password" name="password" class="form-control" placeholder="Min. 6 karakter" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold">Konfirmasi Sandi</label>
                            <input type="password" name="password_confirm" class="form-control" placeholder="Ulangi sandi" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-tkt-primary w-100 py-2 mt-2">
                        Daftar Akun <i class="bi bi-check2-circle ms-1"></i>
                    </button>
                </form>

                <div class="text-center mt-4 small text-muted">
                    Sudah punya akun? <a href="<?= site_url('login') ?>" class="fw-semibold text-primary text-decoration-none">Masuk di sini</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
