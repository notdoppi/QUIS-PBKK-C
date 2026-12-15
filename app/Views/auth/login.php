<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <div class="tkt-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="tkt-brand-mark mx-auto mb-3" style="width:48px;height:48px;font-size:1.4rem;">
                        <i class="bi bi-ticket-perforated-fill"></i>
                    </span>
                    <h4 class="fw-bold mb-1">Selamat Datang Kembali</h4>
                    <p class="text-muted small mb-0">Masuk ke akun TIKETIN untuk memesan tiket atau mengelola acara.</p>
                </div>

                <form action="<?= site_url('auth/login') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                            <input type="email" name="email" id="loginEmail" class="form-control border-start-0" value="<?= esc(old('email')) ?>" placeholder="nama@email.com" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <label class="form-label small fw-semibold">Kata Sandi</label>
                            <?php if (ENVIRONMENT !== 'production'): ?>
                                <a href="<?= site_url('forgot-password') ?>" class="small text-decoration-none">Lupa kata sandi?</a>
                            <?php endif; ?>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                            <input type="password" name="password" id="loginPassword" class="form-control border-start-0" placeholder="Minimal 6 karakter" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-tkt-primary w-100 py-2 mt-2">
                        Masuk Sekarang <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </form>

                <div class="text-center mt-4 small text-muted">
                    Belum punya akun? <a href="<?= site_url('register') ?>" class="fw-semibold text-primary text-decoration-none">Daftar Gratis</a>
                </div>

                <?php if (ENVIRONMENT !== 'production'): ?>
                <div class="mt-4 pt-3 border-top">
                    <div class="small fw-semibold text-muted mb-2 d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-key me-1 text-warning"></i>Akun Demo (Password: <code>password123</code>)</span>
                    </div>
                    <div class="d-grid gap-1">
                        <div class="row g-2">
                            <div class="col-6">
                                <button type="button" class="btn btn-light border btn-sm w-100 text-start py-1 px-2" onclick="fillDemo('admin@tiketin.id')">
                                    <div class="fw-semibold" style="font-size:.76rem;">Super Admin</div>
                                    <div class="text-muted" style="font-size:.68rem;">admin@tiketin.id</div>
                                </button>
                            </div>
                            <div class="col-6">
                                <button type="button" class="btn btn-light border btn-sm w-100 text-start py-1 px-2" onclick="fillDemo('organizer@tiketin.id')">
                                    <div class="fw-semibold" style="font-size:.76rem;">Event Organizer</div>
                                    <div class="text-muted" style="font-size:.68rem;">organizer@tiketin.id</div>
                                </button>
                            </div>
                            <div class="col-6">
                                <button type="button" class="btn btn-light border btn-sm w-100 text-start py-1 px-2" onclick="fillDemo('officer@tiketin.id')">
                                    <div class="fw-semibold" style="font-size:.76rem;">Ticket Officer</div>
                                    <div class="text-muted" style="font-size:.68rem;">officer@tiketin.id</div>
                                </button>
                            </div>
                            <div class="col-6">
                                <button type="button" class="btn btn-light border btn-sm w-100 text-start py-1 px-2" onclick="fillDemo('customer@tiketin.id')">
                                    <div class="fw-semibold" style="font-size:.76rem;">Customer</div>
                                    <div class="text-muted" style="font-size:.68rem;">customer@tiketin.id</div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?php if (ENVIRONMENT !== 'production'): ?>
<?= $this->section('scripts') ?>
<script>
function fillDemo(email) {
    document.getElementById('loginEmail').value = email;
    document.getElementById('loginPassword').value = 'password123';
}
</script>
<?= $this->endSection() ?>
<?php endif; ?>
