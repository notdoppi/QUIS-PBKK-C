<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- HERO SECTION: Simple, Catchy & High-Contrast -->
<section class="tkt-hero">
    <div class="container tkt-hero-content">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <div class="tkt-hero-badge">
                    <i class="bi bi-lightning-charge-fill"></i>
                    E-Ticket Instan &middot; Validasi QR Anti-Duplikat
                </div>
                <h1 class="tkt-hero-title">
                    Pesan Tiket Acara Favoritmu <span class="highlight">Tanpa Ribet.</span>
                </h1>
                <p class="lead text-white-50 mt-3 mb-4" style="max-width:560px; color:rgba(241,245,249,0.85) !important;">
                    Dari konser musik, seminar teknologi, hingga festival kreatif — temukan acara terbaik, bayar aman secara online, dan dapatkan E-Ticket QR dalam hitungan detik.
                </p>

                <!-- Catchy Floating Search Bar -->
                <form action="<?= site_url('events') ?>" method="get" class="tkt-search-bar">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-0 text-primary"><i class="bi bi-search"></i></span>
                                <input type="text" name="q" class="form-control" placeholder="Cari konser, seminar, lokasi...">
                            </div>
                        </div>
                        <div class="col-md-4 border-md-start">
                            <select name="category" class="form-select text-secondary">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= esc($cat['category_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-tkt-accent w-100 py-2">
                                Cari Tiket <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Mini Trust Metrics -->
                <div class="d-flex flex-wrap gap-4 mt-4 pt-2">
                    <div>
                        <div class="fs-4 fw-bold text-white"><?= $stats['events'] ?>+</div>
                        <div class="small" style="color:rgba(226,232,240,.75);">Acara Aktif</div>
                    </div>
                    <div class="vr bg-white opacity-25"></div>
                    <div>
                        <div class="fs-4 fw-bold text-warning">100%</div>
                        <div class="small" style="color:rgba(226,232,240,.75);">Stok Real-Time</div>
                    </div>
                    <div class="vr bg-white opacity-25"></div>
                    <div>
                        <div class="fs-4 fw-bold text-white">&lt; 1 Menit</div>
                        <div class="small" style="color:rgba(226,232,240,.75);">E-Ticket Terbit</div>
                    </div>
                </div>
            </div>

            <!-- Right Side Catchy E-Ticket Visual Showcase -->
            <div class="col-lg-5 d-none d-lg-block">
                <?php $heroEvent = $popularEvents[0] ?? $latestEvents[0] ?? null; ?>
                <?php if ($heroEvent): ?>
                    <div class="hero-ticket-card">
                        <div class="position-relative" style="height:200px; overflow:hidden;">
                            <img src="<?= base_url($heroEvent['poster'] ?: 'uploads/posters/concert-night.jpg') ?>"
                                 alt="<?= esc($heroEvent['event_name']) ?>"
                                 class="w-100 h-100 object-fit-cover">
                            <span class="position-absolute top-0 end-0 m-3 badge bg-warning text-dark fw-bold px-3 py-2 rounded-pill shadow-sm">
                                <i class="bi bi-fire me-1"></i>Trending
                            </span>
                        </div>
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge bg-primary-subtle text-primary fw-semibold rounded-pill"><?= esc($heroEvent['category_name']) ?></span>
                                <span class="small text-muted fw-medium"><i class="bi bi-calendar3 me-1"></i><?= indo_date($heroEvent['event_date']) ?></span>
                            </div>
                            <h5 class="fw-bold mt-2 mb-1"><?= esc($heroEvent['event_name']) ?></h5>
                            <div class="small text-muted mb-2"><i class="bi bi-geo-alt-fill text-danger me-1"></i><?= esc($heroEvent['venue']) ?></div>

                            <div class="ticket-perforation"></div>

                            <div class="d-flex align-items-center justify-content-between pt-1">
                                <div>
                                    <div class="text-muted" style="font-size:.72rem;">Mulai dari</div>
                                    <div class="fs-5 fw-bold text-primary"><?= rupiah($heroEvent['min_price'] ?? 0) ?></div>
                                </div>
                                <a href="<?= site_url('events/' . $heroEvent['slug']) ?>" class="btn btn-tkt-primary btn-sm px-3 py-2">
                                    Pesan Sekarang <i class="bi bi-ticket-perforated ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- QUICK CATEGORY FILTER STRIP -->
<section class="py-4" style="margin-top:-28px; position:relative; z-index:5;">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-center gap-2 gap-md-3">
            <a href="<?= site_url('events') ?>" class="cat-pill">
                <i class="bi bi-grid-fill"></i>
                <span>Semua Acara</span>
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= site_url('events?category=' . $cat['id']) ?>" class="cat-pill">
                    <i class="bi <?= esc($cat['icon'] ?: 'bi-calendar-event') ?>"></i>
                    <span><?= esc($cat['category_name']) ?></span>
                    <span class="badge bg-light text-secondary rounded-pill ms-1"><?= (int) $cat['event_count'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- POPULAR EVENTS SECTION -->
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <span class="text-primary fw-bold small text-uppercase" style="letter-spacing:.08em;">Pilihan Favorit</span>
                <h2 class="fw-bold mb-0 mt-1">Event Populer Minggu Ini</h2>
            </div>
            <a href="<?= site_url('events?sort=popular') ?>" class="btn btn-outline-primary rounded-pill px-4 fw-semibold btn-sm">
                Lihat Semua Acara <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($popularEvents as $ev): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="event-card">
                        <div class="event-poster-wrap">
                            <img src="<?= base_url($ev['poster'] ?: 'uploads/posters/concert-night.jpg') ?>" alt="<?= esc($ev['event_name']) ?>">
                            <span class="event-cat-badge"><i class="bi <?= esc($ev['category_icon']) ?> me-1 text-warning"></i><?= esc($ev['category_name']) ?></span>
                            <span class="event-date-chip"><i class="bi bi-calendar-event me-1"></i><?= indo_date($ev['event_date']) ?></span>
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <h5 class="fw-bold mb-2">
                                <a href="<?= site_url('events/' . $ev['slug']) ?>" class="text-decoration-none text-dark stretched-link">
                                    <?= esc($ev['event_name']) ?>
                                </a>
                            </h5>
                            <div class="small text-muted mb-3">
                                <div class="mb-1"><i class="bi bi-geo-alt text-primary me-1"></i><?= esc($ev['venue']) ?></div>
                                <div><i class="bi bi-clock text-primary me-1"></i><?= esc(substr($ev['start_time'], 0, 5)) ?> - <?= esc(substr($ev['end_time'], 0, 5)) ?> WIB</div>
                            </div>
                            <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted" style="font-size:.72rem;">Mulai dari</div>
                                    <div class="fw-bold text-primary fs-6"><?= rupiah($ev['min_price'] ?? 0) ?></div>
                                </div>
                                <?php if ((int) $ev['available_tickets'] > 0): ?>
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 fw-semibold">
                                        Sisa <?= (int) $ev['available_tickets'] ?> tiket
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2 fw-semibold">Habis</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- LATEST EVENTS SECTION -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <span class="text-warning fw-bold small text-uppercase" style="letter-spacing:.08em;">Baru Dirilis</span>
                <h2 class="fw-bold mb-0 mt-1">Jelajahi Semua Event Terbaru</h2>
            </div>
            <a href="<?= site_url('events') ?>" class="text-decoration-none fw-semibold text-primary">
                Eksplor katalog lengkap <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($latestEvents as $ev): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="event-card">
                        <div class="event-poster-wrap">
                            <img src="<?= base_url($ev['poster'] ?: 'uploads/posters/tech-summit.jpg') ?>" alt="<?= esc($ev['event_name']) ?>">
                            <span class="event-cat-badge"><?= esc($ev['category_name']) ?></span>
                            <span class="event-date-chip"><?= indo_date($ev['event_date']) ?></span>
                        </div>
                        <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
                            <h6 class="fw-bold fs-5 mb-2">
                                <a href="<?= site_url('events/' . $ev['slug']) ?>" class="text-decoration-none text-dark stretched-link">
                                    <?= esc($ev['event_name']) ?>
                                </a>
                            </h6>
                            <p class="small text-muted mb-3">
                                <i class="bi bi-geo-alt-fill text-secondary me-1"></i><?= esc($ev['venue']) ?>
                            </p>
                            <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between">
                                <div class="fw-bold text-primary"><?= rupiah($ev['min_price'] ?? 0) ?></div>
                                <span class="small fw-semibold text-primary">Detail & Pesan <i class="bi bi-arrow-right-short"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SIMPLE 3-STEP HOW IT WORKS -->
<section class="py-5" id="cara-kerja">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width:600px;">
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-semibold mb-2">Simpel & Cepat</span>
            <h2 class="fw-bold">3 Langkah Mudah Dapat E-Ticket</h2>
            <p class="text-muted mb-0">Tanpa antre loket, tanpa tiket kertas. Semua transaksi tercatat otomatis dan aman.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="step-card">
                    <div class="step-icon bg-primary-subtle text-primary">
                        <i class="bi bi-search-heart"></i>
                    </div>
                    <h5 class="fw-bold">1. Pilih Acara & Tiket</h5>
                    <p class="text-muted small mb-0">Temukan acara sesuai minatmu, cek kuota secara real-time, lalu pilih kategori tiket seperti Early Bird, Regular, atau VIP.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-card">
                    <div class="step-icon bg-warning-subtle text-warning-emphasis">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h5 class="fw-bold">2. Bayar Secara Instan</h5>
                    <p class="text-muted small mb-0">Selesaikan pembayaran melalui QRIS, Virtual Account, atau E-Wallet dalam batas waktu reservasi 15 menit yang aman dari overselling.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-card">
                    <div class="step-icon bg-success-subtle text-success">
                        <i class="bi bi-qr-code"></i>
                    </div>
                    <h5 class="fw-bold">3. Scan QR & Masuk</h5>
                    <p class="text-muted small mb-0">E-Ticket PDF dengan QR Code unik langsung tersedia di akunmu. Cukup tunjukkan ke petugas saat check-in di lokasi acara!</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ORGANIZER / PLATFORM CTA BANNER -->
<section class="py-4">
    <div class="container">
        <div class="rounded-4 p-4 p-md-5 text-white position-relative overflow-hidden"
             style="background: linear-gradient(135deg, #123B72 0%, #2563EB 100%);">
            <div class="row align-items-center g-4 position-relative" style="z-index:2;">
                <div class="col-lg-8">
                    <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-1 mb-2">Untuk Penyelenggara Acara</span>
                    <h3 class="fw-bold mb-2">Kelola Acara, Kuota Tiket, Check-in QR & Laporan dalam Satu Dashboard</h3>
                    <p class="mb-0" style="color:rgba(241,245,249,.85);">
                        Pantau penjualan tiket secara real-time, validasi kehadiran dengan scanner QR, dan unduh laporan PDF/Excel kapan saja.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= site_url('login') ?>" class="btn btn-tkt-accent btn-lg px-4">
                        Masuk Portal Pengelola <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
