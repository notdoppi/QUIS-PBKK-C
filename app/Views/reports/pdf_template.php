<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= esc($report['title']) ?></title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0F172A; margin: 16px; }
        .header { border-bottom: 3px solid #123B72; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 16px; font-weight: bold; color: #123B72; }
        .accent { color: #F59E0B; }
        .title { font-size: 14px; font-weight: bold; margin-top: 4px; }
        .meta { font-size: 9px; color: #64748B; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #123B72; color: #FFFFFF; padding: 7px 8px; text-align: left; font-size: 9.5px; }
        td { border: 1px solid #CBD5E1; padding: 6px 8px; font-size: 9.5px; }
        tr:nth-child(even) td { background: #F8FAFC; }
        .footer { margin-top: 14px; font-size: 8.5px; color: #64748B; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">TIKETIN<span class="accent">.</span> — Online Ticket Booking &amp; Management System</div>
        <div class="title"><?= esc($report['title']) ?></div>
        <div class="meta">Periode: <?= esc($periodLabel) ?> &nbsp;|&nbsp; Dicetak pada: <?= esc($generatedAt) ?> &nbsp;|&nbsp; Total Data: <?= count($report['rows']) ?></div>
    </div>

    <table>
        <thead>
            <tr>
                <?php foreach ($report['headers'] as $h): ?>
                    <th><?= esc($h) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($report['rows'])): ?>
                <tr><td colspan="<?= count($report['headers']) ?>" style="text-align:center; padding:16px; color:#64748B;">Tidak ada data pada periode ini.</td></tr>
            <?php else: ?>
                <?php foreach ($report['rows'] as $row): ?>
                    <tr>
                        <?php foreach ($row as $cell): ?>
                            <td><?= esc((string) $cell) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">Dokumen ini dihasilkan secara otomatis oleh sistem TIKETIN.</div>
</body>
</html>
