<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="small text-muted">Kelola informasi acara, jadwal, poster, petugas check-in, dan publikasi.</div>
    <a href="<?= site_url('admin/events/create') ?>" class="btn btn-tkt-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Tambah Acara Baru
    </a>
</div>

<div class="tkt-card p-3 p-md-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle datatable small">
            <thead class="table-light">
                <tr>
                    <th>Acara</th>
                    <th>Kategori</th>
                    <th>Jadwal & Venue</th>
                    <th>Penjualan Tiket</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($events as $ev): ?>
                    <?php
                    $quota = (int) $ev['total_quota'];
                    $sold  = (int) $ev['total_sold'];
                    $pct   = $quota > 0 ? min(100, round(($sold / $quota) * 100)) : 0;
                    ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= base_url($ev['poster'] ?: 'uploads/posters/concert-night.jpg') ?>"
                                     class="rounded-3 object-fit-cover" style="width:60px;height:40px;" alt="">
                                <div>
                                    <div class="fw-bold"><?= esc($ev['event_name']) ?></div>
                                    <div class="text-muted" style="font-size:.74rem;">EO: <?= esc($ev['organizer_name']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?= esc($ev['category_name']) ?></span></td>
                        <td>
                            <div class="fw-medium"><?= indo_date($ev['event_date']) ?></div>
                            <div class="text-muted" style="font-size:.75rem;"><?= esc($ev['venue']) ?></div>
                        </td>
                        <td style="min-width:130px;">
                            <div class="d-flex justify-content-between" style="font-size:.75rem;">
                                <span><?= $sold ?> terjual</span>
                                <span>/ <?= $quota ?></span>
                            </div>
                            <div class="progress mt-1" style="height:6px;">
                                <div class="progress-bar bg-primary" style="width:<?= $pct ?>%"></div>
                            </div>
                        </td>
                        <td><?= status_badge($ev['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('admin/tickets?event_id=' . $ev['id']) ?>" class="btn btn-sm btn-outline-info rounded-3" title="Kategori Tiket">
                                <i class="bi bi-tags"></i>
                            </a>
                            <a href="<?= site_url('events/' . $ev['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3" title="Preview">
                                <i class="bi bi-box-arrow-up-right"></i>
                            </a>
                            <a href="<?= site_url('admin/events/' . $ev['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary rounded-3" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="<?= site_url('admin/events/' . $ev['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus acara ini?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
