<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Ticket <?= esc($ticket['ticket_code']) ?></title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; margin: 0; padding: 24px; background: #F8FAFC; }
        .ticket-box { background: #FFFFFF; border: 2px solid #123B72; border-radius: 14px; overflow: hidden; }
        .header { background: #123B72; color: #FFFFFF; padding: 22px 26px; }
        .brand { font-size: 20px; font-weight: bold; letter-spacing: 1px; }
        .accent { color: #F59E0B; }
        .subtitle { font-size: 11px; color: #CBD5E1; margin-top: 4px; }
        .body { padding: 24px 26px; }
        table.layout { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }
        .label { font-size: 10px; text-transform: uppercase; color: #64748B; letter-spacing: 0.6px; margin-bottom: 3px; }
        .val { font-size: 13px; font-weight: bold; color: #0F172A; margin-bottom: 14px; }
        .event-title { font-size: 20px; font-weight: bold; color: #123B72; margin: 0 0 16px 0; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: bold; background: #FEF3C7; color: #92400E; }
        .status-valid { background: #DCFCE7; color: #166534; }
        .qr-panel { text-align: center; border-left: 2px dashed #CBD5E1; padding-left: 20px; }
        .qr-panel img { width: 170px; height: 170px; border: 1px solid #E2E8F0; padding: 6px; border-radius: 8px; }
        .footer { background: #F1F5F9; padding: 14px 26px; font-size: 10px; color: #475569; border-top: 1px solid #E2E8F0; }
    </style>
</head>
<body>
    <div class="ticket-box">
        <div class="header">
            <table class="layout">
                <tr>
                    <td>
                        <div class="brand">TIKETIN<span class="accent">.</span> E-TICKET</div>
                        <div class="subtitle">Online Ticket Booking &amp; Management System</div>
                    </td>
                    <td style="text-align:right;">
                        <span class="badge status-valid">STATUS: <?= esc(strtoupper($ticket['status'])) ?></span>
                    </td>
                </tr>
            </table>
        </div>

        <div class="body">
            <div class="event-title"><?= esc($ticket['event_name']) ?></div>
            <table class="layout">
                <tr>
                    <td style="width:62%; padding-right:16px;">
                        <div class="label">Kategori Tiket</div>
                        <div class="val"><span class="badge"><?= esc($ticket['ticket_name_snap']) ?></span></div>

                        <div class="label">Nama Peserta</div>
                        <div class="val"><?= esc($ticket['attendee_name']) ?> (<?= esc($ticket['attendee_email']) ?>)</div>

                        <div class="label">Tanggal &amp; Waktu Acara</div>
                        <div class="val"><?= indo_date($ticket['event_date']) ?> &middot; <?= esc(substr($ticket['start_time'], 0, 5)) ?> - <?= esc(substr($ticket['end_time'], 0, 5)) ?> WIB</div>

                        <div class="label">Lokasi Acara</div>
                        <div class="val"><?= esc($ticket['venue']) ?><br><span style="font-weight:normal; font-size:11px; color:#475569;"><?= esc($ticket['address']) ?></span></div>

                        <div class="label">Nomor Tiket / Kode Booking</div>
                        <div class="val"><?= esc($ticket['ticket_code']) ?> / <?= esc($ticket['booking_code']) ?></div>
                    </td>
                    <td style="width:38%;" class="qr-panel">
                        <div class="label" style="margin-bottom:8px;">SCAN QR SAAT CHECK-IN</div>
                        <img src="<?= $qrDataUri ?>" alt="QR Code">
                        <div style="font-size:11px; font-weight:bold; color:#123B72; margin-top:8px;"><?= esc($ticket['ticket_code']) ?></div>
                        <div style="font-size:9px; color:#64748B; margin-top:4px;">Berlaku untuk 1 peserta &amp; 1x check-in</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="footer">
            Diterbitkan pada <?= indo_date($ticket['issued_at'], true) ?> &middot; Jangan bagikan QR Code ini kepada orang lain. Validasi dilakukan secara online melalui sistem TIKETIN.
        </div>
    </div>
</body>
</html>
