<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-4 bg-white border-bottom">
    <div class="container">
        <div class="row align-items-center g-3">
            <div class="col-lg-5">
                <h2 class="fw-bold mb-1">Jelajah Acara</h2>
                <p class="text-muted small mb-0">Temukan seminar, konser, festival, dan acara komunitas terbaik di sekitarmu.</p>
            </div>
            <div class="col-lg-7">
                <form action="<?= site_url('events') ?>" method="get" class="row g-2">
                    <div class="col-md-5">
                        <input type="text" name="q" value="<?= esc($search) ?>" class="form-control" placeholder="Cari nama acara / venue...">
                    </div>
                    <div class="col-md-3">
                        <select name="category" class="form-select">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= (int) $selectedCategory === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= esc($cat['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="sort" class="form-select">
                            <option value="upcoming" <?= $sort === 'upcoming' ? 'selected' : '' ?>>Terdekat</option>
                            <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Populer</option>
                            <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Terbaru</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Termurah</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-tkt-primary w-100">Filter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<div class="container py-5">
    <?php if (empty($events)): ?>
        <div class="tkt-card p-5 text-center">
            <i class="bi bi-calendar-x fs-1 text-muted"></i>
            <h5 class="fw-bold mt-3">Acara tidak ditemukan</h5>
            <p class="text-muted small">Coba ubah kata kunci pencarian atau pilih kategori lainnya.</p>
            <a href="<?= site_url('events') ?>" class="btn btn-outline-primary rounded-pill px-4">Reset Filter</a>
        </div>
    <?php else: ?>
        <div class="d-flex justify-content-between align-items-center mb-3 small text-muted">
            <span>Menampilkan <strong><?= count($events) ?></strong> acara tersedia</span>
            <?php if ($search || $selectedCategory): ?>
                <a href="<?= site_url('events') ?>" class="text-decoration-none">Reset filter</a>
            <?php endif; ?>
        </div>
        <div class="row g-4">
            <?php foreach ($events as $ev): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="event-card">
                        <div class="event-poster-wrap">
                            <img src="<?= base_url($ev['poster'] ?: 'uploads/posters/concert-night.jpg') ?>" alt="<?= esc($ev['event_name']) ?>">
                            <span class="event-cat-badge"><i class="bi <?= esc($ev['category_icon']) ?> me-1 text-warning"></i><?= esc($ev['category_name']) ?></span>
                            <span class="event-date-chip"><?= indo_date($ev['event_date']) ?></span>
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
                                    <div class="fw-bold text-primary"><?= rupiah($ev['min_price'] ?? 0) ?></div>
                                </div>
                                <?php if ((int) $ev['available_tickets'] > 0): ?>
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 fw-semibold">Sisa <?= (int) $ev['available_tickets'] ?></span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2 fw-semibold">Sold Out</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
