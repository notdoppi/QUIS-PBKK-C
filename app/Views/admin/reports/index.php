<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<!-- Filter Bar -->
<div class="tkt-card p-4 mb-4">
    <form method="get" action="<?= site_url('admin/reports') ?>" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Jenis Laporan (PRD 4.8)</label>
            <select name="type" class="form-select form-select-sm">
                <?php foreach ($reportTypes as $key => $label): ?>
                    <option value="<?= esc($key) ?>" <?= $type === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Filter Acara</label>
            <select name="event_id" class="form-select form-select-sm">
                <option value="">Semua Acara</option>
                <?php foreach ($events as $ev): ?>
                    <option value="<?= $ev['id'] ?>" <?= (int) $eventId === (int) $ev['id'] ? 'selected' : '' ?>>
                        <?= esc($ev['event_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Dari Tanggal</label>
            <input type="date" name="start_date" value="<?= esc($startDate) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Sampai Tanggal</label>
            <input type="date" name="end_date" value="<?= esc($endDate) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-tkt-primary btn-sm w-100">
                <i class="bi bi-funnel me-1"></i>Tampilkan
            </button>
        </div>
    </form>
</div>

<?php
$qs = http_build_query(array_filter([
    'type'       => $type,
    'event_id'   => $eventId,
    'start_date' => $startDate,
    'end_date'   => $endDate,
]));
?>

<div class="tkt-card p-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
        <div>
            <h5 class="fw-bold mb-0"><?= esc($report['title']) ?></h5>
            <div class="small text-muted">Total baris data: <strong><?= count($report['rows']) ?></strong></div>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('admin/reports/export/pdf?' . $qs) ?>" class="btn btn-sm btn-danger rounded-3 px-3 fw-semibold">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i>Unduh PDF
            </a>
            <a href="<?= site_url('admin/reports/export/excel?' . $qs) ?>" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
                <i class="bi bi-file-earmark-excel-fill me-1"></i>Unduh Excel (.xlsx)
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle datatable small">
            <thead class="table-light">
                <tr>
                    <?php foreach ($report['headers'] as $h): ?>
                        <th><?= esc($h) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($report['rows'] as $row): ?>
                    <tr>
                        <?php foreach ($row as $cell): ?>
                            <td><?= esc((string) $cell) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
