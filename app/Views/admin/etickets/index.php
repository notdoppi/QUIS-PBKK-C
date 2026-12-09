<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <form method="get" class="d-flex gap-2">
        <select name="event_id" class="form-select form-select-sm" style="min-width:250px;" onchange="this.form.submit()">
            <option value="">Semua Acara</option>
            <?php foreach ($events as $ev): ?>
                <option value="<?= $ev['id'] ?>" <?= (int) $selectedEventId === (int) $ev['id'] ? 'selected' : '' ?>>
                    <?= esc($ev['event_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="<?= site_url('admin/reports/export/excel?type=participants' . ($selectedEventId ? '&event_id=' . $selectedEventId : '')) ?>" class="btn btn-sm btn-success rounded-3">
        <i class="bi bi-file-earmark-excel me-1"></i>Ekspor Daftar Peserta (.xlsx)
    </a>
</div>

<div class="tkt-card p-3 p-md-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle datatable small">
            <thead class="table-light">
                <tr>
                    <th>Kode Tiket</th>
                    <th>Peserta</th>
                    <th>Acara & Kategori</th>
                    <th>Booking</th>
                    <th>Status Tiket</th>
                    <th>Waktu Check-in</th>
                    <th class="text-end">PDF</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $t): ?>
                    <tr>
                        <td><code class="fw-bold text-primary"><?= esc($t['ticket_code']) ?></code></td>
                        <td>
                            <div class="fw-semibold"><?= esc($t['attendee_name']) ?></div>
                            <div class="text-muted" style="font-size:.74rem;"><?= esc($t['attendee_email']) ?></div>
                        </td>
                        <td>
                            <div class="fw-medium"><?= esc($t['event_name']) ?></div>
                            <span class="badge bg-light text-dark border"><?= esc($t['ticket_name_snap']) ?></span>
                        </td>
                        <td><?= esc($t['booking_code']) ?></td>
                        <td><?= status_badge($t['status']) ?></td>
                        <td><?= $t['checkin_time'] ? indo_date($t['checkin_time'], true) : '<span class="text-muted">Belum check-in</span>' ?></td>
                        <td class="text-end">
                            <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-sm btn-outline-danger rounded-3" title="Unduh E-Ticket PDF">
                                <i class="bi bi-file-earmark-pdf"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
