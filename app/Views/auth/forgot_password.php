<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="tkt-card p-4 p-md-5">
                <h4 class="fw-bold mb-1">Lupa Kata Sandi</h4>
                <p class="text-muted small mb-4">Masukkan email terdaftar untuk mendapatkan tautan reset kata sandi.</p>

                <?php if (session()->getFlashdata('reset_link')): ?>
                    <div class="alert alert-info rounded-4 small">
                        <div class="fw-semibold mb-1"><i class="bi bi-link-45deg me-1"></i>Tautan Reset (Mode Lokal):</div>
                        <a href="<?= esc(session()->getFlashdata('reset_link')) ?>" class="btn btn-sm btn-primary rounded-pill mt-1">
                            Buka Halaman Reset Password
                        </a>
                    </div>
                <?php endif; ?>

                <form action="<?= site_url('auth/forgot-password') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat Email</label>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                    </div>
                    <button type="submit" class="btn btn-tkt-primary w-100 py-2">Kirim Tautan Reset</button>
                </form>
                <div class="text-center mt-4 small">
                    <a href="<?= site_url('login') ?>" class="text-decoration-none">&larr; Kembali ke halaman login</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
